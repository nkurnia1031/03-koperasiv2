# 19B — Fondasi UX dan Shell Koperasi

`status: selesai-dengan-batasan-uat (2026-08-16)`

`depends_on: [19A-AUDIT-ALUR-DATA-DAN-BASELINE-KOPERASI]`

## Hasil akhir

Workspace Koperasi memiliki shell, navigasi, komponen dasar, dan state visual yang konsisten
untuk Tamu, Anggota, Admin, dan Management tanpa mengubah aturan bisnis.

## Graphify dan skill

```powershell
graphify query "Layout html sidebar Admin Anggota tamu cooperative shell design system mobile bottom navigation active state" --budget 3500
graphify path "Layout.html" "sidebar/Anggota.blade.php"
```

Setelah Graphify, muat `redesign-existing-projects` terpin. Baca audit 19A dan maksimal 10 file
layout/asset terkait.

## Ownership

`owned_paths`:

- `assets/mine/kjppt-design-system.css` bagian token bersama;
- `assets/mine/kjppt-cooperative-shell.css`;
- `assets/mine/kjppt-cooperative-shell.js` bila benar-benar diperlukan;
- `views/Layout/html.blade.php` integrasi asset terbatas;
- `views/Layout/sidebar/Admin.blade.php`;
- `views/Layout/sidebar/Anggota.blade.php`;
- `views/Layout/sidebar/tamu.blade.php`;
- `views/Layout/head.blade.php` untuk memastikan asset shell juga dimuat pada Tamu;
- partial shell/bottom navigation Koperasi;
- `development/tests/Cooperative/Shell/**` dan browser spec shell.

`forbidden_paths`: controller, model, migration, endpoint, formula, upload, HRIS shell, dan
`Link.php` kecuali metadata menu memang berasal dari tahap akses dinamis dan disetujui integrator.

## Kontrak implementasi

- Satu sumber token warna/spacing/focus; hapus duplikasi hanya setelah pencarian penggunaan.
- Desktop memakai sidebar yang stabil dan dapat dilipat. Mobile memakai empat aksi penting dan
  tombol Menu untuk membuka drawer lengkap.
- Logo, workspace, actor, jam, bantuan, dan logout tidak boleh saling menutupi.
- Active state Beranda, Profil, submenu, dan route alias harus konsisten.
- Skip link hanya terlihat saat fokus dan harus menuju elemen `main` yang valid.
- Navigasi hanya menampilkan route HTML yang diizinkan permission actor.
- JavaScript enhancement boleh gagal tanpa memutus navigasi dasar.

## Langkah

1. Cocokkan shell terhadap temuan P0 19A.
2. Rapikan struktur semantic header/nav/main/footer dan fokus mobile drawer.
3. Satukan state tombol, form, alert, badge, tabel, skeleton, empty, dan error yang dipakai
   minimal tiga halaman; jangan membuat component framework baru.
4. Pastikan content width sesuai jenis halaman: form, dashboard, tabel, dan dokumen cetak.
5. Periksa route alias, active state, scroll lock, z-index, dan safe-area mobile.

## Acceptance criteria

- Tidak ada menu hilang, route API pada navigasi, atau dua navigasi aktif sekaligus.
- Sidebar dan bottom bar tidak menutup konten pada empat viewport.
- Keyboard trap tidak terjadi; focus visible dan kontras WCAG AA.
- Tidak ada perubahan response type, permission, session, atau business logic.
- `agent-browser` memverifikasi shell untuk Tamu, Anggota, dan Admin.

## Verifikasi dan handoff

Jalankan lint Blade/PHP, test shell/render, browser visual/interaksi, PHPUnit terfokus,
`git diff --check`, dan `graphify update .`.

## Implementasi aktual 2026-08-16

- Shell Koperasi memakai canvas netral, sidebar desktop sticky, drawer mobile, backdrop,
  Escape-to-close, focus kembali ke tombol pembuka, serta bottom navigation lima slot.
- Tamu kini memuat asset shell dan bottom navigation `Daftar`, `Login`, dan `Menu`.
- Active state Admin untuk `Master-Anggota`/`Anggota` diselaraskan; submenu tetap terbuka pada
  route yang sesuai.
- Perubahan hanya pada layout, sidebar, CSS, JavaScript enhancement, dan kontrak visual test.
  Tidak ada perubahan endpoint, permission, formula, schema, atau database.
- Test PHPUnit penuh: 162 test, 4112 assertion, 6 skipped, lulus.
- Browser `agent-browser`: Admin desktop/mobile dan Tamu mobile lulus tanpa overflow atau
  error runtime. Login akun Anggota demo tidak berpindah dari halaman Login, sehingga validasi
  browser Anggota masih pending dan harus diulang pada sesi UAT terpisah.
