# TEMP-01 - Publikasikan Katalog Guide yang Memiliki Route

Status: **planned**

## Tujuan dan hasil wajib

Perluas katalog/runtime guide hanya untuk alur yang tercatat `ready` pada
`development/Rencana/temp/18B-CAPTURE-MANIFEST.md`. Guide harus muncul di halaman panduan dengan langkah teks,
hasil yang diharapkan, recovery action, dan target screenshot yang akan diisi task capture.

## Depends on

`depends_on: [TEMP-00]`

## Graphify

```text
graphify query "GuideCatalog GuideController published guide route permission detail steps" --budget 2600
```

## Owned paths

- `app/HRD/Modules/Guide/GuideCatalog.php`
- `development/tests/HRD/Guide/GuideCatalogTest.php`
- `development/Rencana/temp/handoff/TEMP-01.md`

Dilarang mengubah endpoint bisnis, permission bisnis, layout, screenshot, annotation script,
database, atau file guide task capture.

## Acceptance dan verifikasi

- Minimal satu entry guide baru benar-benar muncul melalui `HRD-Guide` dan detailnya dapat dibuka,
  atau task BLOCKED dengan route/permission yang hilang dan bukti test.
- Search/category tetap konsisten dan tidak ada duplicate `guide_id`.
- Screenshot boleh kosong pada tahap ini, tetapi view harus menyediakan penjelasan teks tanpa
  membuat placeholder yang seolah-olah asset sudah tersedia.
- Jalankan `php -l`, PHPUnit Guide, smoke HTML, dan `graphify update .`.

