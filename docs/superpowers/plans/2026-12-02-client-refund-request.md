# Client Refund Request Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Client dapat mengajukan refund untuk booking yang sudah dibayar; mitra tetap memutuskan lewat alur refund yang sudah ada.

**Architecture:** Route baru di grup `/client` masuk ke `Client\RefundController`, yang mendelegasikan ke `ClientRefundRequestService`. Service membuat `Refund` berstatus `PENDING` tanpa Payment negatif, lalu mengirim notifikasi `refund_requested` ke mitra di luar transaksi. Frontend menambah tombol + modal di detail booking client.

**Tech Stack:** Laravel 13, Inertia v3, Svelte 5 runes, PostgreSQL, Pest, Vitest, Wayfinder.

**Spec:** `docs/superpowers/specs/2026-12-02-client-refund-request-design.md`

## Global Constraints

- Branch kerja: `feature/client-refund-request`.
- Artifact UML/screenshot (`docs/uml/`, `e2e/screenshots.spec.ts`, `e2e/printables.spec.ts`) adalah lokal saja — sudah di-exclude via `.git/info/exclude`; jangan di-`git add`.
- Logika "hari ini"/"sekarang" bisnis wajib memakai `App\Support\Timezone`, bukan `now()` langsung.
- Database menyimpan UTC; tanggal murni bertipe `DATE`.
- Audit ditulis **di dalam** transaksi; notifikasi dan event dikirim **setelah commit**; cek ulang status di dalam transaksi setelah row-lock.
- Gunakan `App\Support\AuditLogger` untuk aksi security-relevant.
- Status refund: `PENDING → SUCCEEDED` (gateway) atau `→ AWAITING_PROOF → SUCCEEDED` (manual); admin monitoring-only.
- Teks UI dan komentar dalam bahasa Indonesia.
- Svelte 5 runes only; navigasi pakai `router`/wrapper `resources/js/api/*.ts`, bukan `fetch` mentah.
- Regenerate Wayfinder dengan `php artisan wayfinder:generate --with-form` setelah perubahan route/controller.
- Gate sebelum selesai: `bun run check`, `bun run types:check`, `php artisan test`, `composer test`.

## Review Focus

- Booking bukan milik client → harus ditolak authorization, bukan sekadar 404. Dipotong di Task 4 lewat test HTTP 403.
- Booking belum dibayar / status `cancelled` / trip sudah berangkat → harus ditolak sebelum membuat Refund. Dipotong di Task 2 oleh test service.
- Sudah ada refund aktif pada booking → harus ditolak, tidak boleh duplikat. Dipotong di Task 2 oleh test service.
- Alasan `OTHERS` tanpa catatan → harus gagal validasi. Dipotong di Task 3 oleh test FormRequest.
- Kegagalan pengiriman notifikasi tidak boleh me-rollback Refund yang sudah dibuat. Dipotong di Task 2 dengan mock dispatcher yang melempar exception.

---

### Task 1: Kolom `requested_by_client` pada refunds

**Files:**

- Create: `database/migrations/2026_12_02_000001_add_requested_by_client_to_refunds_table.php`
- Modify: `app/Models/Refund.php` (fillable + docblock relasi)
- Test: `tests/Unit/Services/Refund/ClientRefundRequestServiceTest.php`

**Interfaces:**

- Consumes: tidak ada.
- Produces: `refunds.requested_by_client` nullable `foreignUuid` ke `users`, `nullOnDelete`, dengan index; `Refund::$fillable` memuat `requested_by_client`; relasi `Refund::clientRequestor(): BelongsTo`.

- [ ] **Step 1: Tulis test gagal untuk keberadaan kolom**

Di `tests/Unit/Services/Refund/ClientRefundRequestServiceTest.php`, buat test `it_has_requested_by_client_column` yang melakukan `expect(Schema::hasColumn('refunds', 'requested_by_client'))->toBeTrue()` dengan `uses(RefreshDatabase::class)`.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test tests/Unit/Services/Refund/ClientRefundRequestServiceTest.php --filter=it_has_requested_by_client_column`
Expected: FAIL (kolom belum ada).

- [ ] **Step 3: Buat migration dan update model**

Migration: `Schema::table('refunds', fn (Blueprint $t) => $t->foreignUuid('requested_by_client')->nullable()->after('initiated_by_mitra')->constrained('users')->nullOnDelete())` + index; `down()` menghapus kolom. Tambah `'requested_by_client'` ke `$fillable`, docblock `@property string|null $requested_by_client`, `@property-read User|null $clientRequestor`, dan relasi `clientRequestor(): BelongsTo`.

- [ ] **Step 4: Jalankan test untuk memastikan lulus**

Run: `php artisan test tests/Unit/Services/Refund/ClientRefundRequestServiceTest.php --filter=it_has_requested_by_client_column`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add database/migrations/2026_12_02_000001_add_requested_by_client_to_refunds_table.php app/Models/Refund.php tests/Unit/Services/Refund/ClientRefundRequestServiceTest.php
git commit -m "feat(refund): add requested_by_client column and relation"
```

