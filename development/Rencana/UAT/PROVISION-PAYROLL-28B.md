# Provisioning payroll 28B untuk UAT #11

Panduan ini menyiapkan satu schema lokal baru yang berisi struktur aplikasi dan fixture sintetis.
Provisioning tidak menjalankan browser, Playwright, atau perhitungan payroll. Jangan memakai schema
development bersama atau schema yang berisi data nyata.

## Perlindungan

- Jalankan dari root repository pada MySQL localhost port 3306 dan environment development.
- Jalankan dry-run dahulu. Mode tulis hanya menerima nama target baru dengan prefix
  `kjppt_28b_uat_`, memerlukan `PAYROLL_UAT_PROVISION_CONFIRM` yang sama persis dengan target,
  menolak schema target yang sudah ada, dan tidak pernah menjalankan `DROP DATABASE`.
- Sumber dibaca untuk metadata tabel/kolom, definisi SHOW CREATE TABLE, foreign key,
  charset/collation, dan riwayat Phinx. Definisi DDL ikut memverifikasi CHECK dan constraint;
  hanya angka penghitung AUTO_INCREMENT dinormalisasi karena target clone tidak membawa baris.
  Baris aplikasi, akun, sesi, payroll, audit, dan data pengguna sumber tidak disalin.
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

   Dry-run harus mengonfirmasi endpoint lokal, pemisahan source/target, baseline Phinx, fingerprint
   DDL terhadap baseline yang dikunci, dan jumlah migration yang tertinggal. Hentikan jika salah
   satu pemeriksaan menolak baseline atau nama target.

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

Focused PHPUnit (8 tests / 42 assertions), PHP syntax checks, dan dry-run lulus pada 2026-10-19.
Dry-run terbaru memakai MySQL Laragon lokal dan memverifikasi endpoint, baseline Phinx,
fingerprint DDL lengkap, serta lima migration tertinggal tanpa membuat schema atau menulis baris.
Fingerprint memakai definisi SHOW CREATE TABLE, sehingga perubahan CHECK/constraint ikut
terdeteksi. MySQL lokal ditutup normal setelah pemeriksaan. Provisioning tulis, migration
catch-up, verifikasi fixture, dan koneksi aplikasi belum dijalankan karena password lokal
UAT-BENDAHARA belum tersedia. Issue #33 tetap parsial dan checklist #11 tetap diblokir;
dry-run tidak membuktikan integrasi target.

## Jalur GitHub Actions untuk fixture sintetis

Job `payroll-uat` di `.github/workflows/quality.yml` memakai service MySQL baru khusus runner.
Job membuat source dari tiga tabel legacy kosong lalu menerapkan migration hanya sampai baseline
terverifikasi. Provisioner mengkloning struktur, mengejar migration sampai versi repository,
membuat fixture, dan memverifikasi koneksi aplikasi pada schema target. Source dan target tidak
berisi akun atau payroll sebelum seeding fixture. Fingerprint source dan target harus sama dengan
DDL baseline yang dikunci di policy; hash berbentuk valid saja tidak cukup untuk melanjutkan.

Password Admin, Bendahara, dan karyawan dibuat acak untuk satu percobaan Actions. Nilainya hanya
diteruskan lewat file environment GitHub di direktori temporary runner; password hash saja yang
masuk ke schema fixture. Tidak diperlukan secret GitHub atau kredensial lokal. Schema target
menggunakan run ID dan attempt pada nama disposable. Setelah provisioning #33 lolos, job yang
sama menjalankan UAT Playwright #11 menggunakan fixture dan service yang sama. Job memakai
config UAT khusus, membuat auth state sintetis, dan menghapus state serta laporan UAT saat cleanup.
Screenshot, video, trace, dan artifact upload dimatikan. Service database dan file temporary
dibuang bersama runner setelah job selesai, tanpa perintah penghapusan schema.

Status jalur CI pada 2026-11-26: implementasi disiapkan, belum dijalankan. Menurut kontrak sesi,
test suite baru akan dieksekusi lewat GitHub Actions setelah seluruh tiket dalam dependency order
selesai. Jangan mengklaim provisioning terintegrasi sampai job tersebut benar-benar lulus.
