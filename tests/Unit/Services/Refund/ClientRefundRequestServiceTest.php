<?php

use App\Enums\BookingStatus;
use App\Enums\RefundReason;
use App\Enums\RefundStatus;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Services\Notification\Contracts\NotificationDispatcherInterface;
use App\Services\Refund\ClientRefundRequestService;
use App\Support\Timezone;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Mockery\MockInterface;
use Psr\Log\LoggerInterface;

uses(RefreshDatabase::class);

test('it_has_requested_by_client_column', function () {
    expect(Schema::hasColumn('refunds', 'requested_by_client'))->toBeTrue();
});

it('it_has_nullable_requested_by_client_foreign_key_and_index', function () {
    $kolom = collect(DB::select(<<<'SQL'
        SELECT is_nullable, data_type
        FROM information_schema.columns
        WHERE table_schema = current_schema()
          AND table_name = 'refunds'
          AND column_name = 'requested_by_client'
    SQL))->first();

    expect($kolom)->not->toBeNull()
        ->and($kolom->is_nullable)->toBe('YES')
        ->and($kolom->data_type)->toBe('uuid');

    $foreignKey = collect(DB::select(<<<'SQL'
        SELECT rc.delete_rule
        FROM information_schema.referential_constraints rc
        JOIN information_schema.key_column_usage kcu
          ON kcu.constraint_catalog = rc.constraint_catalog
         AND kcu.constraint_schema = rc.constraint_schema
         AND kcu.constraint_name = rc.constraint_name
        WHERE kcu.table_schema = current_schema()
          AND kcu.table_name = 'refunds'
          AND kcu.column_name = 'requested_by_client'
    SQL))->first();

    expect($foreignKey)->not->toBeNull()
        ->and($foreignKey->delete_rule)->toBe('SET NULL');

    $index = collect(DB::select(<<<'SQL'
        SELECT indexname
        FROM pg_indexes
        WHERE schemaname = current_schema()
          AND tablename = 'refunds'
          AND indexname LIKE '%requested_by_client%'
    SQL))->first();

    expect($index)->not->toBeNull();
});

/*
|==========================================================================
| HELPER — data refund client (butuh DB sungguhan)
|==========================================================================
*/

if (! function_exists('createClientRefundBooking')) {
    /**
     * Booking confirmed yang memenuhi syarat diajukan refund.
     *
     * @param  array<string, mixed>  $attributes
     */
    function createClientRefundBooking(User $client, User $mitra, array $attributes = []): Booking
    {
        $package = Package::factory()->aktif()->forMitra($mitra)->create();

        return Booking::factory()
            ->forPackage($package)
            ->forClient($client)
            ->confirmed()
            ->create(array_merge([
                'tanggal_keberangkatan' => Timezone::today($package->timezone)->addDay()->format('Y-m-d'),
                'total_harga' => 1_250_000,
            ], $attributes));
    }
}

if (! function_exists('createClientRefundScenario')) {
    /**
     * @param  array<string, mixed>  $attributes
     * @return array{client: User, otherClient: User, mitra: User, booking: Booking}
     */
    function createClientRefundScenario(
        array $attributes = [],
        bool $withPayment = true,
        bool $withActiveRefund = false,
    ): array {
        $client = User::factory()->client()->create();
        $otherClient = User::factory()->client()->create();
        $mitra = User::factory()->mitra()->create();
        $booking = createClientRefundBooking($client, $mitra, $attributes);

        if ($withPayment) {
            Payment::factory()->verified()->create([
                'booking_id' => $booking->id,
                'jumlah' => $booking->total_harga,
            ]);
        }

        if ($withActiveRefund) {
            Refund::factory()->create([
                'booking_id' => $booking->id,
                'mitra_id' => $mitra->id,
                'status' => RefundStatus::PENDING->value,
            ]);
        }

        return compact('client', 'otherClient', 'mitra', 'booking');
    }
}

/*
|==========================================================================
| TASK 2 — Service pengajuan refund client
|==========================================================================
*/

