<?php

namespace App\Services\Refund;

use App\Enums\BookingStatus;
use App\Enums\RefundReason;
use App\Enums\RefundStatus;
use App\Models\Booking;
use App\Models\Refund;
use App\Models\User;
use App\Repositories\Contracts\BookingRepositoryInterface;
use App\Services\Notification\Contracts\NotificationDispatcherInterface;
use App\Support\AuditLogger;
use App\Support\Timezone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Service pengajuan refund oleh client.
 *
 * Client hanya mengajukan; mitra tetap yang memutuskan lewat alur
 * Setujui / Tolak / Unggah Bukti yang sudah ada. Refund dibuat berstatus
 * PENDING tanpa Payment negatif — uang baru bergerak setelah mitra
 * menyetujui (RefundApprovalService / RefundInitiationService).
 */
final class ClientRefundRequestService
{
    public function __construct(
        private readonly BookingRepositoryInterface $bookingRepository,
        private readonly NotificationDispatcherInterface $notificationDispatcher,
    ) {}

    /**
     * Ajukan refund penuh untuk booking yang sudah dibayar.
     *
     * @throws ValidationException
     */
    public function request(User $client, Booking $booking, RefundReason $reason, string $catatan): Refund
    {
        // Guard awal menolak permintaan yang jelas tidak memenuhi syarat.
        // Guard diulang setelah row-lock untuk menutup race condition.
        $this->ensureEligible($client, $booking);

        $refund = DB::transaction(function () use ($client, $booking, $reason, $catatan): Refund {
            $locked = $this->bookingRepository->findByIdForUpdate($booking->id) ?? $booking;

            $this->ensureEligible($client, $locked);

            $refund = Refund::create([
                'booking_id' => $locked->id,
                'mitra_id' => $locked->mitra_id,
                'amount' => $locked->total_harga,
                'currency' => 'IDR',
                'reason' => $reason->value,
                'status' => RefundStatus::PENDING->value,
                'initiated_by_mitra' => null,
                'requested_by_client' => $client->id,
                'catatan' => trim('[Pengajuan Client] '.$catatan),
            ]);

            AuditLogger::log('refund.requested_by_client', [
                'actor_id' => $client->id,
                'actor_role' => 'client',
                'refund_id' => $refund->id,
                'booking_id' => $locked->id,
                'booking_kode' => $locked->kode,
                'amount' => (float) $locked->total_harga,
                'reason' => $reason->value,
                'status' => RefundStatus::PENDING->value,
            ]);

            return $refund;
        });

        // Notifikasi dikirim setelah commit. Kegagalan push/FCM tidak boleh
        // me-rollback refund yang sudah tersimpan maupun membocorkan exception.
        try {
            $mitra = $booking->mitra;

            if ($mitra !== null) {
                $this->notificationDispatcher->send(
                    user: $mitra,
                    tipe: 'refund_requested',
                    judul: 'Pengajuan Refund Baru',
                    pesan: "Client mengajukan refund untuk booking {$booking->kode}. Silakan tinjau dan putuskan pengajuan ini.",
                    data: [
                        'refund_id' => $refund->id,
                        'booking_id' => $booking->id,
                        'booking_kode' => $booking->kode,
                    ],
                );
            }
        } catch (Throwable $e) {
            Log::warning('ClientRefundRequestService: gagal notifikasi pengajuan refund ke mitra', [
                'refund_id' => $refund->id,
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $refund;
    }

    /**
     * Kelayakan pengajuan: pemilik booking, sudah dibayar, belum ada refund
     * aktif, dan trip belum berangkat menurut timezone booking.
     *
     * @throws ValidationException
     */
    private function ensureEligible(User $client, Booking $booking): void
    {
        if ($booking->user_id !== $client->id) {
            throw ValidationException::withMessages([
                'booking' => ['Anda tidak memiliki akses untuk mengajukan refund pada booking ini.'],
            ]);
        }

        $statusEligible = in_array($booking->status, [
            BookingStatus::CONFIRMED,
            BookingStatus::PAYMENT_VERIFIED,
        ], true);

        if (! $statusEligible) {
            throw ValidationException::withMessages([
                'booking' => ["Booking berstatus '{$booking->status->label()}' tidak bisa diajukan refund."],
            ]);
        }

        if (! $booking->payments()->whereNotNull('verified_at')->exists()) {
            throw ValidationException::withMessages([
                'booking' => ['Pembayaran booking ini belum terverifikasi.'],
            ]);
        }

        $refundAktif = Refund::query()
            ->where('booking_id', $booking->id)
            ->whereIn('status', [
                RefundStatus::PENDING->value,
                RefundStatus::AWAITING_PROOF->value,
            ])
            ->exists();

        if ($refundAktif) {
            throw ValidationException::withMessages([
                'refund' => ['Pengajuan refund untuk booking ini sudah ada.'],
            ]);
        }

        $tanggalKeberangkatan = $booking->tanggal_keberangkatan;

        if ($tanggalKeberangkatan === null
            || $tanggalKeberangkatan->lt(Timezone::today($booking->timezone()))) {
            throw ValidationException::withMessages([
                'booking' => ['Batas pengajuan refund sudah terlewat karena trip sudah berangkat.'],
            ]);
        }
    }
}
