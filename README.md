<div align="center">
  <img src="docs/screenshots/landing.jpg" alt="SI-CANGKAL — Sinergi Pariwisata Banua" width="100%" />
</div>

<h1 align="center">SI-CANGKAL</h1>

<p align="center">
  <strong>Sinergi Pariwisata Banua.</strong><br />
  Platform pemesanan paket wisata untuk <b>client</b>, <b>mitra</b>, dan <b>admin</b> —
  dari katalog, pembayaran, E-Ticket QR, sampai laporan dan pencairan dana mitra.
</p>

<p align="center">
  <img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" />
  <img alt="Svelte 5" src="https://img.shields.io/badge/Svelte-5-FF3E00?logo=svelte&logoColor=white" />
  <img alt="Inertia v3" src="https://img.shields.io/badge/Inertia-v3-9553E9" />
  <img alt="Tailwind CSS v4" src="https://img.shields.io/badge/Tailwind-v4-06B6D4?logo=tailwindcss&logoColor=white" />
  <img alt="PostgreSQL 16" src="https://img.shields.io/badge/PostgreSQL-16-4169E1?logo=postgresql&logoColor=white" />
  <img alt="Bun" src="https://img.shields.io/badge/Bun-1.4-000000?logo=bun&logoColor=white" />
</p>

<p align="center">
  <a href="https://github.com/szaiii-id/si-cangkal/actions/workflows/tests.yml"><img alt="Tests" src="https://github.com/szaiii-id/si-cangkal/actions/workflows/tests.yml/badge.svg?branch=main" /></a>
  <a href="https://github.com/szaiii-id/si-cangkal/actions/workflows/e2e.yml"><img alt="E2E" src="https://github.com/szaiii-id/si-cangkal/actions/workflows/e2e.yml/badge.svg?branch=main" /></a>
</p>

<p align="center">
  <a href="#screenshot">Screenshot</a> ·
  <a href="#sorotan-fitur">Fitur</a> ·
  <a href="#tiga-peran-satu-alur">Peran</a> ·
  <a href="#alur-aplikasi">Alur</a> ·
  <a href="#tech-stack">Tech stack</a> ·
  <a href="#mulai-cepat">Mulai cepat</a> ·
  <a href="#testing--quality-gate">Testing</a> ·
  <a href="#deployment">Deployment</a>
</p>

---

## Sorotan fitur

| Fitur                 | Untuk         | Ringkasan                                                                              |
| --------------------- | ------------- | -------------------------------------------------------------------------------------- |
| Katalog & ulasan      | Client        | Pencarian, filter kategori, rating, dan ulasan dari trip yang sudah selesai             |
| Booking & E-Ticket    | Client        | Kode booking unik, E-Ticket QR, dan halaman verifikasi publik tanpa login               |
| Pembayaran            | Client, Mitra | Xendit Test Mode (Payment Session + webhook) atau transfer manual ke rekening mitra     |
| Manajemen trip        | Mitra         | Rencana harian, manifest peserta, dan penandaan trip selesai                            |
| Refund                | Client, Mitra | Pengajuan dari sisi client, refund gateway sebelum payout, bukti transfer untuk manual  |
| Pencairan dana        | Mitra         | Payout otomatis ke rekening mitra setelah trip selesai                                  |
| Laporan               | Mitra, Admin  | Pendapatan, kinerja mitra, export PDF dan Excel                                         |
| Notifikasi            | Semua         | In-app + push FCM, dikirim lewat job antrean `after_commit`                             |
| Keamanan              | Semua         | Policy per resource, rate limit, audit log, dan webhook yang terverifikasi              |
| Aksesibilitas         | Semua         | Target WCAG AA; axe scan berjalan di suite E2E                                          |

## Screenshot

<p align="center">
  <img src="docs/screenshots/tour.gif" alt="Tur singkat aplikasi SI-CANGKAL" width="100%" />
  <br />
  <sub>Tur singkat: landing → katalog → booking → dashboard mitra → dashboard admin.</sub>
</p>

**Client** — katalog, detail paket, booking, dan dashboard.