---

### Task 2: Service pengajuan refund client

**Files:**

- Create: `app/Services/Refund/ClientRefundRequestService.php`
- Modify: `tests/Unit/Services/Refund/ClientRefundRequestServiceTest.php`
- Create: `app/Enums/RefundReason.php` — tidak diubah; pakai `REQUESTED_BY_CUSTOMER`, `DUPLICATE`, `OTHERS`.

**Interfaces:**

- Consumes: `NotificationDispatcherInterface::send(User $user, string $tipe, string $judul, string $pesan, array $data = []): void`; `Timezone::today(?string $tz = null): CarbonImmutable`; `AuditLogger::log(...)`.
- Produces: `ClientRefundRequestService::request(User $client, Booking $booking, RefundReason $reason, string $catatan): Refund` — melempar `ValidationException` bila tidak eligible; mengembalikan `Refund` status `PENDING`, `amount = booking.total_harga`, `reason`, `catatan` diawali `[Pengajuan Client]`, `requested_by_client = client.id`, `initiated_by_mitra = null`.

- [ ] **Step 1: Tulis test gagal untuk pembuatan refund**

Tambah test `it_creates_pending_refund_for_eligible_booking`: buat client, mitra, package, booking status `confirmed` dengan Payment terverifikasi, tanggal keberangkatan besok; panggil `request(...)` dengan `RefundReason::REQUESTED_BY_CUSTOMER` dan catatan `"Tidak jadi berangkat"`; assert `Refund` bertambah 1, status `PENDING`, `amount` sama dengan `total_harga`, `requested_by_client` = client id, `initiated_by_mitra` null, dan `catatan` mengandung `[Pengajuan Client]`.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test tests/Unit/Services/Refund/ClientRefundRequestServiceTest.php --filter=it_creates_pending_refund_for_eligible_booking`
Expected: FAIL (class belum ada).

- [ ] **Step 3: Implementasikan service**

Buat `ClientRefundRequestService` dengan method `request(User $client, Booking $booking, RefundReason $reason, string $catatan): Refund`. Guard sebelum transaksi: `booking.user_id === client.id`, status termasuk `CONFIRMED`/`PAYMENT_VERIFIED`, ada Payment terverifikasi, belum ada Refund aktif (`PENDING`/`AWAITING_PROOF`), dan `tanggal_keberangkatan` tidak sebelum `Timezone::today($booking->timezone ?? null)`. Di dalam `DB::transaction`, lock booking via `BookingRepositoryInterface::findByIdForUpdate`, ulangi guard, buat Refund, tulis `AuditLogger::log('refund.requested_by_client', ...)`. Setelah commit, kirim notifikasi `refund_requested` ke `booking.mitra` memakai `$data = ['refund_id' => ..., 'booking_id' => ..., 'booking_kode' => ...]`.

- [ ] **Step 4: Jalankan test untuk memastikan lulus**

Run: `php artisan test tests/Unit/Services/Refund/ClientRefundRequestServiceTest.php --filter=it_creates_pending_refund_for_eligible_booking`
Expected: PASS.

- [ ] **Step 5: Tulis test gagal untuk kasus tidak eligible**

Tambah test `it_rejects_ineligible_bookings` dengan dataset: booking milik client lain; booking `pending_payment`; booking dengan refund `PENDING`existing; booking dengan `tanggal_keberangkatan` kemarin. Setiap kasal expect `ValidationException` dan `Refund::count() === 0`.

- [ ] **Step 6: Jalankan test untuk memastikan gagal**

Run: `php artisan test tests/Unit/Services/Refund/ClientRefundRequestServiceTest.php --filter=it_rejects_ineligible_bookings`
Expected: FAIL pada sebagian kasus sebelum guard lengkap.

- [ ] **Step 7: Lengkapi guard hingga semua kasus lulus**

Tambahkan guard yang belum ada pada method `request` sesuai Step 3.

- [ ] **Step 8: Jalankan test untuk memastikan lulus**

Run: `php artisan test tests/Unit/Services/Refund/ClientRefundRequestServiceTest.php`
Expected: PASS.

- [ ] **Step 9: Tulis test notifikasi gagal tidak me-rollback**

Tambah test `it_keeps_refund_when_notification_fails`: mock `NotificationDispatcherInterface` agar `send()` melempar `RuntimeException`; panggil `request(...)`; expect Refund tetap tersimpan dan tidak ada exception yang bocor.

- [ ] **Step 10: Jalankan test untuk memastikan lulus**

Run: `php artisan test tests/Unit/Services/Refund/ClientRefundRequestServiceTest.php --filter=it_keeps_refund_when_notification_fails`
Expected: PASS.

- [ ] **Step 11: Commit**

```bash
git add app/Services/Refund/ClientRefundRequestService.php tests/Unit/Services/Refund/ClientRefundRequestServiceTest.php
git commit -m "feat(refund): add client refund request service"
```

---

### Task 3: FormRequest `StoreClientRefundRequest`

**Files:**

- Create: `app/Http/Requests/Client/StoreClientRefundRequest.php`
- Create: `tests/Feature/Client/StoreClientRefundRequestTest.php`

**Interfaces:**

- Consumes: `RefundReason::values()` dan `RefundReason::requiresCatatan()`.
- Produces: `StoreClientRefundRequest::refundData(): array{reason: RefundReason, catatan: string}`.

- [ ] **Step 1: Tulis test gagal untuk validasi**

Di `tests/Feature/Client/StoreClientRefundRequestTest.php`, buat test `it_validates_reason_and_catatan`: `Validator::make` dengan data `{reason: 'OTHERS', catatan: ''}` harus gagal pada `catatan`; `{reason: 'REQUESTED_BY_CUSTOMER', catatan: str_repeat('a', 10)}` harus lolos; `{reason: 'CANCELLATION', ...}` harus gagal pada `reason`.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test tests/Feature/Client/StoreClientRefundRequestTest.php`
Expected: FAIL (class belum ada).

