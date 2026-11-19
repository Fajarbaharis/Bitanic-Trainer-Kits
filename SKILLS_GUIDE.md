# Panduan Tagging Skills Bitanic untuk Developer & AI Agent

Dokumen ini berisi panduan resmi bagi seluruh developer Bitanic ketika menggunakan asisten AI coding (seperti **Google Antigravity**, **Cursor**, **Claude Code**, atau **GitHub Copilot**).

Dengan men-tag skill yang tepat (`@nama-skill`), asisten AI akan secara otomatis mematuhi arsitektur 3-tier Bitanic, standar fail-closed multi-tenancy, aturan IoT Modbus, keamanan tanpa bocor secret, dan alur kolaborasi branch/PR tanpa melanggar aturan proyek.

---

## 1. Daftar 6 Skills Resmi Bitanic

| Nama Skill (Tag) | Sasaran & Lingkup Tugas | Siapa yang Menggunakan |
|---|---|:---:|
| **`@bitanic-contributor-workflow`** | Alur branching `feature/<topik>`, sinkronisasi git terbaru, aturan Conventional Commits, dan prosedur pembukaan PR. | **Seluruh Developer** |
| **`@bitanic-backend-dev`** | Pembuatan Controller, Actions, Services, Models, Migrasi Database, Policies, dan pengujian PHPUnit. Memastikan isolasi sekolah (`school_id`) tanpa IDOR. | **Backend Developer** |
| **`@bitanic-frontend-blade`** | Pembuatan/perbaikan Blade views, komponen Tailwind CSS v4, interaktivitas Alpine.js, ApexCharts, dan pencegahan layout shift (`.font-tabular`). | **Frontend Developer** |
| **`@bitanic-iot-telemetry`** | Integrasi sensor tanah 7-in-1 Modbus RS485, ingest telemetri Trainer Kit, aturan provenance (`hardware`/`simulation`), dan safety gate aktuator relai. | **IoT / Hardware Dev** |
| **`@bitanic-security-hygiene`** | Penanganan file `.env`, rotasi kunci API perangkat, audit celah dependensi (`composer audit`, `npm audit`), dan pencegahan kebocoran secret. | **Seluruh Developer** |
| **`@bitanic-pr-review`** | Checklist analisis keamanan, audit IDOR, kepatuhan migrasi, dan prosedur squash-merge ke branch `main`. | **Pemilik Repo (@JexyDev)** |

---

## 2. Kapan Harus Men-tag Skill? (Matriks Skenario)

```
                            SITUASI PEKERJAAN ANDA
                                      │
        ┌─────────────────────────────┼─────────────────────────────┐
        ▼                             ▼                             ▼
 [Mulai Tugas Baru]           [Mengerjakan Kode]           [Sebelum Buat PR]
        │                             │                             │
 Tag:                         Pilih sesuai modul:           Tag:
 @bitanic-contributor-workflow │                             @bitanic-contributor-workflow
                               ├── Backend / DB / API       @bitanic-security-hygiene
                               │   Tag: @bitanic-backend-dev
                               │
                               ├── Tampilan UI / Blade
                               │   Tag: @bitanic-frontend-blade
                               │
                               ├── Sensor / Modbus / Relai
                               │   Tag: @bitanic-iot-telemetry
                               │
                               └── Auth / Kunci API / Token
                                   Tag: @bitanic-security-hygiene
```

---

## 3. Template Prompt Siap Copy-Paste untuk Developer

Berikan instruksi di bawah ini kepada developer tim Anda. Mereka cukup men-copy prompt yang sesuai ke chat AI mereka:

### Skenario A: Memulai Fitur Baru dari Nol
```markdown
@bitanic-contributor-workflow Saya mau mengerjakan fitur [sebutkan nama fitur, contoh: manajemen jadwal praktikum siswa].
Tolong pandu saya membuat branch kerja baru dari origin/main terbaru dan pastikan alur kerja saya sesuai standar Bitanic.
```

