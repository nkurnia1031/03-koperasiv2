# TEMP-06 - Integrasi Asset, Katalog, dan Manifest 18B

Status: **planned**

## Tujuan dan hasil wajib

Gabungkan output TEMP-02 sampai TEMP-05 secara serial. Pastikan setiap entry guide yang dipublikasi
memiliki pasangan asset yang benar, `<picture>` memilih mobile/desktop, alt text, dan manifest
checksum. Hapus referensi asset yang tidak ada; jangan membuat placeholder menyesatkan.

## Depends on

`depends_on: [TEMP-02, TEMP-03, TEMP-04, TEMP-05]`

## Graphify

```text
graphify query "GuideCatalog screenshot manifest desktop mobile picture alt text guide render" --budget 2800
```

## Owned paths

- `app/HRD/Modules/Guide/GuideCatalog.php`
- `development/tests/HRD/Guide/GuideCatalogTest.php`
- `development/Rencana/temp/handoff/TEMP-06.md`

Asset directory hanya dibaca untuk integrasi; jangan mengubah PNG hasil worker capture tanpa bukti
koordinat/source yang baru.

## Acceptance dan verifikasi

- Semua asset yang dirujuk ada, dimensinya benar, dan checksum cocok.
- Guide tanpa asset tetap memiliki teks yang jujur dan status belum tersedia.
- PHPUnit Guide, `php -l`, route HTML, dan pemeriksaan `<picture>` lulus.
- Handoff mencantumkan daftar guide ready, partial, blocked, dan file owner untuk defect.