- [ ] **Step 3: Implementasikan FormRequest**

`authorize(): bool` mengembalikan true hanya bila user adalah client **dan** route param `booking` adalah `Booking` yang boleh dilihatnya (`$user->can('view', $booking)`), sehingga client lain mendapat 403 sebelum validasi. `prepareForValidation()` melakukan trim pada `catatan`. `rules()`: `reason => ['required', Rule::enum(RefundReason::class), Rule::in([REQUESTED_BY_CUSTOMER, DUPLICATE, OTHERS])]` (implementasikan dengan `Rule::in` atas `->value`), `catatan => ['nullable', 'string', 'min:10', 'max:1000', required_if:reason,OTHERS]`. `refundData()` mengembalikan `reason` sebagai `RefundReason::from(...)` dan `catatan` string. `messages()` berbahasa Indonesia.

- [ ] **Step 4: Jalankan test untuk memastikan lulus**

Run: `php artisan test tests/Feature/Client/StoreClientRefundRequestTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Requests/Client/StoreClientRefundRequest.php tests/Feature/Client/StoreClientRefundRequestTest.php
git commit -m "feat(refund): validate client refund request input"
```

---

### Task 4: Route, controller, dan API wrapper

**Files:**

- Modify: `routes/web.php` (di grup bookings client, dekat route cancel)
- Create: `app/Http/Controllers/Client/RefundController.php`
- Modify: `resources/js/api/client.ts`
- Modify: `tests/Feature/Client/BookingControllerTest.php` (atau buat `tests/Feature/Client/RefundControllerTest.php`)
- Regenerate: `resources/js/routes/*` via Wayfinder (gitignored)

**Interfaces:**

- Consumes: `StoreClientRefundRequest::refundData()` dari Task 3; `ClientRefundRequestService::request()` dari Task 2.
- Produces: route bernama `client.bookings.refund`; `Client\RefundController@store(StoreClientRefundRequest $request, Booking $booking): RedirectResponse`; `requestRefund(bookingId: string, data: RequestPayload, options?: ClientOptions)` di `resources/js/api/client.ts`.

- [ ] **Step 1: Tulis test gagal untuk route dan controller**

Buat `tests/Feature/Client/RefundControllerTest.php`. Test `it_allows_owner_to_request_refund`: login sebagai client pemilik booking `confirmed` yang memenuhi syarat, `post(route('client.bookings.refund', $booking), ['reason' => 'REQUESTED_BY_CUSTOMER', 'catatan' => 'Tidak jadi berangkat'])`, expect redirect, `assertDatabaseHas('refunds', ['booking_id' => ..., 'status' => 'PENDING', 'requested_by_client' => ...])`, dan flash status. Test `it_forbids_requesting_refund_for_others_booking`: login client lain, expect 403 dan tidak ada Refund baru.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `php artisan test tests/Feature/Client/RefundControllerTest.php`
Expected: FAIL (route belum ada).

- [ ] **Step 3: Tambah route, controller, dan wrapper API**

