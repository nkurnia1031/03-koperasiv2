# Handoff 14F - Redesign Koperasi Anggota

## Status

`14F` selesai pada 12 Agustus 2026 untuk visual anggota dan navigasi mobile.

## Selesai

- Sidebar anggota, active state, bottom navigation, dan drawer mobile diperbaiki.
- Simpanan, Tabungan Umroh, Beranda, Profil, dan Surat Kuasa memiliki state visual yang lebih
  konsisten tanpa mengubah API atau dokumen legal.
- Session anggota biasa `756350` berhasil membuka Profil, Simpanan, Surat Kuasa, dan simulasi
  Umroh pada mobile; tidak ada overflow.
- Anggota koperasi tetap eksklusif dan tidak menjadi karyawan HRIS.

## Known limitations

UAT submit transaksi, download brosur, dan aturan domain tetap mengikuti endpoint lama dan harus
diverifikasi pada acceptance domain.

## Rekomendasi

14F dapat diteruskan ke `14G-REDESIGN-KOPERASI-ADMIN.md`.
