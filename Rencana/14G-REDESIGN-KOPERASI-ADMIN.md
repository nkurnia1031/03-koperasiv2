# Redesign Koperasi untuk Admin

`depends_on: [14F-REDESIGN-KOPERASI-ANGGOTA]`

`status: belum dijalankan; menunggu penutupan acceptance 14F`

## Hasil akhir

Halaman operasional koperasi yang paling sering dipakai Admin memiliki pola tabel, filter,
form, export, dan aksi berbahaya yang konsisten dengan fondasi visual baru.

## Graphify dan konteks

```powershell
graphify query "koperasi admin Beranda Daftar Anggota Pegawai Simpanan PaketUmroh JadwalUmroh export tables forms" --budget 5000
graphify path "sidebar/Admin.blade.php" "Daftar.blade.php"
```

Baca handoff `14F`, sidebar Admin/mobile, Daftar, Anggota, Pegawai, Simpanan, Paket/Jadwal/Tabungan
Umroh, dan kontrak archive/restore. Muat skill redesign.

## Ownership

`owned_paths`: sidebar desktop koperasi Admin, view Daftar, Anggota, Pegawai/Pengurus, Simpanan,
Paket/Jadwal/Tabungan Umroh Admin, export trigger UI, CSS scoped, dan test render terkait.

`forbidden_paths`: `MobileCooperative.blade.php` yang sudah dimiliki `14F`, controller/model/query/
export generator, schema, endpoint, aturan archive, data keuangan, view HRIS, dan dokumen cetak legal.

## Implementasi

- Form Daftar dibagi per kelompok informasi, menjaga HTML validation dan pesan per field.
- Tabel memakai filter/action bar konsisten, prioritas kolom mobile, dan state loading/error/empty.
- Aksi arsip/restore/hard-delete mengikuti kontrak aman yang ada; exception SQL tidak ditampilkan.
- Export tetap memakai endpoint saat ini dan menunjukkan filter/format yang akan diunduh.
- Hilangkan pola inline/duplikasi hanya pada halaman yang disentuh; jangan refactor massal Vue lama.

## Verifikasi

Uji Admin pada pendaftaran, daftar anggota, simpanan/export, paket/jadwal archive/restore,
Tabungan Umroh, error validation, dan empat viewport. Regresi anggota wajib tetap lulus.
