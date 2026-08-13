# Redesign Koperasi untuk Anggota

`depends_on: [14E-REDESIGN-HRIS-ADMIN]`

## Status

`14F` selesai pada 12 Agustus 2026 untuk scope visual anggota, navigasi mobile, dan smoke
test role anggota. Business logic, formula, dan dokumen legal tidak diubah.

## Hasil akhir

Workspace anggota mempertahankan identitas koperasi dengan Beranda, Profil, Simpanan, Tabungan
Umroh, Surat Kuasa Online, dan navigasi mobile yang lebih mudah dipakai.

## Ownership

`owned_paths`: sidebar Anggota, `MobileCooperative.blade.php`, view anggota Beranda/Profil,
Simpanan, TabunganUmroh, SuratKuasaOnline, CSS scoped koperasi anggota, dan test terkait.

`forbidden_paths`: controller/model/API/formula, view cetak legal kecuali aksesibilitas,
sidebar Admin, dan area HRIS.

## Implementasi aktual

- Sidebar anggota memakai alt logo bermakna dan `aria-current="page"` pada menu aktif.
- Bottom navigation koperasi memiliki empat aksi utama, tombol Menu, dan active state.
- Sidebar mobile tertutup saat awal dan dibuka melalui tombol Menu.
- Simpanan menonjolkan saldo, riwayat, filter, dan export tanpa mengubah data.
- Paket Umroh mempertahankan alur paket -> jadwal -> jumlah orang -> uang muka -> estimasi.
- Cover paket, profil, dan logo memiliki alt text yang bermakna.
- Wrapper scoped disiapkan untuk Simpanan dan Surat Kuasa; API, formula, tanda tangan, dan
  layout dokumen legal tetap dipertahankan.

## Verifikasi

- `agent-browser` memeriksa Beranda, Profil, Simpanan, Tabungan Umroh, dan Surat Kuasa pada
  viewport mobile 390x844 dengan sidebar awal tertutup dan bottom navigation aktif.
- Session anggota biasa `756350` berhasil membuka Profil, Simpanan, Surat Kuasa, dan simulasi
  Umroh; tidak ada horizontal overflow.
- Tombol brosur yang belum tersedia tampil disabled dengan pesan ramah.
- Anggota koperasi tetap diperlakukan eksklusif dan tidak menjadi karyawan HRIS.
- Regresi route admin koperasi dijalankan ulang pada tahap `14G`.

## Batasan

Tahap ini bukan UAT transaksi mendalam. Download brosur, submit Surat Kuasa, dan koreksi
keuangan tetap mengikuti endpoint serta aturan bisnis yang sudah ada.

## Handoff

Lanjutkan ke `14G-REDESIGN-KOPERASI-ADMIN.md`.