| Dashboard client                                           | Katalog paket                                       |
| ---------------------------------------------------------- | --------------------------------------------------- |
| ![Dashboard client](docs/screenshots/client-dashboard.jpg) | ![Katalog paket](docs/screenshots/client-catalog.jpg) |

| Detail paket                                     | Booking & pembayaran                              |
| ------------------------------------------------ | ------------------------------------------------- |
| ![Detail paket](docs/screenshots/client-package.jpg) | ![Booking](docs/screenshots/client-booking.jpg) |

**Mitra** — kelola paket, trip, dan penerimaan booking.

| Dashboard mitra                                          | Paket wisata                                        |
| -------------------------------------------------------- | --------------------------------------------------- |
| ![Dashboard mitra](docs/screenshots/mitra-dashboard.jpg) | ![Paket mitra](docs/screenshots/mitra-packages.jpg) |

| Detail trip & manifest                             | Booking masuk                                        |
| -------------------------------------------------- | ----------------------------------------------------- |
| ![Detail trip](docs/screenshots/mitra-trip.jpg)    | ![Booking masuk](docs/screenshots/mitra-bookings.jpg) |

**Admin** — monitoring transaksi dan laporan.

| Dashboard admin                                             | Laporan pendapatan                                          |
| ----------------------------------------------------------- | ----------------------------------------------------------- |
| ![Dashboard admin](docs/screenshots/admin-dashboard.jpg)    | ![Laporan pendapatan](docs/screenshots/admin-reports.jpg)   |

**Halaman publik & pembayaran** — E-Ticket QR, invoice, dan checkout Xendit Test Mode.

| Verifikasi E-Ticket                                         | Invoice publik                                              |
| ----------------------------------------------------------- | ----------------------------------------------------------- |
| ![Verifikasi E-Ticket](docs/screenshots/eticket.jpg)        | ![Invoice](docs/screenshots/invoice.jpg)                    |

<p align="center">
  <img src="docs/screenshots/xendit-checkout.jpg" alt="Checkout Xendit Test Mode" width="72%" />
</p>

**Mobile** — layout responsif untuk client dan mitra.

<p align="center">
  <img src="docs/screenshots/mobile-landing.jpg" alt="Landing mobile" width="23%" />
  <img src="docs/screenshots/mobile-dashboard.jpg" alt="Dashboard client mobile" width="23%" />
  <img src="docs/screenshots/mobile-catalog.jpg" alt="Katalog mobile" width="23%" />
  <img src="docs/screenshots/mobile-booking.jpg" alt="Booking mobile" width="23%" />
</p>

<sub>Screenshot diambil dari aplikasi yang berjalan dengan data <code>TestSeeder</code>. Angka dan nama pada gambar adalah data demo.</sub>

## Tiga peran, satu alur

| Peran      | Yang bisa dilakukan                                                                                                                          |
| ---------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| **Client** | Cari paket, booking, bayar, ajukan refund, beri ulasan, unduh E-Ticket                                                                       |
| **Mitra**  | Onboarding + rekening bank, kelola paket, verifikasi pembayaran, jalankan trip, unggah bukti refund, terima payout                            |
| **Admin**  | Pantau user, booking, trip, refund, dan laporan. Untuk refund, admin bersifat **monitoring-only** (tidak approve/reject)                      |

## Alur aplikasi

```mermaid
flowchart TD
    A[Client memilih paket] --> B[Buat booking]
    B --> C{Metode pembayaran}
    C -->|Xendit| D[Payment Session]
    D --> E[Webhook terverifikasi]
    E --> F[Booking confirmed]
    C -->|Transfer manual| G[Upload bukti transfer]
    G --> H[Mitra verifikasi]
    H --> F
    F --> I[Event BookingConfirmed]
    I --> J[CreateTripForBooking<br/>Trip + TripDay]
    J --> K[GenerateETicketJob]
    J --> L[Scheduler aktivasi trip]
    L --> M[Mitra menandai trip selesai]
    M --> N[Client memberi ulasan]
    N --> O[Katalog menampilkan rating]
    M --> P[Payout ke rekening mitra]
```

