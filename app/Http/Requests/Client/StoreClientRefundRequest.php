<?php

namespace App\Http\Requests\Client;

use App\Enums\RefundReason;
use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientRefundRequest extends FormRequest
{
    /**
     * Tolak booking orang lain SEBELUM validasi payload berjalan, supaya
     * client lain mendapat 403 — bukan 302/422 dari error bag validasi.
     * Otorisasi controller tetap dipertahankan sebagai lapisan kedua.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $booking = $this->route('booking');

        if (! $user?->isClient() || ! $booking instanceof Booking) {
            return false;
        }

        return $user->can('view', $booking);
    }

    /**
     * Trim dulu supaya batas 10–1000 karakter benar-benar dihitung
     * setelah pembersihan, bukan dari string mentah.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('catatan') && is_string($this->input('catatan'))) {
            $this->merge([
                'catatan' => trim((string) $this->input('catatan')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => [
                'required',
                Rule::in([
                    RefundReason::REQUESTED_BY_CUSTOMER->value,
                    RefundReason::DUPLICATE->value,
                    RefundReason::OTHERS->value,
                ]),
            ],
            'catatan' => ['nullable', 'string', 'min:10', 'max:1000', 'required_if:reason,OTHERS'],
        ];
    }

    /**
     * Kontrak data yang dikonsumsi ClientRefundRequestService — supaya tipe
     * tidak meluas jadi array<string, mixed> setelah validated().
     *
     * @return array{reason: RefundReason, catatan: string}
     */
    public function refundData(): array
    {
        $validated = $this->validated();

        return [
            'reason' => RefundReason::from((string) $validated['reason']),
            'catatan' => (string) ($validated['catatan'] ?? ''),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan wajib dipilih.',
            'reason.in' => 'Alasan tidak valid.',
            'catatan.string' => 'Catatan harus berupa teks.',
            'catatan.min' => 'Catatan minimal 10 karakter.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
            'catatan.required_if' => 'Catatan wajib diisi untuk alasan Lainnya.',
        ];
    }
}
