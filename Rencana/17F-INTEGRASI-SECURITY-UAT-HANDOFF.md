# 17F - Integrasi, Security, UAT, dan Handoff

Status: **gate akhir; dijalankan setelah 17A, 18A-18F, 17E, dan 17G**.

## Hasil akhir dan acceptance criteria

Integrasikan hardening production, halaman panduan, screenshot teranotasi, status demo, dan
packaging. Production hanya boleh dinyatakan GO jika backup/restore drill, migration, updater,
regresi visual, dan alur bisnis lulus.

- Driver.js tidak dimuat dan tidak menjadi dependency production UX.
- Panduan dapat dibuka sesuai role dan screenshot aman.
- Status demo memakai bahasa yang dapat dipahami non-teknis.
- Backup penuh, checksum, restore, migration, dan rollback teruji.
- HTML tetap HTML, API tetap JSON, dan fungsi koperasi/HRIS tidak berubah.

## Depends, Graphify, dan ownership

`depends_on: [17A, 18A, 18B, 18C, 18D, 18E, 18F, 17E, 17G]`.

Jalankan:

```text
graphify query "migration backup guide screenshot SVG status demo release UAT" --budget 4500
```

Owned paths: dokumen integrasi, test/security/UAT, runbook, dan metadata handoff. Perbaikan kode
dikerjakan oleh owner tahap asal; jangan melakukan refactor besar pada tahap integrasi.

## Security matrix

Uji Admin versus non-Admin, secret salah, CSRF salah, lock bersamaan, checksum backup rusak/hilang,
binary backup tidak tersedia, migration gagal setelah backup, restore latest verified, path
traversal pada ZIP, asset SVG berisi script, dan output yang membocorkan SQL/path/password.

## Browser dan visual

Gunakan session terpisah:

```text
kjppt-preprod-17a-migration
kjppt-guide-18b-screenshot
kjppt-guide-18c-pages
kjppt-guide-18d-status-demo
kjppt-guide-18e-driver-removal
kjppt-guide-18f-regression
```

Gunakan viewport 1440x900, 1024x768, 390x844, dan 360x800. Evidence screenshot publik hanya
boleh berasal dari asset 18B yang sudah disanitasi; jangan memasukkan credential atau browser
state ke repository.

## Handoff

Catat Graphify query/update, file, test command/result, checksum backup (bukan dump), defect,
rollback plan, operator, dan rekomendasi. Setelah gate lulus, disable migration web, simpan bukti
di luar repository, lalu lanjutkan UAT/rollout 99.