Alur request mengikuti lapisan:

`routes/web.php` → Controller per role → FormRequest → Policy → Service → Repository (Contracts + Eloquent) → Model.

Binding repository/service ada di `app/Providers/AppServiceProvider.php`. Auto-discovery event **dimatikan**; `BookingConfirmed` dipetakan eksplisit di `EventServiceProvider` ke `CreateTripForBooking` (sync). Listener itu membuat `Trip` + `TripDay`, lalu mengantrekan `GenerateETicketJob`.

Notifikasi in-app/Push FCM ditangani `NotificationDispatcher` (push diantrekan sebagai `SendPushNotificationJob`), bukan oleh listener event. Semua job antrean memakai `after_commit=true` agar tidak dijalankan sebelum transaksi database selesai.

## Tech stack

| Komponen         | Versi / catatan                                                       |
| ---------------- | --------------------------------------------------------------------- |
| PHP              | ^8.3                                                                  |
| Laravel          | 13                                                                    |
| Inertia.js       | v3                                                                    |
| Svelte           | 5 (runes saja: `$props`, `$state`, `$derived`, `$effect`)             |
| Tailwind CSS     | v4, dikonfigurasi di `resources/css/app.css` (`@theme`)               |
| Frontend tooling | **Vite+** (`vp`), bukan Vite biasa                                    |
| Package manager  | **Bun** (`bun.lock`) — bukan npm/pnpm                                 |
| Database         | **PostgreSQL 16 wajib** (migrasi memakai `jsonb`)                     |
| PDF              | DomPDF (Blade di `resources/views/pdf` dan `resources/views/reports`) |
| Notifikasi       | Firebase Cloud Messaging + tabel `notifications`                      |

## Mulai cepat

```bash
composer install
bun install
cp .env.example .env
php artisan key:generate

# Nyalakan PostgreSQL 16 (docker). Jalankan sekali → membuat sicangkal_db
# dan sicangkal_db_testing lewat docker/postgres/init/01-create-testing-db.sql
docker compose up -d pgsql

php artisan migrate
php artisan wayfinder:generate --with-form

# Jalankan semua proses: serve + queue:listen + pail + Vite+
composer dev
```

Aplikasi tersedia di `http://localhost:8000`.

> **Catatan queue:** jalankan queue worker saat mengerjakan E-Ticket atau notifikasi. `composer dev` sudah menjalankannya.

## Konfigurasi

Sumber kebenaran adalah `.env.example`. Variabel yang paling sering diubah:

| Variabel               | Default                                       | Keterangan                                                        |
| ---------------------- | --------------------------------------------- | ----------------------------------------------------------------- |
| `APP_NAME`             | `SI-CANGKAL`                                  | Nama aplikasi                                                     |
| `APP_ENV`              | `local`                                       | `local` / `testing` / `production`                                |
| `APP_URL`              | `http://localhost:8000`                       | Harus `localhost` untuk E2E                                       |
| `APP_TIMEZONE`         | `Asia/Makassar`                               | **Diabaikan**—zona aplikasi hardcode `UTC`                        |
| `DB_*`                 | `127.0.0.1:5432`, `sicangkal_db`              | Database utama                                                    |
| `E2E_DB_*`             | `sicangkal_db_testing`                        | Database khusus Playwright                                        |
| `BREVO_API_KEY`        | kosong                                        | Pengirim email transaksional; di produksi set `MAIL_MAILER=brevo` |
| `FIREBASE_CREDENTIALS` | `storage/app/firebase/firebase-adminsdk.json` | Service account FCM (gitignored)                                  |
| `VITE_FIREBASE_*`      | kosong                                        | Konfigurasi Firebase sisi client                                  |
| `GOOGLE_CLIENT_*`      | kosong                                        | Login Google OAuth                                                |
| `AUTH_THROTTLE_*`      | lihat `.env.example`                          | Batas percobaan login/register/dll.                               |
| `XENDIT_*`             | lihat bagian Xendit Test Mode                 | Payment gateway Test Mode                                         |

