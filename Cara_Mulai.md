# Cara Mulai Pengembangan HRD

Dokumen ini untuk mencoba hasil tahap 02–04 secara aman. Tahap 05 dan modul HRD berikutnya belum dijalankan.

## 1. Masuk ke folder proyek

PowerShell:

```powershell
Set-Location D:\Laragon\www\2024\panel.koperasi-ppt.com
```

Pastikan PHP, Composer, MySQL, dan dependency tersedia:

```powershell
php -v
composer install
```

Jangan menjalankan `composer update` di server produksi tanpa meninjau perubahan lock file.

## 2. Siapkan environment

Salin `.example.env` menjadi `.env` bila diperlukan, lalu isi koneksi database aplikasi. `phinx.php` membaca:

```dotenv
DB_NAME=nama_database
DB_USER=root
DB_PASS=
```

Untuk pengujian migration, konfigurasi Phinx saat ini memakai database MySQL bernama `testing_db`, user `root`, tanpa password. Buat database tersebut hanya jika memang aman di mesin lokal:

```powershell
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS testing_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Jika MySQL lokal tidak memakai password, hapus `-p`.

## 3. Siapkan tabel dasar untuk testing

Migration HRD membutuhkan tabel `anggota`. Pada database pengujian kosong, import schema dasar terlebih dahulu:

```powershell
cmd /c "mysql -u root -p testing_db < 2023_03_koperasi_hartas.sql"
```

Sesuaikan user/password bila berbeda. Jangan mengarahkan perintah ini ke database produksi.

## 4. Jalankan migration HRD

Lihat status:

```powershell
vendor\bin\phinx status -e testing
```

Jalankan seluruh migration:

```powershell
vendor\bin\phinx migrate -e testing
```

Migration HRD yang ditambahkan:

- `20260810010000_hr_identity_rbac.php`: akun HRD, karyawan, role, dan permission.
- `20260810020000_hr_master_data.php`: departemen, jabatan, grade, lokasi, jadwal, hari libur, dan assignment.

Uji rollback dan migrate ulang hanya pada database testing:

```powershell
vendor\bin\phinx rollback -e testing -t 20260810010000
vendor\bin\phinx migrate -e testing
```

## 5. Jalankan test dan lint

```powershell
vendor\bin\phpunit tests\HRD\Kernel\KernelTest.php tests\HRD\Identity\IdentityContractTest.php tests\HRD\MasterData\MasterDataContractTest.php --testdox
```

Lint file HRD dan migration:

```powershell
Get-ChildItem app\HRD,tests\HRD,db\migrations -Recurse -File -Filter *.php |
    ForEach-Object { php -l $_.FullName }
```

## 6. Memahami hasil yang bisa dicoba

Tahap 02–04 sudah menyediakan manifest, contract, repository, service, endpoint handler, dan migration. Namun route HRD belum dipasang ke dispatcher/sidebar global. Karena itu, endpoint berikut belum otomatis menjadi URL publik sebelum tahap workspace/integrasi selesai:

- `HRD-Identity-Employees`
- `HRD-Identity-Link`
- `HRD-Identity-Roles`
- `HRD-Identity-Roles-Revoke`
- `HRD-MasterData-Index`
- `HRD-MasterData-Department`
- `HRD-MasterData-Assignment`
- `HRD-MasterData-Archive`

Jangan mengedit `Link.php`, `index.php`, `app/PegawaiController.php`, atau sidebar hanya untuk mencoba tahap ini. Pemasangan route dan workspace menjadi tanggung jawab tahap integrasi.

## 7. Pemeriksaan Graphify

Setelah mengubah source code, perbarui graph:

```powershell
graphify update .
```

Query konteks modul:

```powershell
graphify query "modul HRD identity RBAC master data assignment" --budget 2500
```

## 8. Urutan pengembangan selanjutnya

Urutan yang direkomendasikan:

1. Tahap 05 — approval, audit, dan notifikasi.
2. Tahap 06 — workspace switch dan navigasi.
3. Tahap 07 — absensi dan jadwal kerja.
4. Tahap 08–13 — cuti, lembur, perjalanan dinas, payroll, laporan, dan self-service.
5. Tahap 90 — integrasi dan regresi koperasi.
6. Tahap 99 — UAT, rollout, backup, dan handoff operasional.

## Catatan keamanan

- Selalu gunakan database testing untuk rollback migration.
- Backup database sebelum menjalankan migration pada development atau server.
- Jangan memasukkan password, token, atau kredensial database ke repository.
- `anggota.level` masih kompatibilitas akses koperasi; role HRD memakai tabel RBAC baru.
- Karyawan yang bukan anggota koperasi tetap menggunakan akun `anggota` dengan `noAnggota` kosong; jangan memasukkannya ke transaksi koperasi secara otomatis.
