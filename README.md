# YFI Safety Patrol & 5S/5R

Sistem Informasi Safety Patrol dan 5S/5R untuk **PT Yahata Fastener Indonesia**. Mendukung pelaporan temuan (*Before*), tindak lanjut perbaikan (*After*) oleh PIC departemen tujuan, rekapitulasi & grafik periodik dengan ekspor Excel berbasis template, serta pengelolaan akun, area, dan departemen.

## Teknologi

- **Backend:** Laravel 13 (PHP ^8.3), Laravel Sanctum (`auth:sanctum`), PostgreSQL (`risk_rank()`, `v_findings`, array `text[]`, & constraint `CHECK`)
- **Frontend:** React 19, Vite 8, Tailwind CSS v4, Lucide React, `fflate` (ekspor `.xlsx` langsung dari template)

## Prasyarat

- PHP 8.3+ (dengan ekstensi `pdo_pgsql`) & Composer
- PostgreSQL
- Node.js & npm

## Setup Awal

1. Pasang dependensi backend dan frontend:
   ```sh
   composer install
   npm install
   ```

2. Buat file `.env` dan generate application key:
   ```sh
   cp .env.example .env
   php artisan key:generate
   ```

3. Sesuaikan konfigurasi PostgreSQL dan SSO di `.env`:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=sp-yahata
   DB_USERNAME=admin
   DB_PASSWORD=root

   # Minimal 32 karakter, harus sama dengan layanan Superapps
   SSO_SECRET=isi_secret_minimal_32_karakter
   ```

4. Jalankan migrasi database:
   ```sh
   php artisan migrate
   ```
   *(Opsional)* Untuk mengisi data temuan contoh setelah tabel `users`, `areas`, dan `departments` terisi:
   ```sh
   php artisan db:seed --class=ContohSeeder
   ```

## Menjalankan di Lokal

Jalankan backend Laravel dan frontend Vite di dua terminal (Vite di port `5173` sudah dikonfigurasi mem-proxy `/api` ke `http://127.0.0.1:8000`):

```sh
# Terminal 1 - Backend API (http://127.0.0.1:8000)
php artisan serve

# Terminal 2 - Frontend Vite (http://localhost:5173)
npm run dev
```

*(Di Windows tersedia juga `start.bat` untuk menjalankan keduanya dan `stop.bat` untuk menghentikannya.)*

### Masuk / Login SSO di Lokal

Secara default, aplikasi ini menggunakan pintu masuk **Superapps (SSO)** (`VITE_SUPERAPPS_URL`, default port `5174`). Jika Superapps belum dijalankan di lokal, Anda dapat membuat tiket SSO uji sekali pakai melalui Artisan:

```sh
php artisan sso:tiket <nik>
```

Lalu buka URL berikut di browser:

```text
http://localhost:5173/sso#tiket=<hasil_tiket>
```

## Peran Pengguna

- **`user`**: melapor temuan baru (*Before*) dan menutup temuan (*After*) yang ditujukan ke departemennya.
- **`admin`**: memantau seluruh temuan (`Open` dan `Closed`) serta mengakses menu **Rekap & Grafik** (ekspor `.xlsx`).
- **`superadmin`**: memiliki seluruh akses `admin` ditambah menu **Kelola Akun & Data** (pengguna, area, dan departemen).

## Pengujian & Perintah Berguna

```sh
# Lint frontend
npm run lint

# Build produksi frontend (output ke dist/)
npm run build

# Unit test perhitungan rekap & generator Excel
node src/rekap.test.js
node src/xlsx.test.js

# Cek format kode PHP
php vendor/bin/pint --test
```

> **Catatan PHPUnit:** `tests/Feature/PatrolTest.php` menggunakan fitur khusus PostgreSQL (`text[]`, fungsi `risk_rank`, view `v_findings`). Pastikan konfigurasi database pengujian di `phpunit.xml` mengarah ke database uji PostgreSQL sebelum menjalankan `php artisan test`.

## Struktur Utama

- `app/Http/Controllers/PatrolController.php` — endpoint autentikasi (`login`, `sso`, `logout`), profil, master data, tugas, temuan, resolusi, dan foto privat.
- `app/Http/Controllers/SuperadminController.php` — CRUD pengguna, area, dan departemen khusus `superadmin`.
- `app/SsoTicket.php` — pembuatan dan verifikasi tiket HMAC-SHA256 untuk SSO Superapps.
- `routes/api.php` — definisi seluruh endpoint `/api/*`.
- `database/migrations/` — skema tabel, constraint PostgreSQL, dan view `v_findings`.
- `src/` — kode sumber React SPA (`App.jsx`, `api.js`, `ui.jsx`, `rekap.js`, `xlsx.js`, dan `pages/`).
- `public/rekap-template.xlsx` & `scripts/buat_template.py` — template laporan Excel beserta skrip pembuatnya.