Zona waktu: DB menyimpan **UTC**. Untuk logika "hari ini"/"sekarang" pakai `App\Support\Timezone`, **jangan** `now()` langsung. Timezone user/trip berformat IANA; default `Asia/Makassar`.

<details>
<summary><strong>Xendit Test Mode — konfigurasi dan alur pembayaran</strong></summary>

Aplikasi memakai **Xendit Test Mode (sandbox)**. Semua fitur yang dipakai tersedia **tanpa KYC, tanpa XenPlatform, dan tanpa aktivasi channel**: Payment Session, webhook, refund, dan payout ke rekening mitra.

Semua kode membaca kredensial lewat `config('payment.xendit.*')`. Satu-satunya tempat yang memanggil `env('XENDIT_...')` adalah `config/payment.php`.

**Yang perlu dilakukan di dashboard Xendit:**

1. Daftar akun, verifikasi email, isi pertanyaan bisnis dasar → langsung mendapat akses **Test Mode** dengan dana virtual. **Jangan ajukan verifikasi bisnis/KYC.**
2. Settings → API Keys → **Generate Secret Key**. Beri permission `Payment Write`, `Payment Read`, `Payout/Money-out Write`, dan `Balance/Transaction Read`.
3. Settings → Webhooks → daftarkan URL `https://<host>/payments/xendit/webhook` untuk event Payment, Payment Session, Refund, dan Payout v3 (bisa memakai satu endpoint yang sama). Path alias `/xendit/webhook` juga diterima bila URL sudah terdaftar dengan path itu.
4. Salin **Callback Verification Token** (`x-callback-token`) dari halaman yang sama.
5. Untuk lokal, buka tunnel HTTPS ke `http://localhost:8000` (mis. `ngrok http 8000`) dan pakai URL-nya sebagai callback URL testing. Dokumentasi Xendit menyebut ngrok untuk keperluan ini.
6. Balance → **Top Up** di Test Mode bila saldo kosong. Dana simulasi tidak nyata dan tidak bisa ditarik; bila menu top-up tidak ada, minta dummy balance ke CS Xendit.

Isi `.env` lokal (nilai tidak pernah di-commit):

```dotenv
XENDIT_SECRET_KEY=xnd_development_...
XENDIT_CALLBACK_TOKEN=...
XENDIT_INSTANT_PAYOUT_ENABLED=false
```

Verifikasi konfigurasi:

```bash
php artisan config:show payment
grep -rn "env('XENDIT_" app routes resources tests --include='*.php' --include='*.ts' --include='*.svelte'
```

Perintah `grep` harus menghasilkan **kosong** di luar `config/payment.php`.

Alur pembayaran:

1. Mitra onboarding seperti biasa: profil + rekening tersimpan di database lokal. **Tidak ada request ke Xendit saat mitra daftar.**
2. Client memilih **Bayar dengan Xendit** (atau mitra membuat payment link).
3. Aplikasi membuat Payment Session `POST /sessions`; client diarahkan ke halaman checkout Xendit yang menampilkan QRIS/VA/e-wallet/kartu.
4. Webhook `payment.capture` diverifikasi lewat `x-callback-token`, booking menjadi `confirmed`, E-Ticket dibuat.
5. Dana ditahan sampai trip selesai. Setelah mitra menyelesaikan trip, `DisburseToMitraJob` memanggil `POST /disbursements` ke rekening mitra. Endpoint `/v3/payouts` ditolak untuk bank domestik Indonesia pada sandbox ini, jadi aplikasi memakai endpoint legacy yang masih aktif di Test Mode. Webhook `payout.succeeded` (atau `v3_payout.succeeded`) menandai dana `SETTLED`.
6. Refund sebelum payout memakai `POST /v3/refunds`; setelah dana cair, refund dialihkan ke jalur manual mitra.

Flag `XENDIT_INSTANT_PAYOUT_ENABLED=true` memindah trigger payout ke saat webhook pembayaran sukses — berguna untuk demo, bukan kebijakan produksi.

