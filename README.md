# LPS — Laporan Pembelajaran Siswa (Myra)

> **Ringkasan Singkat:** **LPS (Laporan Pembelajaran Siswa)** (dengan nama aplikasi *Myra*) adalah platform web **SaaS Multi-Tenant** (satu aplikasi yang bisa melayani banyak pondok pesantren/sekolah Islam sekaligus) untuk mencatat **jurnal setoran tahfidz harian**, **penilaian bulanan lintas divisi** (Tahfidz, Kesantrian, Akademik, Administrasi), **cetak rapor PDF**, dan **portal wali murid** agar orang tua bisa memantau perkembangan anaknya dari mana saja.

---

## Daftar Isi

1. [Untuk Siapa Aplikasi Ini & Peran Pengguna (7 Role)](#1-untuk-siapa-aplikasi-ini--peran-pengguna-7-role)
2. [Fitur-Fitur Utama & Alur Kerja](#2-fitur-fitur-utama--alur-kerja)
3. [Teknologi yang Digunakan (Penjelasan Sederhana)](#3-teknologi-yang-digunakan-penjelasan-sederhana)
4. [Penjelasan Isi & Struktur Folder Repositori](#4-penjelasan-isi--struktur-folder-repositori)
5. [Persiapan Awal (Yang Harus Diinstal)](#5-persiapan-awal-yang-harus-diinstal)
6. [Cara Menjalankan di Komputer Lokal (Step-by-Step)](#6-cara-menjalankan-di-komputer-lokal-step-by-step)
7. [Akun Demo Siap Pakai (Hasil Seeder)](#7-akun-demo-siap-pakai-hasil-seeder)
8. [Testing, Format Kode, & Arsitektur Produksi (Vercel + Supabase)](#8-testing-format-kode--arsitektur-produksi-vercel--supabase)
9. [Troubleshooting (Masalah Umum Pemula)](#9-troubleshooting-masalah-umum-pemula)

---

## 1. Untuk Siapa Aplikasi Ini & Peran Pengguna (7 Role)

Myra membagi hak akses secara ketat agar setiap pihak hanya melihat dan mengisi bagiannya masing-masing:

| Peran (`role`) | Tugas & Hak Akses |
| :--- | :--- |
| **`super_admin`** | Pengelola platform SaaS: menambah/menonaktifkan lembaga (pesantren/sekolah), mengatur logo platform, serta fitur *impersonation* (masuk sementara ke akun admin lembaga untuk bantuan teknis). |
| **`admin`** | Pengelola penuh satu lembaga: mengatur profil lembaga (logo, stempel, tanda tangan), master kelas, santri, akun staf/wali, jadwal, kalender akademik, konfigurasi field penilaian, mempublikasikan rapor, & ekspor PDF massal. |
| **`guru`** (Guru Tahfidz) | Mencatat jurnal setoran hafalan harian (mode per santri atau spreadsheet), menyinkronkan ke rapor bulanan, mengisi modul *Tahfidz*, dan melihat analitik (terbatas pada kelas yang ditugaskan). |
| **`wali_kelas`** | Mengisi penilaian modul *Akademik*, melihat analitik & kelengkapan rapor (terbatas pada kelas yang ditugaskan). |
| **`kesantrian`** | Mengisi penilaian modul *Kesantrian* (adab, asrama, kedisiplinan) & melihat kelengkapan rapor per kelas. |
| **`tu`** (Tata Usaha) | Mengisi penilaian modul *Administrasi* (SPP/keuangan) & melihat kelengkapan rapor seluruh lembaga. |
| **`wali_murid`** | Mengakses **Portal Orang Tua (`/parent/dashboard`)** untuk memantau progres hafalan anak-anaknya dan mengunduh rapor PDF yang sudah dipublikasikan. |

---

## 2. Fitur-Fitur Utama & Alur Kerja

1. **Tenant Gateway (`/gateway` / `/portal/{token}`):**
   - Setiap lembaga memiliki kode token unik (contoh: `MYRA-DEMO`, `ALHIKMAH-DEMO`). Pengguna memasukkan token lembaga terlebih dahulu sebelum login.
2. **Konfigurasi Modul Penilaian Dinamis (`ModuleSetting`):**
   - Admin bebas menentukan indikator/kolom penilaian apa saja yang ingin dipakai pada 4 kategori: **Tahfidz**, **Kesantrian**, **Akademik**, dan **Administrasi**.
3. **Jurnal Tahfidz Harian & Mode Spreadsheet:**
   - Guru Tahfidz dapat menginput setoran hafalan harian satu per satu atau secara massal melalui tampilan mirip Excel, lalu menyinkronkannya otomatis ke draf rapor bulanan.
4. **Unified Spreadsheet Matrix (`/input/spreadsheet`):**
   - Pengisian nilai rapor bulanan untuk banyak santri sekaligus dalam satu tabel interaktif.
5. **Kelengkapan, Publikasi, & Rapor PDF:**
   - Admin memantau persentase kelengkapan pengisian nilai tiap kelas (`/reports-completeness`), mempublikasikan rapor agar bisa dilihat wali murid, dan mengekspor rapor PDF satuan maupun *batch* (massal).
6. **Impor/Ekspor Excel & Audit Log:**
   - Impor/ekspor data santri dan pengguna via Excel, serta pencatatan aktivitas sistem (*Audit Log*).

---

## 3. Teknologi yang Digunakan (Penjelasan Sederhana)

| Teknologi | Penjelasan untuk Orang Awam |
| :--- | :--- |
| **Laravel 13 (PHP 8.3+ / 8.5)** | Kerangka kerja PHP modern untuk menangani logika server, keamanan role, dan database. |
| **Tailwind CSS v4 & Alpine.js** | Alat bantu desain tampilan modern dan interaktivitas ringan di browser (seperti modal dan spreadsheet input). |
| **Chart.js** | Library untuk menampilkan grafik perkembangan hafalan dan analitik lembaga. |
| **DomPDF (`barryvdh/laravel-dompdf`)** | Mesin pembuat file rapor PDF langsung dari tampilan HTML/Blade. |
| **Maatwebsite Excel** | Library untuk membaca dan membuat file `.xlsx` (impor/ekspor data santri & user). |
| **SQLite (Lokal) / Supabase Postgres & Storage (Produksi)** | Penyimpanan database dan file upload (logo, stempel, tanda tangan). |

---

## 4. Penjelasan Isi & Struktur Folder Repositori

```text
LPS/
├── api/index.php               # Pintu masuk serverless jika dijalankan di Vercel
├── app/
│   ├── Http/Controllers/       # 19 Controller pengatur alur halaman & aksi per modul
│   │   ├── TenantGatewayController.php # Gerbang masuk via token lembaga
│   │   ├── TahfidzJournalController.php # Jurnal setoran tahfidz & sinkronisasi ke rapor
│   │   ├── ReportInputController.php   # Input nilai modul & spreadsheet matrix
│   │   ├── MonthlyReportController.php # Siklus rapor, preview PDF, publish, & batch export
│   │   └── ...
│   ├── Models/                 # 11 Model data (Institution, User, Classroom, Student, TahfidzJournal, MonthlyReport, dll.)
│   └── Services/               # Logika bisnis (TenantContext, StudentProgressService, AnalyticsService)
├── database/
│   ├── migrations/             # 24 file struktur tabel database
│   └── seeders/                # SampleDataSeeder (membuat data lembaga & akun demo siap pakai)
├── resources/
│   ├── views/                  # Tampilan HTML (Blade) terorganisir per modul
│   └── js/app.js               # Inisialisasi Alpine.js & Chart.js
├── routes/web.php              # Daftar seluruh alamat URL aplikasi & pembatasan hak aksesnya
├── .env.example                # Contoh file konfigurasi lingkungan
├── composer.json               # Daftar library PHP & skrip `composer run dev`
├── package.json                # Daftar library frontend & skrip Vite
└── vercel.json                 # Konfigurasi deployment ke Vercel (region Singapura / sin1)
```

---

## 5. Persiapan Awal (Yang Harus Diinstal)

1. **PHP 8.3 atau lebih baru** (direkomendasikan PHP 8.5) beserta ekstensi umum (`sqlite3`, `pdo_sqlite`, `mbstring`, `xml`, `curl`, `zip`, `gd`).
2. **Composer** (manajer paket PHP) — Unduh di [getcomposer.org](https://getcomposer.org/).
3. **Node.js (v20 atau v22 LTS) & npm** — Unduh di [nodejs.org](https://nodejs.org/).
4. **Git** — Unduh di [git-scm.com](https://git-scm.com/).

---

## 6. Cara Menjalankan di Komputer Lokal (Step-by-Step)

Di komputer lokal, proyek ini sudah dikonfigurasi agar langsung bisa berjalan memakai **SQLite** (tanpa perlu repot menginstal MySQL/PostgreSQL).

1. **Masuk ke folder `LPS`:**
   ```bash
   cd LPS
   ```
2. **Install semua library PHP & JavaScript:**
   ```bash
   composer install
   npm install
   ```
3. **Salin file konfigurasi `.env` dan buat kunci enkripsi aplikasi:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. **Buat file database SQLite kosong, lalu isi tabel beserta data contoh:**
   ```bash
   touch database/database.sqlite
   php artisan migrate --seed
   ```
   *(Di Windows Command Prompt/PowerShell jika `touch` tidak ada, buat file kosong bernama `database.sqlite` di dalam folder `database/`).*
5. **Hubungkan folder penyimpanan publik (opsional untuk upload lokal):**
   ```bash
   php artisan storage:link
   ```
6. **Jalankan server Laravel dan Vite:**
   ```bash
   composer run dev
   ```
   *(Atau jalankan di 2 terminal terpisah: `php artisan serve` dan `npm run dev`)*.
7. **Buka di browser:** [http://localhost:8000](http://localhost:8000).

---

## 7. Akun Demo Siap Pakai (Hasil Seeder)

Setelah menjalankan `php artisan migrate --seed`, Anda dapat langsung masuk menggunakan:
- **Token Lembaga:** `MYRA-DEMO` (atau `ALHIKMAH-DEMO`)
- **Password semua akun demo:** `password`
- **Username yang tersedia:** `superadmin`, `admin`, `guru`, `walikelas`, `kesantrian`, `tu`, `walimurid` (cek `database/seeders/SampleDataSeeder.php` untuk daftar lengkap).

---

## 8. Testing, Format Kode, & Arsitektur Produksi (Vercel + Supabase)

- **Menjalankan Pengujian Otomatis:**
  ```bash
  php artisan test --compact
  ```
- **Merapikan Format Kode PHP (Laravel Pint):**
  ```bash
  vendor/bin/pint
  ```
- **Arsitektur Produksi (Cloud):**
  - **Aplikasi:** Di-host di **Vercel** (`vercel-php@0.9.0`, region `sin1` Singapura, batas waktu 60 detik).
  - **Database:** **Supabase PostgreSQL** (port `6543` transaction pooler untuk runtime aplikasi, port `5432` session pooler untuk migrasi/backup).
  - **Upload File (Logo, Stempel, Tanda Tangan):** **Supabase Storage** (S3-compatible, bucket publik `taqreer`).
  - **Catatan Penting PDF di Vercel:** Runtime `vercel-php` tidak memiliki ekstensi GD, sehingga DomPDF hanya mendukung gambar **JPEG**. Aplikasi ini otomatis mengonversi gambar PNG/WebP menjadi JPEG di browser sebelum diunggah pada form Profil Lembaga.
  - **Otomatisasi GitHub Actions:** Tersedia workflow `deploy.yml`, `backup.yml` (enkripsi AES-256/GPG), `maintenance.yml`, `uptime.yml`, dan `demo.yml` (aktif jika variabel `DEPLOY_ENABLED=true`).

---

## 9. Troubleshooting (Masalah Umum Pemula)

- **Error `Vite manifest not found` saat membuka halaman web:**
  - Pastikan `npm run dev` sedang berjalan bersamaan dengan `php artisan serve`, atau jalankan `npm run build` terlebih dahulu.
- **Error `could not find driver` (SQLite):**
  - Aktifkan ekstensi `pdo_sqlite` dan `sqlite3` di file `php.ini` Anda.
- **Error saat login tidak menemukan lembaga:**
  - Pastikan Anda sudah menjalankan `php artisan migrate --seed` dan memasukkan token lembaga `MYRA-DEMO` di halaman Gateway.
