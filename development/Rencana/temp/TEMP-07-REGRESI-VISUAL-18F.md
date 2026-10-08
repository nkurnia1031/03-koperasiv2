# TEMP-07 - Regresi Visual Guide yang Dipublikasikan

Status: **planned**

## Tujuan dan hasil wajib

Uji hanya guide yang benar-benar dipublikasikan setelah TEMP-06. Buktikan halaman index/detail,
mobile/desktop image switching, navigasi, alt text, status demo, dan alur kembali ke aplikasi.

## Depends on

`depends_on: [TEMP-06]`

## Graphify dan browser

```text
graphify query "guide visual regression desktop mobile picture navigation status demo route" --budget 3000
```

Gunakan session terpisah `kjppt-temp-18f-regression` dengan `agent-browser`; Playwright hanya
menjadi assertion tambahan.

## Owned paths

- `development/tests/browser/guide.spec.js` atau test regresi guide yang sudah dimiliki 18F
- `development/Rencana/temp/handoff/TEMP-07.md`
- evidence di luar repository atau `development/test-results/temp/18f-regression/`

Dilarang memperbaiki source milik 18B/18C/18D secara langsung. Defect dikembalikan kepada owner
task terkait.

## Acceptance dan verifikasi

- Viewport `1440x900`, `1024x768`, `390x844`, dan `360x800` diperiksa.
- Tidak ada overflow, broken image, anotasi meleset, console error, JSON pada halaman HTML, atau
  istilah teknis pada copy pengguna.
- Kondisi gambar gagal, route tidak tersedia, dan status belum siap memiliki pesan yang jujur.
- Handoff menetapkan `GO` atau `NO-GO` untuk 17F.
