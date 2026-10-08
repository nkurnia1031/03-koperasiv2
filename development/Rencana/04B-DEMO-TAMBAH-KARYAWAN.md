# 04B — Pulihkan Demo Tambah Karyawan

`depends_on: [04A-KOREKSI-FONDASI-RUNTIME-HRD]`

`status: selesai untuk vertical slice demo pada 2026-08-08`

## Hasil implementasi aktual

- Admin dapat membuat akun non-anggota atau menautkan akun lama dari halaman Karyawan.
- Pembuatan akun, verifikasi, profil employee, dan role `employee` dilakukan dalam satu transaksi.
- Login lama mengirim target redirect; level `Karyawan` menuju `HRD-Dashboard` setelah device dikenal atau OTP berhasil.
- Route koperasi tetap tidak mengizinkan level `Karyawan`.
- Update/detail/archive/restore karyawan tetap menjadi tahap 04C.

## Hasil akhir dan acceptance criteria

Admin dapat menautkan akun lama yang bukan anggota atau membuat akun non-anggota melalui tombol
**Tambah Karyawan**. Akun anggota koperasi ditolak karena konflik kepentingan. Seluruh akun,
verifikasi, employee, dan role dibuat dalam satu transaksi. Duplikat menghasilkan error per field
dan rollback penuh. Akun non-anggota melewati OTP, masuk ke `HRD-Dashboard`, dan tidak dapat
mengakses transaksi koperasi.

## Graphify dan konteks

```powershell
graphify query "HRD Karyawan tambah akun anggota login OTP verifikasi password redirect transaksi" --budget 4000
graphify path "ProsesLogin" "HRD-Dashboard"
```

Baca `00`, `01`, file ini, HTTP runtime, Identity module, login/verifikasi/OTP yang dikembalikan Graphify, serta schema `anggota`. Maksimal 12 source file.

## Ownership

`owned_paths`: Identity module/view/test, adapter login/OTP yang secara eksplisit diperlukan, migration Identity baru bila mutlak perlu.

`forbidden_paths`: MasterData business logic, sidebar/global CSS, fitur koperasi lain, modul 05+, generic form-builder/repository.

## Endpoint dan kontrak

- `GET HRD-Karyawan` — HTML.
- `GET HRD-Karyawan-Api` — JSON daftar/filter.
- `GET HRD-Karyawan-Options-Api` — JSON akun/lookup yang tersedia.
- `POST HRD-Karyawan-CRUD` — JSON tambah karyawan.
- Parser, CSRF, permission, status, dan envelope memakai fondasi 04A; jangan membuat dispatcher/controller base lain.
- Mode akun lama hanya menerima akun dengan `noAnggota=NULL`; mode ini tidak mengubah
  password/level/identitas. Akun anggota dengan `noAnggota IS NOT NULL` ditolak. Mode non-anggota
  menyimpan `noAnggota=NULL`, `level=Karyawan`, password hash, verifikasi actor admin, employee,
  dan role `employee`.
- Password tidak boleh muncul di response, audit, exception, atau log.

## Langkah implementasi

1. Audit kolom wajib `anggota` dan alur hash/verifikasi/OTP lama.
2. Buat DTO/validator dua mode dan service transaksi eksplisit.
3. Tambahkan options API dan create endpoint idempotent.
4. Buat modal/form sederhana dengan error dekat field dan double-submit guard.
5. Adaptasi redirect login dan gate route koperasi untuk level Karyawan tanpa mengubah perilaku user koperasi.
6. Uji linking, akun baru, duplikat, rollback, OTP, dan denial koperasi.

## Kegagalan, keamanan, verifikasi

Konflik nomor pekerja/email/nomor karyawan/akun tertaut harus menjadi 409 atau validasi 422. Assignment organisasi opsional karena master dapat kosong.

Jalankan lint, seluruh `development/tests/HRD`, test login/OTP terkait, smoke browser desktop/mobile, lalu `graphify update .`. Handoff wajib menyebut adapter koperasi yang disentuh. Berhenti setelah demo ini berhasil sebelum 04C.
