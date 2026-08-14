# Akun Demo KJPPT

Sumber dev: database `2023_03_koperasi_hartas` dari `.env`.

## Admin

- `idAnggota`: `1`
- `noAnggota`: `111111`
- `nama`: `Admin`
- `level`: `Admin`
- `nomorPekerja`: `000000`
- `password`: `admin`

## Kredensial Demo Tambahan

- `username`: `756350`
- `password`: `admin`
- `kegunaan`: uji browser lokal anggota biasa
- `catatan`: hanya untuk development dan pengujian; jangan gunakan atau salin ke production.

## Akun Koperasi yang Bisa Dipakai untuk Uji Alur

> Daftar berikut adalah identitas akun. Password hanya dicatat pada bagian kredensial demo
> tambahan yang diberikan eksplisit untuk development; jangan menebak atau mengubah password
> akun lain.

- `idAnggota 4` - `SUHARTAS` - `Sekretaris` - `746109`
- `idAnggota 5` - `Apiz Wanda` - `Ketua` - `748226`
- `idAnggota 7` - `Nopiandi Firmansyah` - `Bendahara II` - `746102`
- `idAnggota 9` - `Aldi Syarief` - `Bendahara I` - `746096`
- `idAnggota 10` - `Rasyidin Syah Alam` - `Wakil Ketua` - `746119`
- `idAnggota 14` - `Marianus Fredly` - `Anggota` - `747234`
- `idAnggota 15` - `FAJAR KHOLIK` - `Anggota` - `745242`
- `idAnggota 17` - `Edwardus Carly Marsoit` - `Anggota` - `747381`
- `idAnggota 19` - `Donny Emrizal` - `Anggota` - `747654`
- `idAnggota 20` - `Hendra Parulian` - `Anggota` - `748241`

## Catatan HRD

- Untuk membuat fixture HRD lintas modul, set `HRD_DEMO_FIXTURES_ENABLED=true` lalu jalankan
  migration pending. Enam akun UAT non-anggota akan dibuat atau digunakan kembali secara idempotent.
- Untuk uji HRD, gunakan `Login as` dari Admin; password akun demo dibuat acak dan tidak ditampilkan.
- `HRD_IMPERSONATION_ENABLED=true` diperlukan untuk menguji `Login as` di production/demo.

## Aturan Konflik Kepentingan

Akun dengan `noAnggota` terisi adalah anggota koperasi dan tidak boleh dibuat atau ditautkan
sebagai karyawan HRIS. HRIS hanya memakai akun non-anggota dengan `noAnggota = NULL` agar tidak
terjadi konflik kepentingan. Pengujian wajib memastikan penolakan ini tampil sebagai pesan bisnis
yang jelas.

## Pakai Cepat

1. Untuk tes browser, muat session tersimpan dengan
   `scripts/browser/Use-AdminSession.ps1`; jangan login ulang bila session masih valid.
2. Jika session hilang/kedaluwarsa, gunakan akun Admin di atas untuk menjalankan
   `npm run browser:auth`, lalu muat kembali session tersebut dengan `agent-browser`.
3. Masuk `Workspace HRD` dan gunakan `Login as` untuk simulasi akun lain.
4. Jika butuh login HRD asli, seed akun karyawan dulu.

File `tests/browser/.auth/admin.json` mengandung cookie/token lokal. File tersebut tidak boleh
di-commit, dibagikan, ditampilkan dalam log, atau dilampirkan ke handoff.

## Fixture demo HRIS

Setelah akun UAT non-anggota tersedia, jalankan `vendor\bin\phinx migrate -e development`.
Migration `20260813010000_hr_demo_fixtures` mengisi data sintetis untuk absensi, cuti/izin,
lembur, perjalanan dinas, payroll draft, approval, notifikasi, audit, dan dashboard. Migration
tidak membuat akun baru serta tidak boleh dijalankan pada production tanpa backup dan persetujuan.