it('it_creates_pending_refund_for_eligible_booking', function () {
    $client = User::factory()->client()->create();
    $mitra = User::factory()->mitra()->create();
    $booking = createClientRefundBooking($client, $mitra);

    Payment::factory()->verified()->create([
        'booking_id' => $booking->id,
        'jumlah' => $booking->total_harga,
    ]);

    $this->mock(NotificationDispatcherInterface::class, function (MockInterface $mock) use ($mitra, $booking): void {
        $mock->shouldReceive('send')
            ->once()
            ->withArgs(function (
                User $user,
                string $tipe,
                string $judul,
                string $pesan,
                array $data,
            ) use ($mitra, $booking): bool {
                return $user->is($mitra)
                    && $tipe === 'refund_requested'
                    && $judul !== ''
                    && $pesan !== ''
                    && ($data['refund_id'] ?? null) !== null
                    && ($data['booking_id'] ?? null) === $booking->id
                    && ($data['booking_kode'] ?? null) === $booking->kode;
            });
    });

    $sebelum = Refund::count();
    $paymentNegatifSebelum = Payment::where('jumlah', '<', 0)->count();

    $refund = app(ClientRefundRequestService::class)->request(
        $client,
        $booking,
        RefundReason::REQUESTED_BY_CUSTOMER,
        'Tidak jadi berangkat',
    );

    expect(Refund::count())->toBe($sebelum + 1)
        ->and($refund->status)->toBe(RefundStatus::PENDING)
        ->and((float) $refund->amount)->toBe((float) $booking->total_harga)
        ->and($refund->requested_by_client)->toBe($client->id)
        ->and($refund->initiated_by_mitra)->toBeNull()
        ->and($refund->mitra_id)->toBe($mitra->id)
        ->and($refund->catatan)->toContain('[Pengajuan Client]')
        ->and($refund->catatan)->toContain('Tidak jadi berangkat')
        // Anti-goal: uang belum bergerak sebelum mitra menyetujui.
        ->and(Payment::where('jumlah', '<', 0)->count())->toBe($paymentNegatifSebelum);
});

it('it_rejects_ineligible_bookings', function (Closure $setupCase): void {
    [$client, $booking] = $setupCase();
    $sebelum = Refund::count();

    expect(fn () => app(ClientRefundRequestService::class)->request(
        $client,
        $booking,
        RefundReason::REQUESTED_BY_CUSTOMER,
        'Tidak jadi berangkat',
    ))->toThrow(ValidationException::class);

    // Termasuk kasus refund existing: tidak boleh ada refund baru.
    expect(Refund::count())->toBe($sebelum);
})->with([
    'booking milik client lain' => function (): array {
        $s = createClientRefundScenario();

        return [$s['otherClient'], $s['booking']];
    },
    'booking pending_payment' => function (): array {
        $s = createClientRefundScenario(['status' => BookingStatus::PENDING_PAYMENT->value]);

        return [$s['client'], $s['booking']];
    },
    'refund PENDING existing' => function (): array {
        $s = createClientRefundScenario(withActiveRefund: true);

        return [$s['client'], $s['booking']];
    },
    'tanggal keberangkatan kemarin' => function (): array {
        $s = createClientRefundScenario([
            'tanggal_keberangkatan' => Timezone::today()->subDay()->format('Y-m-d'),
        ]);

        return [$s['client'], $s['booking']];
    },
]);

it('it_keeps_refund_when_notification_fails', function () {
    $s = createClientRefundScenario();

    $this->mock(NotificationDispatcherInterface::class, function (MockInterface $mock): void {
        $mock->shouldReceive('send')->once()->andThrow(new RuntimeException('FCM gagal'));
    });

    $sebelum = Refund::count();

    $refund = app(ClientRefundRequestService::class)->request(
        $s['client'],
        $s['booking'],
        RefundReason::REQUESTED_BY_CUSTOMER,
        'Tidak jadi berangkat',
    );

    expect(Refund::count())->toBe($sebelum + 1)
        ->and($refund->status)->toBe(RefundStatus::PENDING)
        ->and($refund->requested_by_client)->toBe($s['client']->id);
});

it('it_logs_audit_for_client_refund_request', function () {
    $s = createClientRefundScenario();

    // Mock dispatcher agar tidak ada notifikasi sungguhan; audit tetap
    // diverifikasi terpisah lewat channel `audit`.
    $this->mock(NotificationDispatcherInterface::class, function (MockInterface $mock): void {
        $mock->shouldReceive('send')->once()->andReturnNull();
    });

    $audit = Mockery::mock(LoggerInterface::class);
    $audit->shouldReceive('info')
        ->once()
        ->withArgs(function (string $action, array $context) use ($s): bool {
            return $action === 'refund.requested_by_client'
                && ($context['actor_id'] ?? null) === $s['client']->id
                && ($context['actor_role'] ?? null) === 'client'
                && ($context['booking_id'] ?? null) === $s['booking']->id
                && ($context['booking_kode'] ?? null) === $s['booking']->kode
                && ($context['refund_id'] ?? null) !== null;
        })
        ->andReturnNull();

    Log::shouldReceive('channel')->with('audit')->andReturn($audit);
    Log::shouldReceive('driver')->byDefault()->andReturn($audit);
    Log::shouldReceive('info')->byDefault()->andReturnNull();
    Log::shouldReceive('warning')->byDefault()->andReturnNull();
    Log::shouldReceive('error')->byDefault()->andReturnNull();

    $refund = app(ClientRefundRequestService::class)->request(
        $s['client'],
        $s['booking'],
        RefundReason::REQUESTED_BY_CUSTOMER,
        'Tidak jadi berangkat',
    );

    expect($refund->status)->toBe(RefundStatus::PENDING);
});