E2E `e2e/payment/xendit-payment.spec.ts` menguji alur checkout ke halaman Xendit Test Mode, lalu mengirim payload webhook bertanda tangan ke endpoint aplikasi (bukan webhook yang dipicu Xendit). Spec ini **skip** kecuali `XENDIT_E2E_ENABLED=true` dan `XENDIT_CALLBACK_TOKEN` terisi. Untuk pembuktian penuh dengan webhook asli dari Xendit, jalankan manual dengan tunnel aktif dan verifikasi status `SETTLED` di database.

</details>

## Arsitektur

<details>
<summary><strong>Struktur direktori inti</strong></summary>

```
app/
├── Enums/                     # status & label (BookingStatus, TripStatus, ...)
├── Http/
│   ├── Controllers/{Admin,Mitra,Client}/
│   ├── Requests/              # FormRequest per aksi
│   └── Resources/             # shape JSON ke frontend
├── Models/
├── Policies/
├── Repositories/
│   ├── Contracts/
│   └── Eloquent/
├── Services/<Domain>/
├── Support/                   # Timezone, LikeEscaper, AuditLogger
└── Providers/
database/
├── migrations/
├── factories/
└── seeders/
resources/
├── js/
│   ├── pages/<Role>/          # halaman Inertia (nama = path)
│   ├── api/                   # wrapper URL manual untuk router
│   ├── utils/enums/           # mirror label/status dari PHP
│   └── types/                 # mirror tipe
├── css/app.css
└── views/{pdf,reports}/       # template DomPDF
routes/web.php
tests/                         # Pest (Feature + Unit)
e2e/                           # Playwright
docker/postgres/init/          # inisialisasi DB testing saat container pertama dibuat
```

</details>

Dua aturan frontend yang mudah terlewat:

- Halaman Inertia memakai nama **path-based**, mis. `Inertia::render('Client/Bookings/Show')`.
- File di `resources/js/{actions,routes,wayfinder}` dihasilkan Wayfinder dan **gitignored**—jangan diedit. Regenerate setelah route/controller berubah dengan `php artisan wayfinder:generate --with-form`.

Detail penting lain:

- **Timezone:** DB menyimpan UTC; gunakan `App\Support\Timezone` untuk semua logika "hari ini"/"sekarang".
- **Locking:** gunakan `findByIdForUpdate` pada Booking/Refund/Trip, cek ulang status di dalam transaksi, dan jalankan efek samping setelah commit.
- **Security helpers:** `App\Support\LikeEscaper` untuk pencarian `LIKE` dan `App\Support\AuditLogger` untuk aksi sensitif.
- **E-Ticket publik:** `GET /e-tickets/{uuid}` adalah halaman Blade non-Inertia, login-free, throttled, dan hanya menampilkan data yang disamarkan.

## Testing & quality gate

```bash
# Backend
php artisan test                      # seluruh Pest
php artisan test --filter=BookingControllerTest
composer test                         # config:clear -> Pint -> PHPStan -> Pest

# Frontend
bun run test                          # Vitest (jsdom)
bun run check                         # format + lint (type-aware)
bun run types:check                   # svelte-check — beda dengan composer types:check
composer types:check                  # PHPStan level 7

# E2E — WAJIB build dulu karena Playwright menyajikan public/build
bun run build
bun run test:e2e
bun run test:e2e e2e/auth/login.spec.ts --project=chromium
bun run test:e2e:shard:4
bun run test:e2e:rate-limit

# E2E pembayaran Xendit Test Mode (butuh tunnel + kredensial test)
bun run test:e2e e2e/payment/xendit-payment.spec.ts --project=chromium
```

`bun run check` **bukan** `svelte-check`; keduanya harus dijalankan. Komponen di `resources/js/components/ui/*` dikecualikan dari format/lint Vite+.

Sebelum selesai mengerjakan fitur backend/frontend, jalankan: `bun run check`, `bun run types:check`, `bun run test`, dan `composer test`.

### CI otomatis

Perintah tersebut juga dijalankan GitHub Actions setiap push/PR ke `main`:

