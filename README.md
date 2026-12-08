# Bitanic — Smart Precision Agriculture LMS & IoT Workstation
### Platform Edukasi Pertanian Presisi & Stasiun Praktikum IoT Vokasi SMK Pertanian / ATPH 4.0

[![Laravel 12](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP 8.3+ / CI 8.4](https://img.shields.io/badge/PHP-8.3%2B%20%7C%20CI%208.4-777BB4?style=flat&logo=php&logoColor=white)](https://php.net)
[![PostgreSQL 17](https://img.shields.io/badge/PostgreSQL-17.x-336791?style=flat&logo=postgresql&logoColor=white)](https://postgresql.org)
[![Tailwind CSS v4](https://img.shields.io/badge/Tailwind_CSS-v4.x-38B2AC?style=flat&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![CI](https://github.com/Fajarbaharis/Bitanic-Trainer-Kits/actions/workflows/ci.yml/badge.svg)](https://github.com/Fajarbaharis/Bitanic-Trainer-Kits/actions/workflows/ci.yml)
[![Security](https://github.com/Fajarbaharis/Bitanic-Trainer-Kits/actions/workflows/security.yml/badge.svg)](https://github.com/Fajarbaharis/Bitanic-Trainer-Kits/actions/workflows/security.yml)
[![Code Style: Pint](https://img.shields.io/badge/code%20style-Pint-success?style=flat&logo=php&logoColor=white)](CONTRIBUTING.md)

---

## 1. Tentang Bitanic

**Bitanic** adalah platform terpadu yang menjembatani kurikulum vokasi pertanian modern (**Agribisnis Tanaman Pangan dan Hortikultura / ATPH 4.0**) dengan otomasi **Internet of Things (IoT) tingkat industri**.

Sistem ini berfungsi ganda sebagai:
1. **Learning Management System (LMS) Praktikum**: Mengelola 12 Modul Praktikum Kurikulum Merdeka, penjadwalan stasiun laboratorium anti-bentrok, pengumpulan Lembar Kerja Siswa (LKS) digital dengan bukti snapshot sensor otentik, serta penilaian rubrik 4-skala dan rapor portofolio siswa.
2. **Workstation IoT Industri**: Terhubung langsung dengan armada meja praktikum (**Trainer Kit `BITANIC-TK-01` s/d `BITANIC-TK-06`**) yang membaca sensor tanah 7-in-1 Modbus RS485 (pH, EC, Lengas, Suhu, N, P, K) dan mengendalikan 4 relai aktuator (irigasi, sirkulasi mist, dosing nutrisi A & B) secara presisi.

---

## 2. Indeks Dokumentasi Proyek (Project Documentation Index)

Untuk memahami arsitektur, skema basis data, hak akses, dan alur operasional sistem secara mendalam, silakan baca berkas dokumentasi resmi berikut:

| No | Berkas Dokumentasi | Fokus & Isi Pembahasan |
|:---:|---|---|
| **01** | [**01_ARSITEKTUR_SISTEM.md**](docs/01_ARSITEKTUR_SISTEM.md) | Arsitektur 3-Tier Modular (Controller-Action-Service), batas platform vs tenant, aliran data telemetri, dan prinsip *fail-closed multi-tenancy*. |
| **02** | [**02_SKEMA_DATABASE_DAN_ERD.md**](docs/02_SKEMA_DATABASE_DAN_ERD.md) | Diagram Relasi Entitas (ERD), kamus data seluruh tabel (PostgreSQL), tipe atribut, dan strategi *composite indexing* kecepatan tinggi. |
| **03** | [**03_MATRIKS_ROLE_DAN_HAK_AKSES_RBAC.md**](docs/03_MATRIKS_ROLE_DAN_HAK_AKSES_RBAC.md) | Matriks hak akses peran aktif (`superuser`/`admin`, `super_admin_sekolah`/`admin_sekolah`, `guru`, `siswa`, serta akses publik terbatas kiosk/QR), kebijakan ganti kata sandi awal, dan pencegahan IDOR. |
| **04** | [**04_ALUR_BISNIS_DAN_WORKFLOW_EDUKASI.md**](docs/04_ALUR_BISNIS_DAN_WORKFLOW_EDUKASI.md) | Siklus onboarding sekolah, manajemen kelas & kelompok, jadwal praktikum, pengumpulan LKS, hingga penilaian rubrik 4-skala. |
| **05** | [**05_SPESIFIKASI_IOT_DAN_PROTOKOL_HARDWARE.md**](docs/05_SPESIFIKASI_IOT_DAN_PROTOKOL_HARDWARE.md) | Spesifikasi Trainer Kit, peta register Modbus RS485 RTU sensor 7-in-1, aktuator relai, kalibrasi software linear, dan REST Ingestion API. |
| **06** | [**06_PANDUAN_DEVELOPER_DAN_DEPLOYMENT.md**](docs/06_PANDUAN_DEVELOPER_DAN_DEPLOYMENT.md) | Panduan instalasi lokal, perintah artisan, menjalankan test suite PHPUnit, linter Pint, dan konfigurasi server produksi (Nginx/Supervisor/Cron). |

---

## 3. Fitur-Fitur Utama

- **12 Modul Praktikum Kurikulum Merdeka ATPH 4.0**:
  Materi lengkap dari pengenalan Trainer Kit, kalibrasi pH/EC, hara makro NPK, irigasi tetes otomatis, hidroponik fertigasi substrat, aeroponik mini, hingga modul tingkat lanjut seperti analitik korelasi sensor dan debugging raw frame Modbus RTU.
- **Armada Meja Trainer Kit 7-in-1 Sensor**:
  Integrasi Modbus RS485 RTU membaca parameter vital tanah secara berkala dan menampilkan visualisasi instan anti-layout-shift (*tabular numbers*).
- **Kejujuran Data & Telemetry Provenance**:
  Pembedaan tegas asal data antara `hardware` (perangkat riil terotentikasi), `simulation` (injeksi diagnostik), dan `fixture` (data seeder). Perangkat offline secara jujur menampilkan tanda strip (`—`) tanpa memalsukan detak jantung (*heartbeat*).
- **Alur Penjadwalan Bebas Tabrakan (*Collision-Free Scheduling*)**:
  Pencegahan bentrok meja lab, jadwal guru, dan kelas menggunakan *pessimistic row locking* di tingkat basis data.
- **LKS Digital & Penilaian Rubrik 4-Skala**:
  Siswa mengumpulkan lembar kerja digital disertai bukti telemetri sensor saat eksperimen berlangsung. Guru menilai menggunakan rubrik kompetensi terbobot (skala 1 s/d 4) dengan catatan umpan balik dan opsi permintaan revisi.
- **Isolasi Multi-Tenant & Perlindungan Zero-IDOR**:
  Setiap query dan aksi dibatasi ketat oleh identitas sekolah (`school_id`). Guru atau admin satu sekolah tidak dapat mengakses atau memanipulasi data sekolah lain.
- **Pembersihan Metadata Sensitif Jaringan**:
  Tampilan publik kiosk/QR dan siswa secara otomatis menghapus alamat IP internal (`192.168.x.x`), MAC address mikrokontroler, dan kunci API demi keamanan jaringan fisik lab sekolah.

---

## 4. Panduan Singkat Memulai (Quick Start)

### 4.1 Instalasi Lokal
```bash
# 1. Klon & masuk ke direktori
git clone https://github.com/Fajarbaharis/Bitanic-Trainer-Kits.git
cd Bitanic-Trainer-Kits

# 2. Pasang dependensi (gunakan --no-dev -o di server runtime PHP 8.3; CI/dev penuh memakai PHP 8.4)
composer install
npm ci

# 3. Konfigurasi file environment
cp .env.example .env
php artisan key:generate

# 4. Atur DB_PASSWORD di .env (PostgreSQL), lalu migrasi & seed
php artisan migrate --seed

# 5. Jalankan server lokal
php artisan serve
npm run dev
```

### 4.2 Menjalankan Pengujian Kualitas (Testing Suite)
```bash
# Menjalankan seluruh pengujian (SQLite in-memory)
php artisan test

# Pengujian tenancy/race pada PostgreSQL terisolasi (bitanic_test)
php artisan test --env=pgsql_testing

# Menjalankan pengujian kepatuhan format PSR-12
./vendor/bin/pint --test

# Mengompilasi bundel produksi frontend
npm run build
```

---

## 5. CI/CD & Keamanan

| Workflow | Pemicu | Isi |
|---|---|---|
| [`ci.yml`](.github/workflows/ci.yml) | push & PR | Pint, `composer validate`, build Vite, PHPUnit (SQLite) dan PHPUnit (PostgreSQL 17); check gabungan **CI Gate** |
| [`security.yml`](.github/workflows/security.yml) | push, PR, mingguan | gitleaks (secret scan), `composer audit`, `npm audit`, Dependency Review, CodeQL |
| [`pr-policy.yml`](.github/workflows/pr-policy.yml) | PR & push ke `main`/`staging` | Judul PR + nama branch + tanpa atribusi AI, blokir file terlarang, tandai area sensitif |
| [`deploy-staging.yml`](.github/workflows/deploy-staging.yml) | CI sukses di `staging` / manual | Deploy via SSH key (host key di-pin), commit yang sama dengan yang lulus CI |

Dependabot memperbarui Composer, npm, dan GitHub Actions tiap minggu. Kebijakan pelaporan kerentanan: [SECURITY.md](SECURITY.md).

## 6. Berkontribusi

Daftar skill AI yang wajib di-tag saat ngoding: [SKILLS_GUIDE.md](SKILLS_GUIDE.md).

Alur kolaborasi: `./scripts/setup-dev.sh` (sekali) → `./scripts/dev-sync.sh feature/<topik>` → commit → `./scripts/pre-pr-check.sh` → push branch → PR → review dan squash-merge oleh pemilik. Detail di [CONTRIBUTING.md](CONTRIBUTING.md). Ringkasnya: `main` terproteksi (PR + review + CI hijau), satu perubahan logis per commit, Conventional Commits, dan tidak ada secret di repo. Pengaturan repo untuk pemilik: [docs/runbooks/GITHUB_REPOSITORY_SETUP.md](docs/runbooks/GITHUB_REPOSITORY_SETUP.md).

---

## 7. Lisensi

Platform Bitanic dikembangkan untuk ekosistem pendidikan vokasi dan dilindungi di bawah lisensi resmi institusi Bitanic.
