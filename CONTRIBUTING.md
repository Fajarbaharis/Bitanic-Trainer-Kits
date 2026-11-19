# Panduan Kontribusi Bitanic

Terima kasih sudah ikut mengembangkan Bitanic. Dokumen ini berlaku untuk seluruh kontributor.

## 1. Setup lokal (sekali saja)

```bash
git clone https://github.com/JexyDev/Bitanic.git && cd Bitanic
./scripts/setup-dev.sh          # aktifkan git hooks, buat .env dari .env.example
composer install && npm ci
php artisan key:generate
# Siapkan PostgreSQL lokal (bitanic_db), isi DB_PASSWORD di .env
php artisan migrate --seed
composer dev                    # server + queue + log + vite
```

> Jangan pernah menjalankan test terhadap `bitanic_db` (development). Test hanya memakai `bitanic_test`.

## 2. Alur kerja harian (wajib)

Pemilik repo (`@JexyDev`) adalah **satu-satunya yang merge ke `main`**. Kontributor tidak pernah push ke `main` atau `staging`.

```text
pull terbaru  ->  branch sendiri  ->  commit kecil  ->  cek lokal  ->  push branch  ->  PR  ->  review pemilik  ->  squash merge
```

| Langkah | Perintah |
|---|---|
| 1. Ambil kode terbaru + buat branch sendiri | `./scripts/dev-sync.sh feature/<topik>` |
| 2. Kerjakan, commit kecil | `git add <file...>` lalu `git commit -m "feat(scope): pesan"` |
| 3. Sinkron lagi dengan `main` saat bekerja lama | `./scripts/dev-sync.sh` |
| 4. Jalankan gate yang sama dengan CI | `./scripts/pre-pr-check.sh` (tambah `--with-postgres` bila menyentuh tenancy/jadwal/migrasi) |
| 5. Push branch Anda | `git push -u origin feature/<topik>` |
| 6. Buka PR ke `main` | `gh pr create --fill`, lengkapi template PR |
| 7. Perbaiki sesuai review | commit baru di branch yang sama (tanpa force-push) |
| 8. Setelah dimerge pemilik | `git switch main && ./scripts/dev-sync.sh`, lalu task berikutnya |

Penamaan branch: `feature|fix|chore|docs|refactor|test|hotfix/<topik-huruf-kecil>`.
Commit: Conventional Commits `feat|fix|refactor|style|test|docs|chore|ci|perf|build(scope): pesan`, satu perubahan logis per commit, stage file secara eksplisit (hindari `git add .`), tanpa atribusi AI.

### Yang menegakkan aturan ini
- **Git hooks lokal** (`.githooks/`, diaktifkan oleh `setup-dev.sh`): `pre-commit` (blokir `.env`/kunci/dump, gitleaks bila terpasang, Pint), `commit-msg` (Conventional Commits, tanpa atribusi AI), `pre-push` (blokir push ke `main`/`staging` dan force-push). Jangan memakai `--no-verify`.
- **CI** (`ci.yml`): Pint, build Vite, PHPUnit SQLite + PostgreSQL 17, check gabungan **CI Gate**.
- **PR Policy** (`pr-policy.yml`): judul PR Conventional Commits, nama branch valid, tanpa atribusi AI, file terlarang diblokir, area sensitif ditandai, dan push langsung ke `main` oleh non-pemilik ditandai gagal.
- **Security** (`security.yml`): gitleaks, `composer audit`, `npm audit`, dependency review.

### Pakai Antigravity / agent AI
Repo memuat 6 skills resmi di `.agents/skills/` (`@bitanic-contributor-workflow`, `@bitanic-backend-dev`, `@bitanic-frontend-blade`, `@bitanic-iot-telemetry`, `@bitanic-security-hygiene`, `@bitanic-pr-review`). Panduan lengkap cara tag dan template prompt tersedia di [SKILLS_GUIDE.md](SKILLS_GUIDE.md).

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
