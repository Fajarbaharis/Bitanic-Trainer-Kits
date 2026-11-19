# Panduan Kontribusi Bitanic

Terima kasih sudah ikut mengembangkan Bitanic. Dokumen ini berlaku untuk seluruh kontributor.

## 1. Setup lokal

```bash
git clone https://github.com/JexyDev/Bitanic.git && cd Bitanic
composer install
npm ci
cp .env.example .env && php artisan key:generate
# Siapkan PostgreSQL lokal (bitanic_db), isi DB_PASSWORD di .env
php artisan migrate --seed
composer dev            # server + queue + log + vite
```

Perintah kualitas (harus lulus sebelum PR):

```bash
./vendor/bin/pint --test                 # gaya kode
php artisan test                         # SQLite in-memory
php artisan test --env=pgsql_testing     # PostgreSQL (khusus tenancy/race), DB bitanic_test
npm run build                            # build frontend
```

> Jangan pernah menjalankan test terhadap `bitanic_db` (development). Test hanya memakai `bitanic_test`.

## 2. Alur kerja Git

- `main` = branch stabil, **terproteksi**: tidak boleh push langsung, wajib PR + CI hijau + 1 review.
- `staging` = integrasi/pra-rilis; push ke sini men-trigger deploy staging setelah CI lulus.
- Kerjakan di branch dari `main`: `feature/<topik>`, `fix/<topik>`, `chore/<topik>`.
- **Satu perubahan logis per commit**; stage file secara eksplisit (`git add <file...>`), hindari `git add .`.
- Format commit (Conventional Commits): `feat|fix|refactor|style|test|docs|chore(scope): pesan`.
- Tanpa force-push dan tanpa menulis ulang histori pada `main`/`staging`.
- PR kecil dan fokus; isi template PR; minta review kontributor lain.

## 3. Aturan wajib arsitektur

- Controller tipis, logika di `Actions/` dan `Services/`.
- Model: `$fillable`, `$casts`, dan relasi eksplisit.
- View: `resources/views/pages/<domain>/<action>.blade.php`.
- **Tenancy fail-closed**: setiap query dibatasi `school_id`; akses lintas sekolah ditolak dan diuji.
- **Provenance telemetri**: `hardware | simulation | fixture`; hanya ingest perangkat terautentikasi yang mengubah `last_seen_at`. Jangan memalsukan pembacaan sensor.
- **Aktuasi hardware**: simulation-only sampai ada ACK perangkat; UI tidak boleh menampilkan "berhasil" tanpa ACK.
- Migrasi bersifat additive; tanpa `DROP`/`TRUNCATE` pada tabel telemetri.
- Fitur baru wajib disertai test (Feature/Unit).

## 4. Keamanan

- **Jangan** commit `.env`, kunci API, password, atau dump database. CI memblokir secret via gitleaks.
- Aktifkan 2FA di akun GitHub Anda.
- Kerentanan: lapor privat, lihat [SECURITY.md](SECURITY.md).

## 5. Pengembangan UI

Satu halaman per iterasi: implement → test → screenshot (390/768/1440/1920) → review PO → approval → halaman berikutnya. Halaman login sudah disetujui dan tidak boleh didesain ulang.

## 6. Review

Reviewer memeriksa: tenancy/IDOR, otorisasi peran, validasi input, migrasi, test, dan keterbacaan. PR yang mengubah `.github/`, `config/`, migrasi, middleware, atau policy memerlukan persetujuan code owner (lihat [CODEOWNERS](.github/CODEOWNERS)).
