# Redesign Koperasi untuk Anggota

`depends_on: [14E-REDESIGN-HRIS-ADMIN]`

## Status

`14F` berjalan: fondasi navigasi anggota dan state aksesibilitas diperbaiki pada 11 Agustus 2026.
Browser runner sudah pulih dan smoke check mobile Simpanan dapat dijalankan.

## Hasil akhir

Workspace anggota memakai fondasi visual yang sama tanpa kehilangan identitas koperasi:
Beranda, Profil, Simpanan, Tabungan Umroh, Surat Kuasa Online, dan navigasi mobile mudah dipakai.

## Graphify dan konteks

```powershell
graphify query "anggota Beranda Profil Simpanan TabunganUmroh SuratKuasaOnline sidebar mobile Blade Vue" --budget 4500
graphify path "sidebar/Anggota.blade.php" "MobileCooperative.blade.php"
```

Baca handoff `14E`, sidebar anggota/mobile, dan maksimal enam view alur anggota. Muat skill redesign.

## Ownership

`owned_paths`: sidebar Anggota, seluruh `MobileCooperative.blade.php` untuk kedua role agar file
shared hanya dimiliki satu agent, view anggota pada Beranda/Profil, Simpanan, TabunganUmroh,
SuratKuasaOnline, CSS scoped koperasi anggota, dan test terkait.

`forbidden_paths`: controller/model/API/formula, view cetak yang menjadi dokumen legal kecuali
encoding/aksesibilitas nonvisual, sidebar Admin, dan area HRIS.

## Implementasi

- Bottom navigation memuat empat aksi utama dan tombol menu lengkap dengan active state.
  Struktur role Admin pada file shared ikut diselaraskan, tetapi halaman Admin belum dipoles.
- Simpanan menonjolkan saldo, riwayat, filter dan export tanpa mengubah data.
- Paket Umroh mempertahankan alur pilih paket -> jadwal -> orang -> uang muka -> estimasi,
  dengan detail/brosur/status yang jelas.
- Surat Kuasa memakai tanda tangan data yang sudah dinormalisasi; layout cetak tidak dirombak.
- Form dan profil memakai feedback dekat input, state loading/error, serta CTA yang jelas.

## Implementasi aktual tahap ini

- Sidebar anggota memakai alt logo yang bermakna dan `aria-current="page"` pada menu aktif.
- Bottom navigation koperasi memberi `aria-current="page"` pada item aktif.
- Halaman Simpanan dan Surat Kuasa memiliki wrapper `cooperative-member-page` untuk styling
  scoped berikutnya tanpa mengubah API atau controller.
- Tidak ada perubahan route, payload, formula, atau data transaksi.
- Sidebar mobile koperasi yang sebelumnya terbuka permanen karena state desktop kini tertutup
  saat awal dan dibuka melalui tombol Menu.
- Smoke check Simpanan mobile `390x844`: sidebar awal tertutup, Menu dapat membuka sidebar,
  bottom navigation tampil, dan tidak ada horizontal overflow.

## Verifikasi

Uji anggota biasa dan anggota dual-role, navigasi mobile, simpanan/export, simulasi Umroh,
brosur, histori, Surat Kuasa, tanda tangan, dan empat viewport.