- `.github/workflows/tests.yml` — Pint, PHPStan, `bun run check`, `bun run types:check`, Pest (dengan Postgres 16), Vitest, dan audit dependency. **Semua gate bersifat blocking.** `bun run audit:check` memakai allowlist advisori yang tercatat dan kedaluwarsa di `scripts/audit-check.ts`.
- `.github/workflows/e2e.yml` — Playwright chromium/firefox/webkit + rate-limit, lengkap dengan upload report.

Versi Bun di CI dipaku (`1.4.2`, variabel `BUN_VERSION`) agar perubahan rilis Bun tidak memecah build tanpa perubahan kode.

`.github/dependabot.yml` memantau pembaruan GitHub Actions, Composer, JavaScript/Bun, dan Docker setiap minggu.

<details>
<summary><strong>Catatan E2E</strong></summary>

- `.env.testing` sudah ter-commit dan dipakai Pest serta E2E.
- Playwright menyalakan `php -S` sendiri di `http://localhost:8000` dan **menolak** server yang sudah berjalan.
- Host harus `localhost`, **bukan** `127.0.0.1` (support check FCM).
- Butuh klien `psql` dan user DB dengan hak `CREATEDB`.
- Butuh file service account Firebase di `storage/app/firebase/` (gitignored; CI menulis dummy).
- `QUEUE_CONNECTION=sync` dipaksakan agar generasi E-Ticket deterministik—jangan diubah.
- WebKit hanya berjalan saat `CI=true`.
- Endpoint `/_test/*` hanya ada saat `APP_ENV=testing`.
- Detail lengkap: [`e2e/README.md`](e2e/README.md).

</details>

## Deployment

```bash
bun run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force
```

Pastikan `APP_DEBUG=false`, HTTPS dipaksakan otomatis di production, dan `MAIL_MAILER=brevo` + `BREVO_API_KEY` terisi. **Password tidak pernah ditulis ke log**: admin mengatur password sendiri lewat tautan reset yang dikirim Brevo (seeder produksi dapat memakai `ADMIN_PROD_PASSWORD`).

### Proses background di VPS/cPanel

- **Queue worker** wajib hidup terus (E-Ticket, notifikasi, payout). Pakai Supervisor, misalnya:
  `php artisan queue:work --tries=3 --backoff=10,30,60 --stop-when-empty` dijalankan ulang oleh Supervisor.
- **Scheduler** cukup satu cron entry:
  `* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1`
  Ini mencakup `bookings:expire`, `trips:activate`, `trips:complete` (01:00), dan rekonsiliasi Xendit tiap 5 menit.
- **Health check** untuk UptimeRobot: `GET /health/ready` (200 bila DB sehat dan tidak ada job gagal dalam 1 jam terakhir; 503 bila tidak). Jangan memakai `/up` saja karena hanya mengecek framework.
- **Alert job gagal**: isi `TELEGRAM_BOT_TOKEN` + `TELEGRAM_CHAT_ID` bila ingin notifikasi Telegram. Tanpa keduanya, kegagalan tetap tercatat di kanal `audit`.
- **File upload** memakai dua bucket Cloudflare R2 (`R2_PRIVATE_BUCKET` untuk bukti, `R2_PUBLIC_BUCKET` untuk cover/logo). Untuk produksi, sebaiknya `R2_PUBLIC_URL` memakai custom domain Cloudflare, bukan URL `r2.dev`.

## Dokumentasi

- [`e2e/README.md`](e2e/README.md) — panduan lengkap Playwright, fixture, dan sharding.
- [`docs/superpowers/specs`](docs/superpowers/specs) — desain fitur besar (payment gateway, refund, trust & retention, UUID).
- [`docs/superpowers/plans`](docs/superpowers/plans) — rencana implementasi per fitur.
- [`AGENTS.example.md`](AGENTS.example.md) — konvensi kerja untuk kontributor dan AI agent.

---

<p align="center">
  <sub>Dibangun dengan Laravel, Inertia, Svelte, Tailwind CSS, dan PostgreSQL.</sub><br />
  <sub>© SI-CANGKAL — Sistem Informasi Capaian Akselerasi Networking Global Kerjasama dan Lokal Kemitraan Pariwisata.</sub>
</p>
