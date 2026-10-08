# Redesign Koperasi untuk Admin

`depends_on: [14F-REDESIGN-KOPERASI-ANGGOTA]`

## Status

`14G` selesai pada 12 Agustus 2026 untuk scope visual admin koperasi dan smoke route desktop,
tablet, serta mobile. Tahap ini sengaja tidak bergantung pada tahap 15/16.

## Hasil akhir

Halaman operasional koperasi yang sering dipakai Admin memiliki pola tabel, filter, form,
export, dan aksi yang lebih konsisten dengan fondasi visual baru.

## Ownership

`owned_paths`: sidebar desktop koperasi Admin, view Daftar, Anggota, Pegawai/Pengurus, Simpanan,
Paket/Jadwal/Tabungan Umroh Admin, export trigger UI, CSS scoped, dan test terkait.

`forbidden_paths`: `MobileCooperative.blade.php` milik `14F`, controller/model/query/export
generator, schema, endpoint, aturan archive, data keuangan, view HRIS, dan dokumen legal.

## Implementasi aktual

- Ditambahkan `assets/mine/kjppt-cooperative-admin.css` dengan token teal, panel, tabel, form,
  focus ring, status, dan responsive utility yang scoped.
- View admin koperasi memakai wrapper `cooperative-admin-page` tanpa refactor Vue massal.
- Sidebar Admin memiliki class scoped dan alt logo bermakna.
- Daftar, Anggota, Pegawai, Pengurus, Paket, Jadwal, dan Tabungan Umroh memuat stylesheet
  admin secara konsisten.
- `Beranda` tidak lagi meminta asset highlight yang sudah hilang; record stale menjadi empty
  state ramah, sehingga tidak ada 404 dari data gambar lama.
- Tidak ada perubahan endpoint, payload, formula, archive/restore, export generator, atau
  data keuangan.

## Verifikasi

- `npm --prefix development run browser:cooperative-admin -- --workers=1`: 3/3 lulus pada desktop, tablet, mobile.
- `agent-browser` memeriksa route koperasi admin pada 390x844: HTML benar, tidak overflow,
  sidebar/bottom navigation tetap tersedia.
- Route yang diuji: Beranda, Anggota, Pegawai, Pengurus, Simpanan, Paket Umroh, Jadwal Umroh,
  dan Tabungan Umroh Admin.
- Defect stale highlight image 404 diperbaiki dan test diulang sampai lulus.

## Handoff

Lanjutkan ke `14H-AKSESIBILITAS-REGRESI-DAN-HANDOFF.md` untuk integrasi terakhir.
