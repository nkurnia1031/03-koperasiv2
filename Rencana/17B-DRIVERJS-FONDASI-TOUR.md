# 17B — Fondasi Driver.js

Status: **asset, fondasi lokal, dan smoke test browser lulus pada 13 Agustus 2026**.

## Hasil akhir

Driver.js tersedia sebagai asset lokal terpin, tanpa CDN/build production. `TourManager`, katalog,
launcher Bantuan, persistence, target-missing guard, keyboard/Escape, reduced-motion, dan multi-tour
choice tersedia. Aplikasi tetap normal bila asset gagal dimuat.

## Depends on / Graphify

Depends on `14B`, layout HRIS, design token. Jalankan:
`graphify query "layout HRIS asset JavaScript design token" --budget 3500`.
Baca layout head/html/js dan CSS token saja.

## Owned paths

`assets/vendor/driver.js/**`, `assets/mine/kjppt-tour-*.js`, `assets/mine/kjppt-tour.css`, dan
perubahan terbatas pada `views/Layout/head.blade.php`, `html.blade.php`, `js.blade.php`, serta test
tour. Dilarang mengubah endpoint, controller business, kamera/GPS, atau formula.

## Kontrak

Attribute: `data-tour-page`, `data-tour-variant`, `data-tour-target`, `data-tour-action`,
`data-tour-version`. Key localStorage: `workspace:route:role:tour_id:tour_version`; tidak boleh
memuat token, password, payload, atau PII. Catalog variant minimal `overview`; halaman dengan dua
action memiliki pilihan action. Target yang tidak ada di-skip, bukan exception.

## Verifikasi

Lint JS, render layout, asset lokal 200, first-run sekali, Bantuan mengulang, Escape menutup,
keyboard focus terlihat, mobile tidak overflow, reduced motion aktif, dan route/API tetap sesuai.
Browser scope: `kjppt-preprod-17b-tour-foundation`.
