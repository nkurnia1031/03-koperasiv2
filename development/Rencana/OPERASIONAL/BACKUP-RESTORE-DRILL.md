# Backup dan Restore Drill

Status: **disposable drill lulus pada 13 Agustus 2026**. Production tetap menunggu UAT operasional
dan restore drill pada environment production-like.

## Kontrak 17A

Migration Web hanya boleh memakai backup berstatus `verified` dengan ukuran dan SHA-256 yang
sesuai metadata. Backup memuat schema, data, view, routines, triggers, events, foreign key, dan
binary. File berada di luar web root. Restore hanya latest verified buatan aplikasi; tidak ada
`DROP DATABASE`. Simpan hasil drill dan checksum di luar repository.

## Bukti baseline yang tersedia

Backup development terakhir sebelum regresi akses:

- Path: `D:\Laragon\backups\panel.koperasi-ppt.com\16F-before-regression-20260812-185914.sql`
- SHA-256: `3ACC09529A875265B1AD1B7F0D476630D9C4A9B3A7D7E2163DD908D786709275`

Backup tidak disalin ke repository dan tidak dilampirkan ke UAT.

Backup terbaru sebelum provisioning fixture lokal (status baseline; bukan bukti drill disposable):

- Path: `D:\Laragon\backups\panel.koperasi-ppt.com\99-uat-fixtures-before-20260812-151935.sql`
- SHA-256: `d23a684a28d5f6f4bf2f50de1518d121b2a5839a21db94ed7c51be97ac52680c`
- Status restore: belum diuji pada database disposable. Bukti drill yang lulus hanya berlaku untuk
  temporary database dan backup yang disebut pada bagian **Bukti drill disposable** di bawah.

## Drill yang harus dijalankan oleh operator

1. Salin backup ke host/database disposable.
2. Verifikasi SHA-256 sebelum import.
3. Import ke database disposable dengan user non-production.
4. Jalankan `phinx status -e <disposable>` dan smoke query tabel inti.
5. Jalankan migration `up/down/up` hanya jika database disposable kosong dan tidak memuat transaksi.
6. Buka route login, workspace, HRD, Anggota, Simpanan, dan Umroh secara read-only.
7. Catat durasi restore, hasil checksum, row-count sanity check, dan operator.

Jangan melakukan drill dengan `DROP DATABASE`, migration down, atau restore terhadap database local
bersama yang berisi data uji aktif tanpa persetujuan eksplisit dan backup baru.

## Kegagalan yang harus dicatat

Jika MySQL/mysqldump/mysql tidak tersedia, koneksi gagal, checksum rusak, file hilang, secret/CSRF
salah, atau lock aktif, operasi harus berhenti dengan pesan umum. Jangan mengulang migration sebelum
status database dan backup diverifikasi.

## Bukti drill disposable 13 Agustus 2026

Snapshot database development diimport ke database temporary, kemudian diuji rollback CLI satu
migration, backup manual web, migrate web, restore backup pre-migration, migrate web kedua, dan
rollback batch web. Hasil akhir: 30 migration `up`, pending 1, tabel fixture terhapus sesuai down
migration, dan data `hr_employees` tetap 7. Semua empat backup operasi berstatus `verified` dengan
checksum cocok. Database temporary dan seluruh dump/backup drill sudah dihapus setelah verifikasi.

## Retest mutation Simpanan 19 Agustus 2026

Retest menggunakan database `kjppt_uat_mutation_20260819142532` yang terpisah dari development.
Jalur `MassDelete` Admin berhasil menghapus satu record dan menulis satu audit, kemudian dump sumber
berhasil dipulihkan dan record kembali. Database development tetap utuh. Database temporary dan dump
retest masih dipertahankan sementara di luar web root karena cleanup database memerlukan konfirmasi
eksplisit; jangan gunakan target tersebut untuk operasi lain.
