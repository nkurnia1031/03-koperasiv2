# Provisioning payroll 28B untuk UAT #11

Panduan ini menyiapkan satu schema lokal baru yang berisi struktur aplikasi dan fixture sintetis.
Provisioning tidak menjalankan browser, Playwright, atau perhitungan payroll. Jangan memakai schema
development bersama atau schema yang berisi data nyata.

## Perlindungan

- Jalankan dari root repository pada MySQL localhost port 3306 dan environment development.
- Jalankan dry-run dahulu. Mode tulis hanya menerima nama target baru dengan prefix
  `kjppt_28b_uat_`, memerlukan `PAYROLL_UAT_PROVISION_CONFIRM` yang sama persis dengan target,
  menolak schema target yang sudah ada, dan tidak pernah menjalankan `DROP DATABASE`.
- Sumber dibaca untuk metadata tabel/kolom, struktur, foreign key, charset/collation, dan riwayat
  Phinx. Baris aplikasi, akun, sesi, payroll, audit, dan data pengguna sumber tidak disalin.
- Kredensial Admin dan akun synthetic `UAT-BENDAHARA` harus sudah tersedia melalui environment
  lokal yang tidak dilacak. Gunakan `PAYROLL_UAT_ADMIN_LOGIN`, `PAYROLL_UAT_ADMIN_PASSWORD`, dan
  `PAYROLL_UAT_BENDAHARA_PASSWORD`. Jangan menaruh rahasia di command history, file repo, log,
  screenshot, atau issue. Login Bendahara default adalah `UAT-BENDAHARA`.
- Kegagalan setelah schema dibuat tidak menghapus target. Catat nama target secara lokal dan pakai
  nama baru untuk percobaan berikutnya; jangan membersihkan schema secara otomatis.

## Langkah

1. Pilih suffix acak yang belum pernah dipakai, lalu jalankan preflight:

   ```powershell
   $targetSchema = 'kjppt_28b_uat_run_YYYYMMDD_a1b2'
   php development/scripts/uat/ProvisionPayroll28BSchema.php --target=$targetSchema
   ```

   Dry-run harus mengonfirmasi endpoint lokal, pemisahan source/target, baseline schema, dan jumlah
   migration yang tertinggal. Hentikan jika pemeriksaan menolak baseline atau nama target.

2. Setelah environment kredensial lokal siap, izinkan target yang sama secara eksplisit dan jalankan:

   ```powershell
   $env:PAYROLL_UAT_PROVISION_CONFIRM = $targetSchema
   php development/scripts/uat/ProvisionPayroll28BSchema.php --target=$targetSchema --write
   Remove-Item Env:PAYROLL_UAT_PROVISION_CONFIRM
   ```

   Provisioner membuat struktur dari metadata lokal, menyalin hanya riwayat migration, menerapkan
   migration setelah baseline yang diverifikasi, lalu memasukkan fixture sintetis. Fixture berisi
   satu Admin, satu akun Bendahara dengan grant workspace dan payroll, satu karyawan sintetis, satu
   periode draft lampau dengan snapshot kompensasi, komponen opsional yang belum ditugaskan, satu
   attendance hari kerja dengan review diterima, dan satu lembur bulan sebelumnya yang disetujui.
   Sumber kuantitas itu diperlukan agar kalkulasi draft pada langkah UAT berikutnya dapat lengkap.

3. Setelah provisioning menyatakan berhasil, verifikasi hanya status isolasi, versi migration,
   kelengkapan role/snapshot, dan koneksi aplikasi. Nilai ID dan nominal hanya disimpan di file
   lokal `%LOCALAPPDATA%\KJPPT\UAT\`; provisioner tidak mencetaknya.

4. Jalankan `LoadPayroll28BLocalFixture.ps1 -Schema $targetSchema` hanya saat melanjutkan checklist
   #11. Langkah itu memuat nilai fixture ke environment proses lokal dan menghapus opt-in disposable
   yang mungkin tertinggal dari proses lama. Script tidak mengonfirmasi koneksi aplikasi. Set
   `PAYROLL_UAT_CONFIRM_DISPOSABLE_SCHEMA` secara eksplisit hanya setelah proses aplikasi yang akan
   diuji terbukti memakai schema target tersebut. Ikuti [`WORK-ORDER-11.md`](WORK-ORDER-11.md) dan
   jalankan Playwright secara serial. Manual test tetap memerlukan issue khusus serta izin eksplisit
   pengguna.

## Status verifikasi saat ini

Policy PHPUnit, PHP syntax checks, PowerShell parser, dan dry-run sudah lulus pada 2026-10-18.
Dry-run tersebut lulus sebelum pemeriksaan akhir, tetapi koneksi MySQL lokal kemudian menolak
koneksi dan tidak ada proses/listener MySQL yang ditemukan. Karena itu provisioning tulis dan
verifikasi integrasi belum dijalankan. Sumber lokal untuk password `UAT-BENDAHARA` juga belum
tersedia di environment yang disediakan. Sampai koneksi dan integrasi terverifikasi, issue #33
tetap parsial dan checklist #11 tetap diblokir. Jangan menafsirkan dry-run sebagai bukti bahwa
aplikasi berhasil tersambung ke target.
