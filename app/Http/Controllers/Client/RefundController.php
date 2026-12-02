<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreClientRefundRequest;
use App\Models\Booking;
use App\Services\Refund\ClientRefundRequestService;
use Illuminate\Http\RedirectResponse;

/**
 * Controller pengajuan refund oleh client.
 *
 * Tipis: otorisasi kepemilikan lewat Policy, validasi lewat FormRequest,
 * aturan eligibility dan pembuatan Refund ditangani service.
 * ValidationException dari service sengaja dibiarkan agar Inertia
 * memakai error bag standar.
 */
final class RefundController extends Controller
{
    public function __construct(
        private readonly ClientRefundRequestService $service,
    ) {}

    public function store(StoreClientRefundRequest $request, Booking $booking): RedirectResponse
    {
        $this->authorize('view', $booking);

        $data = $request->refundData();

        $this->service->request(
            client: $request->user(),
            booking: $booking,
            reason: $data['reason'],
            catatan: $data['catatan'],
        );

        return back()->with('status', 'Pengajuan refund berhasil dikirim.');
    }
}
