# Manifest Baseline Browser Koperasi — 19A

`captured_at: 2026-08-16`
`environment: local development`
`status: captured-with-notes`

## Session dan batasan

- Browser wajib: `agent-browser`.
- Scope session: `kjppt-cooperative-19a` untuk Admin, `kjppt-coop-member-19a` untuk Anggota,
  dan `kjppt-cooperative-19a-public` untuk Tamu.
- Admin state menggunakan `development/tests/browser/.auth/admin.json`; tidak ada kredensial yang ditulis ke
  dokumen atau screenshot.
- Akun Anggota digunakan hanya untuk membaca data demo. State tidak disimpan sebagai artefak final.
- Tidak ada POST/PUT/DELETE bisnis, upload, perubahan saldo, pembuatan anggota, atau export file
  yang dijalankan. Submit kosong pada form pendaftaran hanya memicu validasi frontend.

## Viewport evidence

| Viewport | Makna |
|---|---|
| 1440×900 | Desktop utama; screenshot full page dapat lebih tinggi dari viewport. |
| 1024×768 | Belum direkam pada sesi ini; wajib ditambahkan pada 19H. |
| 390×844 | Mobile baseline yang direkam. |
| 360×800 | Belum direkam pada sesi ini; wajib ditambahkan pada 19H. |

## Route evidence

| Route | Persona | Evidence | Result |
|---|---|---|---|
| `Daftar` | Tamu | `public-daftar-desktop.png`, `public-daftar-mobile.png` | HTML form tampil. |
| `Daftar` submit kosong | Tamu | `public-daftar-mobile-validation.png` | Pesan wajib per field tampil. |
| `Beranda` | Admin | `admin-beranda-desktop.png`, `admin-beranda-mobile.png` | Dashboard HTML tampil; grafik mobile perlu perbaikan. |
| `Profil` | Anggota | `member-profil-desktop.png`, `member-profil-mobile-auth.png` | Profil dan dokumen existing terbaca; mobile panjang/crop. |
| `Simpanan` | Admin/Anggota | `admin-simpanan-mobile-loaded.png`, `member-simpanan-desktop.png` | Data HTML tampil setelah loading; table mobile perlu pola yang jelas. |
| `TabunganUmroh` | Admin/Anggota | `admin-tabunganumroh-desktop.png`, `member-tabunganumroh-desktop.png` | Paket, empty simulator, progres, tiket dapat dibaca. |
| `SuratKuasaOnline` | Admin/Anggota | `admin-suratkuasaonline-mobile.png`, `member-suratkuasaonline-desktop.png` | Filter admin dan dokumen anggota tampil. |
| `Anggota` | Admin | `admin-anggota-mobile.png` | Table/filter admin tampil; action cluster terlalu padat. |
| `Anggota` | Anggota | `member-anggota-permission-real.png` | Percobaan route admin kembali ke Login; UX alasan akses belum informatif. |

## API smoke evidence

Dengan session Admin, route berikut terbaca sebagai JSON, bukan halaman Blade:

- `Simpanan-Api`: envelope memiliki `status`, `message`, `data`, `errors`.
- `TabunganUmroh-Api`: envelope memiliki `status` dan `data`; catch source masih menambahkan
  `error` mentah dan perlu diperbaiki pada gate keamanan.
- `SuratKuasaOnline-Api` dan `Anggota-Api`: envelope terbaca JSON tetapi belum seragam dengan
  kontrak `errors`/`message`.

## Daftar artifact

Semua file PNG pada folder ini adalah evidence lokal, berisi data demo, dan **tidak boleh diupload
ke production atau dimasukkan ke release**:

- `admin-beranda-*`, `admin-profil-*`, `admin-simpanan-*`, `admin-tabunganumroh-*`,
  `admin-suratkuasaonline-*`, `admin-anggota-*`;
- `member-profil-*`, `member-simpanan-*`, `member-tabunganumroh-*`, `member-suratkuasaonline-*`,
  `member-anggota-permission-*`;
- `public-daftar-*`.

## Known test limitations

- Sesi Anggota kehilangan konteks ketika browser berpindah ke route admin terlarang dan akhirnya
  kembali ke Login. Ini dicatat sebagai evidence akses/feedback, tetapi 19H harus mengulanginya
  dengan state browser tersimpan yang stabil.
- Belum ada evidence 1024×768 dan 360×800.
- Belum ada test mutasi sukses/conflict server karena 19A read-only.
- Visual acceptance belum final; tahap ini hanya baseline untuk 19B.

## Handoff

19B boleh memakai manifest ini untuk mengulang baseline setelah shell diperbaiki. 19C wajib memakai
journey dan temuan P0 pada `JOURNEY-INVENTORY.md` serta `AUDIT-UX-2026.md`, lalu memperbarui status
keputusan pada `DATA-DECISIONS.md` sebelum membuat migration.
