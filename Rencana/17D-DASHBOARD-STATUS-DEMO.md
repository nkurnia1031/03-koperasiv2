# 17D — Dashboard dan Status Demo

Status: **katalog, komponen dashboard, dan smoke test modal status lulus pada 13 Agustus 2026**.

## Hasil akhir

`DemoReadinessCatalog` menjadi sumber tunggal status `ready`, `partial`, `not_ready`. Dashboard
HRIS dan dashboard koperasi Admin/management menampilkan alert yang terlihat, jumlah gap, modal
scrollable per modul, link tindakan, dan disclaimer data demo. Anggota biasa/karyawan ESS tidak
melihat detail internal tanpa permission.

## Depends, query, ownership

Depends on rencana `07–13`, `99`, `PDF-CROSSCHECK-2026-08-11`, dan `17B`. Jalankan:
`graphify query "dashboard Master WorkspaceController HRD readiness" --budget 3500`.
Owned paths: `app/DemoReadinessCatalog.php`, dashboard controllers/views, component status, dan
test readiness. Dilarang mengubah migration, Driver.js manager, dan workflow bisnis.

## Kontrak data

Item memiliki `module`, `status`, `ready`, `gap`, `risk/recommendation`, `route`, `updated_at`.
Katalog tidak mengakses data transaksi sensitif. View tidak membuat daftar gap sendiri. Status
contoh yang wajib direkonsiliasi: QR signed/expiry, koreksi absensi, monitor Admin, retention foto,
final payroll, slip PDF, pinjaman/kasbon, transfer bank, PPh21 Desember, laporan PDF, UAT perangkat,
parallel payroll, dan sign-off production.

## Verifikasi

Test audience Admin/management vs anggota/karyawan, modal keyboard/mobile, dead link, encoding,
dan browser scope `kjppt-preprod-17d-dashboard-readiness`. Katalog wajib mencantumkan tanggal
pembaruan dan tidak menyatakan production-ready sebelum gate 17F.
