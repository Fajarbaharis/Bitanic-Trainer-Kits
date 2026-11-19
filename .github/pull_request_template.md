## Ringkasan
<!-- Satu perubahan logis per PR. Jelaskan apa dan mengapa perubahan ini dibuat. -->

## Jenis Perubahan & Target Branch
- [ ] **Feature / Fix / Chore** (Target: `development`)
- [ ] **Promotion to Staging** (Target: `staging` — untuk peninjauan Tim QC dan Atasan)
- [ ] **Promotion to Production** (Target: `main` — rilis produksi final)

## Pre-Flight & AI Quality Checklist
- [ ] Telah membaca dan menganalisis dokumentasi `.md` terkait di `docs/` & `.agent/` sebelum menulis kode.
- [ ] `./vendor/bin/pint --test` lulus (gaya kode PSR-12).
- [ ] `php artisan test` lulus (SQLite); pengujian tenancy/race diuji dengan `--env=pgsql_testing`.
- [ ] Query baru dibatasi `school_id` secara fail-closed (Zero-IDOR teruji).
- [ ] Tidak ada file terlarang, secret, `.env`, atau data dump di diff.
- [ ] Migrasi database bersifat additive (tanpa `DROP`/`TRUNCATE` pada tabel telemetri).
- [ ] Aktuasi hardware (relai/reboot/kalibrasi) jujur berstatus simulation-only tanpa klaim ACK palsu.
- [ ] Angka telemetri dan sensor menggunakan `.font-tabular` untuk mencegah layout shift.
- [ ] Perubahan UI menyertakan bukti screenshot (390 / 768 / 1440 / 1920 px).

## Screenshot / Bukti Verifikasi
