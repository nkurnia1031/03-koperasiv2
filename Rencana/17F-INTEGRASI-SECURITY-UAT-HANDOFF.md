# 17F — Integrasi, Security, UAT, dan Handoff

## Hasil akhir dan gate

Integrasikan 17A–17E, jalankan regresi koperasi/HRIS, dan nyatakan production GO hanya bila backup
restore drill disposable berhasil, migration pending/rollback teruji, Driver.js optional, status
demo akurat, dan checklist packaging lengkap. Jika salah satu gate gagal, status NO-GO beserta alasan.

## Depends, query, ownership

Depends on seluruh tahap 17. Jalankan `graphify query "migration backup driver tour demo readiness production UAT" --budget 5000`.
Owned paths: dokumen integrasi, test/security/UAT, runbook, dan metadata handoff. Dilarang mengubah
business logic tanpa defect terisolasi dan persetujuan.

## Security matrix

Uji Admin vs non-Admin, secret salah, CSRF salah, lock bersamaan, backup checksum rusak/hilang,
binary tidak tersedia, migration gagal setelah backup, restore hanya latest verified, path traversal,
dan output tidak membocorkan SQL/path/password. Uji asset Driver hilang dan selector hilang tanpa
merusak page.

## Browser/UAT

Gunakan session terpisah `kjppt-preprod-17a-migration`, `17b-tour-foundation`, `17c-hris-tours`,
`17d-dashboard-readiness`; visual wajib `agent-browser`. Viewport: 1440×900, 1024×768, 390×844,
360×800. HTML tetap HTML, API tetap JSON, focus/contrast/reduced-motion diuji.

## Scope 17G

Sebelum production GO, scope `kjppt-preprod-17g-release` wajib membuktikan ZIP valid dapat
diterapkan, manifest/checksum salah ditolak, path traversal ditolak, dan file yang sempat berubah
dikembalikan ketika penerapan gagal. Updater stabil pada `deployment/` harus tetap dapat diakses
setelah file aplikasi ditimpa; upload ZIP tidak menjalankan migration database otomatis.

## Handoff

Catat Graphify query/update, file, test command/result, checksum backup (bukan dump), defect yang
tersisa, rollback plan, operator, dan rekomendasi. Setelah handoff: disable migration web, simpan
bukti di luar repository, dan lanjut ke UAT/rollout 99 hanya bila NO-GO sudah terangkat.

## Catatan validasi sesi 13 Agustus 2026

Apache dan MySQL development sudah aktif. Smoke test dengan session terpisah berhasil:

- `17a-migration`: halaman Migration Web HTML, status 31 migration/pending 0, backup verified,
  checksum cocok, dan endpoint download HTTP 200.
- `17b-tour-foundation`: Driver.js lokal, tour pertama, tombol Bantuan, dan viewport 390x844.
- `17c-hris-tours`: halaman Karyawan, Absensi, Cuti, Lembur, Dinas, Payroll, dan Reporting tetap
  HTML; tour Absensi tampil; tidak ada error browser.
- `17d-dashboard-readiness`: alert dashboard dan modal status demo tampil serta dapat discroll.

Restore disposable dan rollback batch melalui web **lulus** pada database temporary. Restore aktif
tetap tidak dijalankan karena menimpa database development; production masih memerlukan gate UAT
operasional lainnya sebelum GO.

Catatan awal sebelum service dinyalakan sudah teratasi. Restore disposable dan rollback batch nyata
tetap pending sesuai catatan di atas; jangan menganggap smoke test ini sebagai production GO.
