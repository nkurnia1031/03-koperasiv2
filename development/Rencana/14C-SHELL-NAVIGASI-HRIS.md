# Shell dan Navigasi HRIS

`depends_on: [14B-DESIGN-SYSTEM-DAN-KOMPONEN]`

`status: implementasi shell tersedia; drawer mobile diperbaiki dan diverifikasi 12 Agustus 2026`

## Hasil akhir

HRIS KJPPT memiliki shell konsisten: topbar, sidebar desktop, drawer mobile, bottom navigation,
workspace switch, footer, active state, metadata, dan halaman error yang tetap memakai runtime
HTML/JSON existing.

## Graphify dan konteks

```powershell
graphify query "HRIS layout topbar sidebar bottom navigation workspace switch active route HrdPageContext" --budget 4000
graphify path "HrdPageContext" "Layout.sidebar.HRD"
```

Baca handoff `14B`, layout head/html/js, sidebar HRD, MobileCooperative hanya sebagai pembanding,
serta runtime render tests. Gunakan skill redesign setelah Graphify.

## Ownership

`owned_paths`: `views/Layout/head.blade.php`, `views/Layout/html.blade.php`, sidebar HRD,
stylesheet/script shell HRIS, partial shell, dan test render/runtime terkait.

`forbidden_paths`: sidebar koperasi, halaman domain HRIS, controller/service, route, migration,
dan aturan workspace/permission.

## Implementasi

- Hubungkan design system sekali, hilangkan duplicate viewport/`@yield('css')`, dan pindahkan
  CSS shell inline ke aset terpisah.
- Pertahankan navigasi registry dan permission. Jangan hardcode menu baru.
- Desktop memakai sidebar yang dapat dilipat; mobile memakai bottom navigation penting dan
  drawer untuk menu lengkap, dengan fokus dan `aria-expanded` yang benar.
- Sembunyikan switch koperasi bagi akun tanpa akses dan pertahankan CSRF pada switch.
- Perbaiki metadata, encoding judul, logout link/modal, skip link, dan active state.
- Gunakan `min-height: 100dvh`, safe-area bottom, dan batas lebar konten.

## Verifikasi

Uji Admin, employee nonanggota, penolakan akun anggota, impersonation banner, switch dua arah, HTML/JSON
error, keyboard, serta empat viewport. Tidak boleh ada menu hilang atau route halaman menjadi JSON.

## Implementasi aktual yang sudah tersedia

- `kjppt-design-system.css` dan `kjppt-hris-shell.css` sudah dimuat khusus workspace HRIS.
- `HRD.blade.php` memakai navigation registry, active state, workspace switch ber-CSRF, drawer,
  bottom navigation, dan menu logout.
- `html.blade.php` mempertahankan pemisahan layout koperasi dan HRIS, skip link, main landmark,
  drawer backdrop, metadata akun, dan error-shell hooks.
- `kjppt-hris-shell.js` mengelola drawer mobile, Escape, backdrop, focus return, dan perubahan
  viewport tanpa menyentuh business logic.
- Drawer mobile menjaga `scrollTop` di posisi awal saat fokus keyboard dipindahkan ke menu pertama;
  brand logo tidak lagi terpotong pada viewport sempit. Asset shell memakai query versi berbasis
  `filemtime` agar browser tidak mempertahankan CSS lama setelah deployment.

`agent-browser` pada viewport `381x669` memverifikasi drawer terbuka dengan brand `280x129`,
sidebar `304x669`, dan `document.body.scrollWidth` tetap `381`; tidak ada horizontal overflow.
Status berikutnya mengikuti orkestrasi aktif: tutup acceptance `14F`, jalankan `16A`–`16F`,
lalu `14G`.
