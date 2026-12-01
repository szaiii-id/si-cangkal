<?php

use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Support\Timezone;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
|==========================================================================
| SETUP — Integration Test
|==========================================================================
|
| Client\RefundController@store — pengajuan refund oleh client.
|
| Route: POST /client/bookings/{booking}/refund → client.bookings.refund
| Middleware: auth, password.changed, role:client, verified
| Policy: BookingPolicy@view (pemilik booking saja)
| FormRequest: StoreClientRefundRequest
| Service: ClientRefundRequestService (dipakai sungguhan di sini)
|
| Booking dibuat confirmed + Payment terverifikasi + keberangkatan besok
| supaya memenuhi semua guard eligibility service.
|
*/

beforeEach(function () {
    $this->client = User::factory()->client()->create();
    $this->otherClient = User::factory()->client()->create();
    $this->mitra = User::factory()->mitra()->create();

    $package = Package::factory()->aktif()->forMitra($this->mitra)->create();

    $this->booking = Booking::factory()
        ->forPackage($package)
        ->forClient($this->client)
        ->confirmed()
        ->create([
            'tanggal_keberangkatan' => Timezone::today($package->timezone)->addDay()->format('Y-m-d'),
        ]);

    Payment::factory()->verified()->create([
        'booking_id' => $this->booking->id,
        'jumlah' => $this->booking->total_harga,
    ]);
});

it('it_allows_owner_to_request_refund', function () {
    $this->actingAs($this->client)
        ->post(route('client.bookings.refund', $this->booking), [
            'reason' => 'REQUESTED_BY_CUSTOMER',
            'catatan' => 'Tidak jadi berangkat',
        ])
        ->assertRedirect()
        ->assertSessionHas('status', 'Pengajuan refund berhasil dikirim.');

    $this->assertDatabaseHas('refunds', [
        'booking_id' => $this->booking->id,
        'status' => 'PENDING',
        'requested_by_client' => $this->client->id,
        'reason' => 'REQUESTED_BY_CUSTOMER',
    ]);
});

it('it_forbids_requesting_refund_for_others_booking', function () {
    $this->actingAs($this->otherClient)
        ->post(route('client.bookings.refund', $this->booking), [
            'reason' => 'REQUESTED_BY_CUSTOMER',
            'catatan' => 'Tidak jadi berangkat',
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('refunds', 0);
});

it('it_forbids_requesting_refund_for_others_booking_even_with_invalid_payload', function () {
    $this->actingAs($this->otherClient)
        ->post(route('client.bookings.refund', $this->booking), [
            // Payload sengaja invalid: tanpa hardening authorize(), ini
            // menghasilkan 302/422 validasi sebelum Policy sempat jalan.
            'reason' => 'CANCELLATION',
            'catatan' => '',
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('refunds', 0);
});
