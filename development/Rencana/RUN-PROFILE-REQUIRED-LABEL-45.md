# Run Instructions — Issue #45

- **Ticket:** [#45 — Perjelas label field wajib di tab Informasi Tambahan](https://github.com/nkurnia1031/03-koperasiv2/issues/45)
- **Goal:** Tampilkan label dan penjelasan wajib yang jelas untuk field `namaIbuKandung` pada update profil anggota.
- **Status issue:** `OPEN`, `ready-for-agent`; tidak ada dependency.
- **Status lokal:** implementasi, code review standar/spec, dan Playwright deterministik selesai pada 2026-10-26; issue tetap `OPEN`.

## Diagnosis

`db/migrations/20261008020000_hr_employee_profile_maternal_name.php` menambahkan kolom
`namaIbuKandung` tanpa komentar. `app/Crud.php::getFields()` memakai `COLUMN_COMMENT` sebagai
label form, sehingga label dapat kosong. `app/Model/AnggotaNew.php` menambahkan atribut
`required` untuk field anggota. Perbaikan memberi label yang eksplisit di konteks update profil;
tidak menambah migration atau mengubah validasi.

## Owned paths

- `app/Anggota.php`
- `views/Pages/Anggota/upAkun.blade.php`
- `views/Komponen/input.blade.php` bila diperlukan untuk asosiasi label
- `development/tests/uat/sqlite/members/profile.spec.js`
- handoff di `development/Rencana/`

## Forbidden paths and data

- Jangan mengubah perubahan worktree yang sudah ada di luar scope.
- Jangan mengubah profil HRIS, schema/migration, aturan bisnis, persistence, atau authorization.
- Jangan membaca atau mengubah database aplikasi/production, `.env`, atau akun anggota nyata.
- Gunakan hanya fixture sintetis SQLite untuk verifikasi UI deterministik.
- Jangan menjalankan browser manual tanpa issue dan izin manual tersendiri.

## Acceptance criteria

1. Tab `Informasi Tambahan` menampilkan label `Nama Ibu Kandung` untuk input `input[namaIbuKandung]`.
2. Elemen label terhubung ke input melalui `for` dan `id`; teks status wajib tampak sebelum submit.
3. Simpan, persistence setelah reload, dan validasi profil sendiri tetap berfungsi.
4. Anggota tetap tidak dapat mengubah profil anggota lain.

## Test seam dan verification

Perluas test profil yang sudah ada untuk menguji label dan relasi label/input, helper wajib, serta
pertahankan skenario simpan/persistence dan denied yang sudah tersedia.

```powershell
php -l app/Anggota.php
npm --prefix development run e2e:sqlite -- tests/uat/sqlite/members/profile.spec.js
git diff --check
graphify update .
```

`e2e:sqlite` menjalankan server lokal dan fixture SQLite sintetis terisolasi; tidak memakai
session browser tersimpan atau database bersama. Jalankan Playwright setelah user-feedback gate
dan code review sesuai engineering flow.

## Next stage

Implementasi, code review, dan Playwright selesai. Issue #45 tetap terbuka; sinkronisasi penutupan
belum dilakukan.
