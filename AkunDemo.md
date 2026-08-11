# Akun Demo KJPPT

Sumber dev: database `2023_03_koperasi_hartas` dari `.env`.

## Admin

- `idAnggota`: `1`
- `noAnggota`: `111111`
- `nama`: `Admin`
- `level`: `Admin`
- `nomorPekerja`: `000000`
- `password`: `admin`

## Akun Koperasi yang Bisa Dipakai untuk Uji Alur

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

- Saat ini dev belum punya `hr_employees` demo yang siap login langsung.
- Untuk uji HRD, pakai `Login as` dari Admin atau seed karyawan baru dari tahap demo.
- `HRD_IMPERSONATION_ENABLED=true` diperlukan kalau mau menguji impersonation di production/demo.

## Pakai Cepat

1. Login sebagai Admin.
2. Masuk `Workspace HRD`.
3. Gunakan `Login as` untuk simulasi akun lain.
4. Jika butuh login HRD asli, seed akun karyawan dulu.
