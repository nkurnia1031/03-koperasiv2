# Handoff — Tanda Tangan Surat Kuasa Tidak Tampil

```text
task: surat-kuasa-signature-render
status: DONE
scope: diagnosis dan perbaikan tampilan tanda tangan snapshot pada halaman cetak Admin Surat Kuasa
files_changed:
  - app/SuratKuasaOnlineController.php
  - development/tests/uat/sqlite/surat-kuasa/provision-surat-kuasa-fixture.php
  - development/Rencana/HANDOFF-20261022-SURAT-KUASA-TANDA-TANGAN.md
tests:
  - RED: `npm --prefix development run e2e:sqlite -- tests/uat/sqlite/surat-kuasa/` gagal saat fixture memakai `data:image/svg+xml;charset=utf-8,...`, format yang dipakai normalisasi profil
  - GREEN: perintah yang sama lulus 1 Playwright test; SVG ter-percent-encode termuat (`naturalWidth > 0`) dan PDF A4 sintetis berhasil dibuat
  - PASS PHP lint untuk controller/fixture, `node --check`, dan `git diff --check`
graphify: query `Surat Kuasa approval signature snapshot profile anggota tandaTangan print AdminPrint Member approveCampaign`; update dijalankan setelah perubahan source
browser: DB SQLite sementara dan data sintetis; halaman cetak Admin membaca snapshot SVG, `naturalWidth > 0`, print media/PDF diperiksa; DB Laragon/MySQL tidak dibaca
manual: NOT_RUN
akar_masalah: `approveCampaign()` membaca tanda tangan dari profil anggota dan menyimpannya sebagai `signature_snapshot`; halaman cetak Admin kemudian menolaknya karena format profil adalah `data:image/svg+xml;charset=utf-8,` dengan payload percent-encoded, bukan SVG base64. Controller kini menerima format profil tersebut serta format gambar historis yang dikenal.
batas_bukti: fixture Playwright memasang approval sintetis dengan signature snapshot SVG yang sudah tersimpan. Loop ini menguji renderer yang gagal pada screenshot; ia tidak menjalankan persetujuan baru terhadap DB lokal.
risiko: sumber eksternal diblokir; controller hanya menerima data URI gambar yang dikenal atau path lokal. SVG dipakai pada `<img src>` dan atributnya di-escape oleh Blade. Tidak ada data anggota nyata yang dibaca.
next: reload halaman cetak untuk persetujuan yang memiliki snapshot SVG; tidak perlu migrasi data
agy: not used — temporary direct-execution policy
```
