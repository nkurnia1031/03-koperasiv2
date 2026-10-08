# Handoff 20E - UI Management Komponen Gaji

## Status

`DONE` untuk halaman management komponen gaji dan assignment karyawan.

`agy: not used - temporary direct-execution policy`. Scope dikerjakan langsung
karena kecil, membutuhkan browser interaction, dan membutuhkan review visual cepat.

## Hasil

- Admin dapat mencari karyawan aktif lalu memilih satu karyawan.
- Ringkasan pendapatan tetap, BPJS/Jamsostek, komponen lain, dan histori ditampilkan.
- Admin dapat menambah satu atau beberapa assignment dalam satu form.
- Level dan nominal per karyawan memiliki input yang berbeda.
- Preset nominal yang sering digunakan ditampilkan bila tersedia.
- Preview menampilkan nilai saat ini, nilai setelah perubahan, dan tanggal efektif.
- Submit memiliki validasi dekat field, loading state, dan perlindungan double-submit.
- Pesan sukses tetap terlihat setelah ringkasan selesai dimuat ulang.
- Katalog menyediakan tambah level, tambah komponen, arsip, dan pulihkan.
- Modal master memiliki validasi browser dan tetap tidak menampilkan password atau data sensitif.
- Layout mobile satu kolom; tabel memakai horizontal scroll terkontrol.
- Komponen standar lama yang masih berkategori `other` dibetulkan melalui migration
  backfill `20260905030000_hr_salary_component_metadata_backfill.php`.

## File yang disentuh

- `assets/mine/kjppt-payroll-components.css`
- `assets/mine/kjppt-payroll-components.js`
- `views/Pages/HRD/Payroll/Components/Index.blade.php`
- `views/Pages/HRD/Payroll/Index.blade.php`
- `development/tests/browser/payroll-components.spec.js`
- `development/Rencana/20E-UI-COPY.md`
- `app/HRD/Http/RequestNormalizer.php`
- `db/migrations/20260905030000_hr_salary_component_metadata_backfill.php`

## Koreksi runtime/data

Dispatcher lama mengubah nested form input menjadi `stdClass`. Request normalizer
kini mengubah object bersarang menjadi array secara rekursif, sehingga daftar
`assignments[0][...]` dapat disimpan melalui endpoint yang sudah ada.

Migration backfill hanya menyelaraskan metadata kategori dan mode assignment untuk
kode standar. Migration tidak mengubah nominal, histori, atau payroll snapshot.
`down()` sengaja tidak mengembalikan metadata lama karena nilai sebelum koreksi
tidak dapat diketahui dengan aman dan rollback dapat membuat assignment valid menjadi
tidak valid.

## Verifikasi

- `php -l app/HRD/Http/RequestNormalizer.php`: lulus.
- `php -l db/migrations/20260905030000_hr_salary_component_metadata_backfill.php`: lulus.
- `node --check assets/mine/kjppt-payroll-components.js`: lulus.
- `vendor/bin/phpunit development/tests/HRD/Payroll`: `22 tests, 103 assertions`, lulus.
- `npm --prefix development exec -- playwright test development/tests/browser/payroll-components.spec.js --project=desktop-chrome --project=mobile-chrome`:
  `4 passed`.
- `agent-browser` session `kjppt-20e-payroll-components`:
  route HTML, employee search, pemilihan karyawan, GET API 200, validasi, modal
  tambah komponen/level, submit assignment, pesan sukses, histori setelah refresh,
  dan viewport 1024/390 tanpa horizontal overflow telah diperiksa.
- Artefak visual scope: `development/test-results/artifacts/20e-browser/` (lokal, tidak untuk
  di-commit).
- Graphify query 20E sudah dijalankan sebelum inspeksi; `graphify update .` wajib
  dijalankan setelah handoff ini dibuat.

## Risiko / tindak lanjut

- Formula payroll dan permission tidak diubah pada tahap ini.
- Assignment yang sudah efektif hari ini tidak dapat dibatalkan dari menu ini;
  gunakan perubahan baru atau mekanisme payroll yang sesuai.
- Preset hanya muncul setelah ada histori nominal berulang.
- Migration metadata backfill adalah koreksi data yang ditemukan saat uji UI dan
  perlu ikut release sebelum halaman ini digunakan pada database lama.
- Test suite HRD penuh masih memiliki blocker lama pada database testing yang
  kekurangan permission seed; database testing tidak disentuh sesuai keputusan user.

## Next task

Jalankan `development/Rencana/20F-REGRESI-UAT-DAN-HANDOFF-KOMPONEN-GAJI.md` untuk regresi
lintas payroll, authorization, audit, mobile, dan UAT. Jangan langsung mengubah
formula atau schema lain tanpa mencatat temuan baru.
