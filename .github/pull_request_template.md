## Ringkasan
<!-- Satu perubahan logis per PR. Apa dan mengapa. -->

## Jenis perubahan
- [ ] feat
- [ ] fix
- [ ] refactor / style / chore
- [ ] docs

## Checklist
- [ ] `./vendor/bin/pint --test` lulus
- [ ] `php artisan test` lulus (SQLite); tenancy/race diuji dengan `pgsql_testing` bila relevan
- [ ] Query baru dibatasi `school_id` (fail-closed tenancy, tanpa IDOR)
- [ ] Tidak ada secret, `.env`, atau data nyata di diff
- [ ] Migrasi bersifat additive (tanpa `DROP`/`TRUNCATE` pada tabel telemetri)
- [ ] Tidak ada klaim aktuasi hardware tanpa ACK perangkat (relay/reboot/kalibrasi = simulation-only)
- [ ] Perubahan UI: screenshot 390 / 768 / 1440 / 1920 terlampir

## Screenshot / bukti