### Skenario B: Membuat Fitur Backend (CRUD, Action, Model, Database)
```markdown
@bitanic-backend-dev @bitanic-contributor-workflow
Saya perlu membuat endpoint dan logika untuk [contoh: penilaian rubrik modul LKS oleh guru].
Pastikan:
1. Controller tetap tipis dan mendelegasikan logika ke Action/Service.
2. Semua query di-scope ketat dengan school_id (fail-closed zero-IDOR).
3. Buatkan migration dengan composite index yang tepat dan tanpa DROP/TRUNCATE.
4. Buatkan Feature test PHPUnit pengujian sukses dan penolakan akses lintas sekolah.
```

### Skenario C: Mengerjakan Tampilan Halaman (Blade & Tailwind CSS)
```markdown
@bitanic-frontend-blade
Saya ingin membuat/merapikan halaman [contoh: monitoring telemetri sensor workstation].
Pastikan:
1. Menggunakan layout resources/views/layouts/app.blade.php.
2. Nilai angka sensor menggunakan kelas .font-tabular untuk mencegah layout shift.
3. Menampilkan status provenance secara jujur (hardware, simulation, atau fixture).
4. Responsif di breakpoint mobile (390px), tablet (768px), dan desktop (1440px).
```

### Skenario D: Mengerjakan Modul IoT / Sensor / Modbus / Relai
```markdown
@bitanic-iot-telemetry @bitanic-backend-dev
Saya sedang mengintegrasikan [contoh: pembacaan sensor NPK tanah atau kontrol relai pompa irigasi].
Ingat aturan keras Bitanic:
1. Hanya ingest terotentikasi X-Device-Key yang boleh berstatus 'hardware' dan memperbarui last_seen_at.
2. Jangan pernah memalsukan nilai sensor saat offline.
3. Tombol relai/aktuator harus tetap berstatus simulasi sampai ada ACK hardware terverifikasi.
```

### Skenario E: Verifikasi Kualitas Sebelum Commit & Buka PR
```markdown
@bitanic-contributor-workflow @bitanic-security-hygiene
Saya sudah selesai mengimplementasikan fitur ini.
Tolong jalankan pemeriksaan sebelum PR:
1. Pastikan linter Pint lulus.
2. Pastikan test suite PHPUnit lulus.
3. Pastikan tidak ada file .env, kunci rahasia, atau dump database yang ikut ter-stage.
4. Berikan format commit Conventional Commits yang tepat tanpa atribusi AI.
```

---

## 4. Khusus Pemilik Repo (@JexyDev): Menganalisis Pull Request

Ketika teman Anda sudah membuka Pull Request di GitHub, Anda sebagai pemilik repo dapat membuka AI assistant dan mengetik:

```markdown
@bitanic-pr-review
Ada Pull Request baru #[nomor_PR] dari [nama_teman].
Tolong analisis diff PR tersebut:
1. Periksa apakah ada kebocoran kunci/secret atau file terlarang (.env, dump, sql).
2. Periksa apakah semua query baru terisolasi dengan school_id (pencegahan IDOR).
3. Periksa status CI Gate dan Security.
4. Berikan rekomendasi apakah PR ini aman untuk di-squash-merge ke main.
```

---

## 5. Lokasi Berkas Asli Skills di Repositori

Seluruh definisi teknis dari skill di atas tersimpan permanen di folder `.agents/skills/`:
- [`.agents/skills/bitanic-contributor-workflow/SKILL.md`](.agents/skills/bitanic-contributor-workflow/SKILL.md)
- [`.agents/skills/bitanic-backend-dev/SKILL.md`](.agents/skills/bitanic-backend-dev/SKILL.md)
- [`.agents/skills/bitanic-frontend-blade/SKILL.md`](.agents/skills/bitanic-frontend-blade/SKILL.md)
- [`.agents/skills/bitanic-iot-telemetry/SKILL.md`](.agents/skills/bitanic-iot-telemetry/SKILL.md)
- [`.agents/skills/bitanic-security-hygiene/SKILL.md`](.agents/skills/bitanic-security-hygiene/SKILL.md)
- [`.agents/skills/bitanic-pr-review/SKILL.md`](.agents/skills/bitanic-pr-review/SKILL.md)
- [`.agents/rules/collaboration.md`](.agents/rules/collaboration.md)