Tambah import `use App\Http\Controllers\Client\RefundController as ClientRefundController;` di bagian import `routes/web.php`. Route: `Route::post('/{booking}/refund', [ClientRefundController::class, 'store'])->name('refund')` di dalam `Route::prefix('bookings')->name('bookings.')` grup client. Controller: `$this->authorize('view', $booking)` sebagai lapisan otorisasi pertama (403 untuk non-owner); service tetap mengulang cek kepemilikan di dalam transaksi sebagai lapisan kedua. Controller lalu memanggil service dan kembali `back()->with('status', 'Pengajuan refund berhasil dikirim.')`. Tambah `requestRefund` di `resources/js/api/client.ts` mengikuti pola `cancelBooking`. Jalankan `php artisan wayfinder:generate --with-form`.

- [ ] **Step 4: Jalankan test untuk memastikan lulus**

Run: `php artisan test tests/Feature/Client/RefundControllerTest.php`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add routes/web.php app/Http/Controllers/Client/RefundController.php resources/js/api/client.ts tests/Feature/Client/RefundControllerTest.php
git commit -m "feat(refund): add client refund request route and controller"
```

---

### Task 5: UI tombol dan modal di detail booking client

**Files:**

- Modify: `resources/js/pages/Client/Bookings/Show.svelte`
- Create: `resources/js/pages/Client/Bookings/__test__/Show.test.ts` (tambah test) atau file test khusus komponen modal bila dibuat terpisah
- Modify: `resources/js/pages/Client/Bookings/Show.svelte` untuk memakai `requestRefund` dari Task 4

**Interfaces:**

- Consumes: `requestRefund(bookingId, data, options)` dari Task 4; props `booking` dan `refunds` yang sudah ada di halaman; `canRequestRefund` diturunkan di frontend dari status booking, keberadaan refund, dan tanggal keberangkatan (backup; keputusan akhir tetap di backend).
- Produces: tombol **Ajukan Refund** yang hanya muncul untuk booking eligible; modal berisi pilihan alasan (`Permintaan Client`, `Duplikasi Transaksi`, `Lainnya`) + catatan; setelah submit kartu **Status Refund** menampilkan `PENDING`.

- [ ] **Step 1: Tulis test gagal untuk tombol**

Tambah test di `resources/js/pages/Client/Bookings/__test__/Show.test.ts`: booking `confirmed`, tanpa refund, tanggal keberangkatan besok → tombol `Ajukan Refund` muncul; booking `completed` atau sudah punya refund → tombol tidak muncul.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `bun run test resources/js/pages/Client/Bookings/__test__/Show.test.ts`
Expected: FAIL (tombol belum ada).

- [ ] **Step 3: Implementasikan tombol dan modal**

Tambah state `showRefundModal`, `alasan`, `catatan`, `refundProcessing`. Hitung `canRequestRefund` dengan `$derived`. Tombol memanggil handler yang membuka modal. Modal memakai pola modal existing di halaman client; submit memanggil `requestRefund(booking.id, { reason: alasan, catatan }, { onSuccess, onError, onFinish })`. Setelah sukses, tutup modal dan reload props halaman lewat `router.reload(..., { only: ['booking', 'refunds'] })`.

- [ ] **Step 4: Jalankan test untuk memastikan lulus**

Run: `bun run test resources/js/pages/Client/Bookings/__test__/Show.test.ts`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add resources/js/pages/Client/Bookings/Show.svelte resources/js/pages/Client/Bookings/__test__/Show.test.ts
git commit -m "feat(refund): add client refund request button and modal"
```

---

### Task 6: Verifikasi akhir

**Files:** tidak ada file baru.

**Interfaces:**

- Consumes: semua task sebelumnya.

- [ ] **Step 1: Jalankan gate frontend**

Run: `bun run check && bun run types:check && bun run test`
Expected: semua lulus.

- [ ] **Step 2: Jalankan gate backend**

Run: `composer test`
Expected: Pint, PHPStan level 7, dan Pest lulus.

- [ ] **Step 3: Pastikan artifact UML tidak ikut ter-commit**

Run: `git status --short`
Expected: tidak ada entri `docs/uml/`, `e2e/screenshots.spec.ts`, `e2e/printables.spec.ts`.

- [ ] **Step 4: Commit final bila ada perbaikan kecil**

```bash
git add -A
git commit -m "chore: finalize client refund request feature"
```

---

## Catatan eksekusi

- Jalankan task secara berurutan; tiap task menghasilkan commit sendiri.
- Jangan mengubah alur `RefundApprovalService`, gateway Xendit, atau admin refund.
- Jangan menambah aksi approve/reject ke admin.
