# TEMP-00 - Inventaris Capture dan Kontrak Output

Status: **selesai (15 Agustus 2026)**

## Tujuan dan hasil wajib

Buat `development/Rencana/temp/18B-CAPTURE-MANIFEST.md` yang berisi daftar guide yang benar-benar dapat
dibuka, bukan sekadar daftar keinginan dari `CONTENT-CATALOG.md`.

Setiap baris wajib memuat: `guide_id`, route HTML, role/session, state demo, viewport, target
visual, output directory, sanitasi, dan status `ready`/`blocked`.

Target visual dan selector hanya boleh ditulis sebagai `ready` jika ditemukan langsung pada view/
asset source atau dibuktikan melalui DOM snapshot browser. Selector yang hanya ditebak dari nama
tombol tidak sah; tandai `pending-selector` atau `blocked` dan tulis file/bukti yang masih
dibutuhkan.

## Depends on

`depends_on: [18A, 18B-STANDAR-OPERASIONAL-CAPTURE]`

## Graphify

```text
graphify query "GuideCatalog published guide route demo state screenshot inventory" --budget 2400
```

## Owned paths

- `development/Rencana/temp/18B-CAPTURE-MANIFEST.md`
- `development/Rencana/temp/handoff/TEMP-00.md`

Boleh membaca katalog dan source terkait. Dilarang mengubah `app/`, `views/`, asset publik,
route, database, atau test.

## Acceptance dan verifikasi

- Manifest memisahkan guide published dari target yang belum memiliki route.
- Tidak ada route atau state demo yang ditebak.
- Tidak ada selector CSS/target visual yang diklaim siap tanpa bukti source atau DOM.
- Ada minimal satu target `ready` selain Absensi bila memang tersedia; jika tidak, tulis blocker
  nyata dan alasan teknisnya.
- Handoff menyebut task berikutnya dan output yang harus dibuat.
