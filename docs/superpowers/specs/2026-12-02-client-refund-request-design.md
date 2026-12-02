# Desain: Pengajuan Refund oleh Client (Opsi B)

## Intent

Saat ini client yang bookingnya sudah dibayar tidak bisa meminta refund sendiri; ia harus menghubungi mitra. Ini menambah beban chat, tidak ada antrean pengajuan, dan jejak auditnya lemah. Kita ingin client bisa **mengajukan** refund, sementara **mitra tetap yang memutuskan** dan menguasai dana.

## Goals

- Client mengajukan refund dari halaman detail booking yang sudah dibayar.
- Pengajuan masuk sebagai `Refund` berstatus `PENDING` dan terlihat di `/mitra/refunds`.
- Mitra tetap memakai alur `Setujui` / `Tolak` / `Unggah Bukti` yang sudah ada.
- Client melihat status refund di detail booking dan menerima notifikasi.
- Setiap transisi tercatat di `AuditLogger`.

## Non-goals

- Refund instan/otomatis tanpa persetujuan mitra (opsi C ditolak).
- Mengubah logika payout Xendit, gateway refund, atau webhook.
- Memberi admin aksi selain monitoring (sesuai aturan-existing).
- Mengubah alur pembatalan booking belum dibayar.

## Anti-goals

- Client bisa mengajukan refund berulang untuk satu booking.
- Client bisa mengajukan refund setelah trip selesai atau setelah dana cair tanpa jalur manual yang jelas.
- Pengajuan yang langsung mengurangi saldo atau membuat Payment negatif sebelum mitra menyetujui.

## Constraints

- Stack: Laravel 13, Inertia v3, Svelte 5 runes, PostgreSQL.
- `refunds` sudah punya `reason = REQUESTED_BY_CUSTOMER`, `status = PENDING`, `catatan`, dan `initiated_by_mitra`.
- Alur approval existing: `PENDING → SUCCEEDED` (gateway) atau `→ AWAITING_PROOF → SUCCEEDED` (manual), dengan Payment negatif dibuat saat penyelesaian.
- Notifikasi in-app + push lewat `NotificationDispatcherInterface`; dikirim di luar transaksi DB.
- Semua "today/now" bisnis memakai `App\Support\Timezone`, bukan `now()` mentah.
- Row-lock + re-check status di dalam transaksi; efek samping setelah commit.
- UI Teks Indonesia, Svelte 5 runes, api wrapper `resources/js/api/client.ts`.
- Branch kerja: `feature/client-refund-request`.
- Artifact UML/screenshot (`docs/uml/`, dua spec generator) **lokal saja**, tidak masuk GitHub — di-exclude lewat `.git/info/exclude`.

## Approaches yang dipertimbangkan

1. **Status quo + edukasi** — perbaiki pesan "hubungi mitra" dan tampilkan kebijakan refund. Murah, tapi tidak ada antrean/audit dan client tetap bergantung chat.
2. **Client mengajukan, mitra memutuskan** — dipilih. Memakai model/status/service existing, menambah route + form + validasi + notifikasi ke mitra. Risiko bisa dikendalikan dengan aturan eligibility.
3. **Refund instan otomatis** — ditolak. Bentrok dengan dana yang sudah cair ke mitra dan butuh kontrol fraud yang belum ada.

## Keputusan desain

- Route baru: `POST /client/bookings/{booking}/refund`, nama `client.bookings.refund`, di grup client yang sudah `verified`.
- Controller baru: `App\Http\Controllers\Client\RefundController@store` (tipis, delegasi ke service).
- FormRequest baru: `StoreClientRefundRequest` — alasan wajib (`REQUESTED_BY_CUSTOMER`, `DUPLICATE`, `OTHERS`), `catatan` wajib bila `OTHERS`, minimal 10 karakter.
- Service baru: `App\Services\Refund\ClientRefundRequestService`.
    - Cek kepemilikan booking (client = pemilik).
    - Cek booking sudah dibayar (ada Payment terverifikasi / status `confirmed` atau `payment_verified` legacy).
    - Cek belum ada refund aktif untuk booking itu.
    - Cek batas waktu: sebelum `tanggal_keberangkatan` lewat (memakai `Timezone`).
    - Buat `Refund` dengan `status = PENDING`, `reason` dari form, `amount = total_harga` (refund penuh), `catatan` diawali `[Pengajuan Client]`.
    - Audit log `refund.requested_by_client`, lalu notifikasi ke mitra pemilik booking **di luar transaksi**.
- Migration baru: tambah `requested_by_client` (nullable `foreignUuid` ke users, `nullOnDelete`) + index, untuk membedakan pengajuan client dari refund mitra. `initiated_by_mitra` tetap null pada pengajuan client.
- Tidak ada Payment negatif saat pengajuan — dibuat hanya saat mitra menyetujui (existing `RefundApprovalService`).
- Frontend: tombol **Ajukan Refund** di `Client/Bookings/Show.svelte` hanya untuk booking memenuhi syarat; modal konfirmasi berisi pilihan alasan + catatan; setelah submit, kartu **Status Refund** muncul dengan `PENDING`.
- API wrapper: tambah `requestRefund` di `resources/js/api/client.ts`.
- Notifikasi ke client sudah ada saat refund berhasil/ditolak; tambah notifikasi `refund_requested` ke mitra.

## Yang diserahkan ke builder

- Nama persis tipe notifikasi dan judul notifikasi mengikuti pola `refund_*` existing.
- Detail UI modal (textarea vs select) mengikuti komponen modal existing di halaman client.
- Test: Feature test untuk eligibility + pembuatan refund + notifikasi; komponen/Vitest untuk tombol & modal; E2E alur client→mitra→client bila diperlukan.
- Regenerate Wayfinder setelah perubahan route/controller.
