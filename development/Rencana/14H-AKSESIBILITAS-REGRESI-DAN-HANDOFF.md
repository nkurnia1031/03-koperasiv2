# Aksesibilitas, Regresi Visual, dan Handoff

`depends_on: [14G-REDESIGN-KOPERASI-ADMIN]`

## Status

`14H` selesai pada 12 Agustus 2026. Seluruh rangkaian redesign `14A`-`14H` telah diregresikan
dan tidak ada defect critical/high yang ditemukan pada scope navigasi, render, aksesibilitas,
dan overflow. Tahap 15/16 belum dijalankan.

## Hasil akhir

Seluruh redesign terintegrasi tanpa mengubah aturan bisnis, route, permission, kamera, GPS,
formula, atau kontrak domain yang sudah ada.

## Implementasi aktual

- Menambahkan regresi `development/tests/browser/redesign-regression.spec.js` untuk HTML, JSON, overflow,
  reduced motion, dan alt text pada tiga viewport Playwright.
- Memperbaiki `Simpanan-Api`: content type sekarang `application/json` dan response legacy
  memakai envelope `status`, `message`, `data`, `errors` tanpa menghapus field payload lama.
- Memperbaiki assertion ESS mobile agar membuka drawer sebelum memeriksa menu sekunder; bottom
  navigation tetap ringkas dan menu lengkap tetap dapat diakses.
- Memperbaiki asset highlight stale pada Beranda dan alt text profil/logo.
- Menambahkan `favicon.svg` lokal dan fallback icon pada layout untuk menghilangkan request
  `favicon.ico` 404 yang terdeteksi pada smoke test mobile.
- Memastikan CSS admin koperasi dan shell HRIS tetap scoped serta tidak memuat framework baru.

## Acceptance dan bukti

- `npm --prefix development run browser:14h-regression -- --workers=1`: 9/9 lulus pada desktop, tablet, mobile.
- `npm --prefix development run browser:employee-ess -- --workers=1`: 6/6 lulus.
- `npm --prefix development run browser:hrd-admin -- --workers=1`: 3/3 lulus.
- `npm --prefix development run browser:cooperative-admin -- --workers=1`: 3/3 lulus.
- `npm --prefix development run browser:karyawan -- --workers=1`: 6/6 lulus.
- Agent-browser memeriksa HRIS Dashboard mobile, drawer menu, bottom navigation, dan screenshot
  `development/test-results/14h-hris-dashboard-mobile-agent-browser.png`.
- PHPUnit penuh: **131 test, 2.824 assertion, 6 skipped**.
- Kontrak design system: **6 test, 85 assertion** lulus.
- Lint `views/Layout/head.blade.php` lulus; favicon lokal merespons HTTP 200.
- Lint PHP/Blade terhadap file berubah: lulus; syntax check JavaScript dan `git diff --check`:
  lulus.

## Known limitations

- Ini adalah acceptance redesign dan smoke regression, bukan UAT bisnis lengkap.
- Payroll final, role/permission dinamis, migration production, kamera/GPS perangkat nyata, dan
  tahap 15/16 tetap pekerjaan terpisah.
- Enam test PHPUnit tetap skipped sesuai kondisi suite yang sudah ada.

## Handoff

Rangkaian 14 selesai. Rekomendasi berikutnya adalah review hasil oleh user lalu tahap UAT/99.
Jangan memulai 15 atau 16 dalam sesi ini.
