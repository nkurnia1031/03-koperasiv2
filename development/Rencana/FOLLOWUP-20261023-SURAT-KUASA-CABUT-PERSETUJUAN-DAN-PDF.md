# Follow-up Surat Kuasa: Cabut Persetujuan dan Unduh PDF

```text
status: approved; number decision clarified 2026-10-23
date: 2026-10-23
parent: GitHub issue #19
```

## Latar belakang

Sebelum alur multi-rapat, halaman lama menyediakan hapus per anggota, hapus massal,
cetak surat, dan ekspor XLSX. Tidak ditemukan aksi `Reset` terpisah. Setelah perubahan
multi-rapat, Admin sekarang dapat membuka daftar anggota yang menyetujui campaign dan
mencetak surat dari snapshot persetujuan, tetapi belum dapat mencabut persetujuan per
anggota atau mengunduh surat sebagai PDF langsung.

Keputusan ini adalah follow-up terhadap parent #19. Parent tetap terbuka dan tidak diubah.

## Design read

- Pengguna utama adalah Admin yang memeriksa daftar persetujuan per campaign dan sesekali
  perlu membetulkan status atau mengambil satu surat.
- Daftar adalah tabel operasional padat. Aksi tiap anggota berada pada barisnya; pencabutan
  harus menjelaskan konsekuensinya dan meminta alasan. Unduhan surat tersedia sebagai aksi
  langsung di sebelah pratinjau/cetak yang sudah ada.
- Pertahankan komponen Bootstrap, pola tabel, endpoint JSON, dan izin pusat yang sudah ada.
  Teks aksi harus membedakan `Cabut persetujuan` dari arsip campaign dan hapus campaign.
- Konfirmasi pencabutan harus dapat digunakan dengan keyboard, menampilkan field alasan,
  validasi dekat field, state proses, dan hasil yang tersimpan.

## Keputusan yang disetujui

### Pencabutan / reset per anggota

- Reset berarti mencabut persetujuan aktif untuk satu anggota pada satu campaign. Teks UI
  menjelaskan bahwa anggota kembali berstatus perlu menyetujui.
- Alasan wajib diisi. Simpan alasan, Admin pelaku, dan waktu pencabutan dalam jejak audit.
- Jangan menghapus atau menimpa rekaman persetujuan lama, timestamp, nomor, snapshot isi
  surat, data anggota, atau snapshot tanda tangan. Simpan approval event dan snapshot lama
  sebagai versi riwayat yang berbeda.
- Setelah pencabutan, nomor lama tidak tampil lagi di daftar persetujuan aktif; event dan
  bukti lama tetap tersedia pada riwayat/audit. Slot nomor yang dilepas boleh dialokasikan
  kembali hanya selama bulan dan tahun penerbitannya masih berjalan (`MM/YYYY` yang sama),
  termasuk kepada anggota atau campaign berbeda. Dalam bulan itu allocator menggunakan
  slot terlepas dengan serial terkecil terlebih dahulu. Riwayat boleh memuat beberapa event
  dengan nomor yang sama, tetapi hanya satu event aktif yang boleh memiliki nomor lengkap itu.
- Pemakaian ulang slot hanya berlaku selama `MM/YYYY` nomor yang dilepas masih berjalan.
  Saat bulan berganti, alokasi melanjutkan serial tahunan berikutnya dengan segmen
  `MM/YYYY` baru, sehingga nomor lengkapnya berbeda. Serial reset setiap Januari.
- Anggota kembali berstatus pending bila campaign masih aktif. Progress campaign menghitung
  hanya persetujuan yang masih aktif.
- Jika persetujuan baru terjadi dalam `MM/YYYY` yang sama dengan nomor yang dilepas, buat
  approval event dan snapshot baru lalu gunakan kembali slot terlepas dengan serial terkecil,
  baik untuk anggota yang sama maupun anggota/campaign berbeda. Jika tidak ada slot yang
  memenuhi syarat, alokasikan serial tahunan berikutnya. Setelah periodenya berganti,
  gunakan segmen `MM/YYYY` baru dan lanjutkan high-water mark urutan tahunan; nomor lengkap
  otomatis berbeda. Alokasi tetap atomik.
- Riwayat harus membedakan event persetujuan lama dan baru melalui ID/timestamp/status event,
  dan hanya satu event persetujuan aktif per pasangan anggota+campaign.
- Perubahan status dan audit bersifat atomik. Role yang tidak mempunyai izin manage tidak
  boleh mencabut persetujuan. Endpoint mempertahankan method, CSRF, dan middleware pusat.
- Jangan menyediakan hapus permanen maupun reset/hapus massal atas bukti persetujuan.

### Unduh PDF per anggota

- Sediakan unduhan langsung PDF untuk tiap persetujuan anggota di daftar Admin. Aksi `Cetak`
  dari roster membuka preview dalam modal di halaman yang sama, bukan tab/jendela baru. Modal
  menampilkan surat dari snapshot persetujuan dan menyediakan aksi untuk mencetaknya.
- Pada viewport mobile, modal memenuhi hampir seluruh layar dengan gutter kecil sekitar 8 px.
  Lembar surat otomatis diperkecil secara proporsional agar lebarnya pas di area preview,
  mempertahankan rasio kertas, tanpa overflow horizontal. Bila konten lebih tinggi dari layar,
  pengguna dapat menggulir isi preview sementara kontrol modal tetap dapat dijangkau. Skala
  tampilan modal tidak mengubah ukuran atau isi file PDF unduhan.
- PDF unduhan memakai nomor dan snapshot event persetujuan aktif. Jika nomor dari event yang
  dicabut dipakai lagi dalam `MM/YYYY` yang sama, PDF memakai snapshot event aktif terbaru;
  event lama tetap tersimpan dan dapat dibedakan di riwayat walaupun nomor lengkapnya sama.
- Buat file server-side menggunakan PhpOffice PHPWord dengan renderer DomPDF.
  `phpoffice/phpword` dan `dompdf/dompdf` belum ada di lock file; penambahan dependency
  harus memperbarui `composer.json` dan `composer.lock` dengan versi kompatibel pada
  implementasi.
- Isi PDF hanya dari snapshot persetujuan: nomor, waktu, identitas anggota, alamat, isi
  surat, kop, dan gambar tanda tangan. Perubahan profil atau campaign setelah persetujuan
  tidak boleh mengubah unduhan lama.
- Kirim `application/pdf` dengan `Content-Disposition: attachment` dan nama file yang aman
  berdasarkan nomor surat/anggota. Jangan memasukkan data yang belum ada pada snapshot.
- Endpoint menggunakan izin pusat `coop.proxy.manage`, memvalidasi ID persetujuan, dan tidak
  membocorkan detail pada role tanpa izin. Snapshot yang tidak lengkap tetap dapat ditampilkan
  sebagai pratinjau dan PDF parsial; bagian yang tidak tersedia dibiarkan kosong. Data profil
  anggota atau campaign terkini tidak boleh dipakai untuk mengisi bagian snapshot yang hilang.
  ID persetujuan yang tidak ditemukan tetap menghasilkan respons aman yang dapat dipahami.
- Cakupan unduhan yang disetujui adalah PDF per anggota. Ekspor massal dan XLSX lama tidak
  termasuk dalam dua tiket ini.

## Tiket dan urutan

1. **Cabut persetujuan per anggota dengan audit** — di bawah #19, tanpa blocker. Mencakup
   service/state transition, alasan dan audit, daftar Admin, progress, PHPUnit, dan Playwright.
2. **Unduh PDF surat per anggota** — di bawah #19, blocked by tiket 1. Mencakup PHPWord dan
   DomPDF, endpoint unduh dari snapshot, tombol Admin, PHPUnit, dan Playwright.

Tiket dijalankan serial karena keduanya menyentuh roster Admin, controller, dan rute surat
kuasa yang sama. Ini tidak membuka ulang atau mengubah status tiket lama #21–#23.

## Tiket terbit

- [#42 Cabut persetujuan anggota dengan audit](https://github.com/nkurnia1031/03-koperasiv2/issues/42) — child #19, `enhancement`, `ready-for-agent`, tanpa blocker.
- [#43 Unduh PDF per anggota dari snapshot persetujuan](https://github.com/nkurnia1031/03-koperasiv2/issues/43) — child #19, `enhancement`, `ready-for-agent`, native `blocked by #42`.
- Keputusan final nomor dan batas periode: [klarifikasi pada #19](https://github.com/nkurnia1031/03-koperasiv2/issues/19#issuecomment-6364540911); [klarifikasi implementasi #42](https://github.com/nkurnia1031/03-koperasiv2/issues/42#issuecomment-6364545117). Body #42 dan #43 sudah diselaraskan.

## Verifikasi yang disetujui

### PHPUnit dengan data sintetis

- Pencabutan memerlukan alasan yang valid dan menyimpan pelaku serta waktu.
- Status persetujuan aktif dan progress turun; anggota kembali pending.
- Bukti dan snapshot persetujuan lama tidak berubah atau hilang; nomor lama hilang dari daftar
  aktif tetapi tetap di riwayat.
- Persetujuan baru dalam bulan/tahun nomor yang dilepas menggunakan kembali slot dengan
  serial terkecil, termasuk untuk anggota/campaign berbeda; hanya satu event aktif per nomor.
- Setelah pergantian bulan, approval memakai segmen `MM/YYYY` baru dan serial tahunan
  berikutnya; pastikan nomor lengkap berubah secara alami. Perilaku tetap benar pada reset
  Januari dan untuk persetujuan bersamaan.
- PDF dibangun dari snapshot meski data profil/campaign sumber berubah, dan respons
  mencantumkan status, MIME, disposition, serta isi PDF yang valid.

### Playwright deterministik

- Admin mencabut satu persetujuan dari roster; alasan kosong ditolak, alasan valid tersimpan,
  progress/status/riwayat benar sesudah refresh, dan anggota tampak pending.
- Anggota menyetujui kembali pada `MM/YYYY` yang sama; nomor yang dilepas kembali aktif dengan
  event persetujuan baru, sementara event pencabutan/persetujuan lama tetap terlihat di riwayat.
- Role tanpa izin ditolak oleh endpoint pencabutan dan PDF.
- Admin mengunduh satu PDF; Playwright memeriksa status, `application/pdf`, nama unduhan,
  file tidak kosong/berawalan signature PDF, lalu memastikan surat tetap berasal dari snapshot.
- Dari roster Admin, aksi `Cetak` membuka modal preview di halaman yang sama; URL dan jumlah tab
  tidak berubah, nomor/snapshot aktif terlihat, dan modal dapat ditutup tanpa kehilangan roster.
- Pada viewport mobile (mis. 390×844), modal hampir memenuhi viewport dengan gutter kecil, lembar
  menyusut proporsional agar pas pada lebar preview, tanpa overflow horizontal; kontrol modal
  tetap dapat dijangkau. Skala preview tidak mengubah ukuran halaman unduhan PDF.

### UAT manual

- Belum diperlukan. Hanya buat issue manual per skenario jika hasil Playwright menyisakan
  pertanyaan kontekstual; minta izin eksplisit untuk issue itu sebelum menjalankan tes.

## Sumber

- Parent/spec dan keputusan alur multi-rapat: issue #19 serta
  `development/Rencana/URGENT-20261015-KARYAWAN-COMPACT-DAN-SURAT-KUASA-MULTIRAPAT.md`.
- Hasil daftar persetujuan dan cetak snapshot Admin:
  `development/Rencana/HANDOFF-20261022-SURAT-KUASA-ADMIN-DAFTAR-PERSETUJUAN-CETAK.md`.
- PHPWord membutuhkan renderer PDF eksternal; implementasi memilih DomPDF:
  https://phpoffice.github.io/PHPWord/usage/writers.html

## Handoff

```text
task: #42 Surat Kuasa approval revocation
status: DONE
scope: pencabutan per anggota dengan alasan/audit atomik, riwayat persetujuan lama dan ulang, roster/progress aktif, serta penggunaan ulang slot hanya pada MM/YYYY yang sama
files_changed: [app/Cooperative/SuratKuasa/SuratKuasaService.php, app/SuratKuasaOnlineController.php, db/migrations/20261023010000_surat_kuasa_approval_revocation.php, router/cooperative-public-routes.php, views/Pages/SuratKuasaOnline/Admin.blade.php, development/tests/Cooperative/SuratKuasaRevocationTest.php, development/tests/Cooperative/SuratKuasaFoundationDatabaseTest.php, development/tests/uat/sqlite/surat-kuasa/, development/Rencana/FOLLOWUP-20261023-SURAT-KUASA-CABUT-PERSETUJUAN-DAN-PDF.md]
diff_stat: task hunks share previously dirty Surat Kuasa files with #22/#23 work, so a clean task-only aggregate stat is not available
tests: PASS `vendor/bin/phpunit development/tests/Cooperative/SuratKuasaRevocationTest.php` (5 tests, 63 assertions); PASS `vendor/bin/phpunit development/tests/Cooperative/SuratKuasaFoundationDatabaseTest.php` against a dedicated disposable MySQL 5.7.24 server/database (11 tests, 84 assertions, including migration/backfill and concurrent numbering); PASS `vendor/bin/phpunit development/tests/Router/AuthorizationMiddlewareTest.php` (10 tests, 28 assertions); PASS isolated SQLite Playwright revocation/reapproval journey (1 test); PASS PHP lint, `node --check`, and `git diff --check`
graphify: PASS task query; PASS `graphify update .` after code changes (11,572 nodes, 20,813 edges, 841 communities)
browser: PASS. Disposable SQLite fixture created with 18 synthetic actors and a runtime-derived month/year; Admin POST revoke returned 200 JSON, roster/progress updated from 4/5 to 3/5, released number left active roster, and reason/history persisted after reload. Same member returned to pending, reapproved with profile signature, and received the released number in the same period. Admin then saw two distinct history entries for that number: original event ID `approval-91001` marked `Dicabut`, and the new event marked `Aktif`; the approval event no longer displays the unrelated campaign fallback message. A member-role revoke attempt returned 403. Existing print snapshot route remained covered. No development or production DB was used.
manual: NOT_RUN; deterministic Playwright answered the ticket's Admin/member journey, so no manual issue was needed
risiko: MySQL migration/integration verification used a disposable local instance and a dedicated temporary schema; no shared development or production database was touched. A pre-existing unrelated modification to tracked `jum.json` is local cache data and must stay outside this task/any commit.
keputusan: pencabutan memerlukan alasan, actor/time; transition and audit are atomic; approval history distinguishes each approval row by ID/time/current status; number may be reused only within the exact MM/YYYY period, lowest released serial first across members/campaigns; a new month uses a new suffix and the annual sequence continues; serial resets in January. At this handoff, #43 had not started and was blocked by #42.
next: At this handoff, finish #42 acceptance before beginning #43. No manual UAT was needed for #42.
agy: not used — temporary direct-execution policy
```

## Handoff terbaru — #43

```text
task: #43 Surat Kuasa PDF per anggota dari snapshot persetujuan
status: DONE
scope: PDF aktif per persetujuan memakai snapshot surat, identitas/alamat anggota, kop, nomor, waktu, dan tanda tangan; endpoint central authorization; preview cetak modal satu halaman dengan skala mobile dan fokus keyboard
files_changed: [composer.json, composer.lock, app/Cooperative/SuratKuasa/SuratKuasaService.php, app/Cooperative/SuratKuasa/SuratKuasaApprovalSnapshotValidator.php, app/Cooperative/SuratKuasa/SuratKuasaLetterheadSnapshotStore.php, app/Cooperative/SuratKuasa/SuratKuasaSnapshotImage.php, app/Cooperative/SuratKuasa/SuratKuasaPdfService.php, app/SuratKuasaOnlineController.php, db/migrations/20261024010000_surat_kuasa_letterhead_snapshots.php, router/cooperative-public-routes.php, views/Pages/SuratKuasaOnline/Admin.blade.php, views/Pages/SuratKuasaOnline/AdminPrint.blade.php, development/tests/Cooperative/SuratKuasaPdfTest.php, development/tests/Cooperative/SuratKuasaFoundationDatabaseTest.php, development/tests/uat/sqlite/surat-kuasa/]
diff_stat: perubahan #43 berbagi beberapa file PHP, route, Admin view, dan foundation test dengan #22/#23/#42; status awal worktree tetap dirty dan tidak ada commit
tests: PASS `vendor/bin/phpunit development/tests/Cooperative/SuratKuasaPdfTest.php` (6 tests, 22 assertions); PASS `vendor/bin/phpunit development/tests/Cooperative/SuratKuasaRevocationTest.php` (5 tests, 63 assertions); PASS `vendor/bin/phpunit development/tests/Cooperative/SuratKuasaFoundationDatabaseTest.php` pada MySQL 5.7.24 dengan schema disposable `kjppt_surat_kuasa_multirapat_test_20261015` (13 tests, 101 assertions, termasuk migration letterhead/backfill); PASS `vendor/bin/phpunit development/tests/Router/AuthorizationMiddlewareTest.php` (10 tests, 28 assertions); PASS isolated SQLite Playwright (1 test) untuk download PDF dan snapshot, role denial, modal URL/tab, keyboard/focus, viewport 390x844, A4 MediaBox 595.280 × 841.890; PASS PHP/JS lint, `composer validate`, `composer audit` (tanpa vulnerability advisory; `tightenco/collect` dilaporkan abandoned), dan `git diff --check`
graphify: PASS task query; PASS `graphify update .` (11,626 nodes, 20,944 edges, 826 communities)
review: Standards — tidak ada temuan yang tersisa; fokus modal dan pemulihan fokus ditambahkan, validasi snapshot anggota dipusatkan. Spec — semua kriteria #43 yang teruji terpenuhi. Riwayat Git menunjukkan migrasi menggunakan kop dan aset committed yang sama dengan flow legacy sebelum approval 2026; Git tidak dapat membuktikan file server tidak pernah diganti di luar repo.
browser: PASS. Fixture SQLite terisolasi berisi aktor sintetis. Download membalas 200 `application/pdf` dengan disposition/filename aman, signature `%PDF-`, data snapshot, dan MediaBox A4. Preview dibuka dari roster dalam iframe modal, parent URL dan tab count tetap, tombol cetak memanggil print iframe, fokus masuk ke modal, navigasi Tab mencapai tombol modal dan fokus kembali ke pemicu saat ditutup. Pada 390x844 modal memiliki gutter 8 px dan lembar skala proporsional tanpa overflow horizontal; endpoint PDF tetap A4. Anggota non-admin ditolak. Tidak menggunakan DB development atau production.
manual: NOT_RUN; Playwright menjawab skenario yang disetujui, tidak ada pertanyaan spesifik tersisa yang memerlukan UAT manual
risiko: migration snapshot kop bersifat forward-only untuk mempertahankan aset historis; backfill merekam shared header/assets di repository. Perubahan file production di luar Git tidak dapat diverifikasi. `jum.json` adalah perubahan lokal unrelated dan tidak termasuk scope/commit.
keputusan: hanya approval aktif yang dapat dicetak/diunduh; field snapshot yang kosong ditampilkan kosong; preview tidak memengaruhi PDF server A4; tombol Cetak memakai modal sehalaman; no manual UAT required.
next: #43 selesai dan issue ditutup setelah bukti diverifikasi; parent #19 tetap terbuka. Tidak ada commit dibuat.
agy: not used — temporary direct-execution policy
```

### Follow-up client request — 2026-10-24

Snapshot approval lama yang tidak lengkap tetap dapat dicetak/diunduh. Isi surat, identitas,
tanda tangan, dan kop hanya diambil dari snapshot masing-masing. Bagian yang memang tidak
tersimpan dibiarkan kosong; tidak ada fallback ke campaign/profil saat ini.

Format A4 dikunci sebagai berikut: nama koperasi Times New Roman 24 pt; logo 83 px
(sekitar 0.86 in); alamat dan website/email pada baris terpisah memakai Arial Narrow 10 pt;
seluruh konten surat—judul surat, nomor, isi, identitas, dan blok tanda tangan—memakai
Arial pada preview dan PDF. Print preview tetap menskalakan lembar di layar; file PDF
tetap ukuran A4.

```text
task: #43 follow-up format cetak dan snapshot legacy
status: DONE
scope: toleransi snapshot lama khusus legacy dan konsistensi tipografi kop/isi pada preview serta PDF
files_changed: [app/Cooperative/SuratKuasa/SuratKuasaService.php, app/Cooperative/SuratKuasa/SuratKuasaPdfService.php, app/Cooperative/SuratKuasa/SuratKuasaLetterheadSnapshotStore.php, app/Cooperative/SuratKuasa/SuratKuasaApprovalSnapshotValidator.php, views/Pages/SuratKuasaOnline/AdminPrint.blade.php, development/tests/Cooperative/SuratKuasaPdfTest.php, development/tests/uat/sqlite/surat-kuasa/surat-kuasa-admin-approvals.spec.js]
tests: PASS `vendor/bin/phpunit development/tests/Cooperative/SuratKuasaPdfTest.php` (8 tests, 34 assertions); PASS isolated SQLite Playwright `surat-kuasa-admin-approvals.spec.js` (1 test); PASS PHP lint, `node --check`, and `git diff --check`
graphify: query PASS; `graphify update .` PASS (11,632 nodes, 20,959 edges, 857 communities)
browser: PASS deterministic Playwright. It verified A4 preview/modal and download path, 83px logo, 24pt cooperative heading, separate address/website lines, Arial Narrow 10pt address, and Arial computed font for letter content, identity, and signature. No production/development database used.
review: Spec review found the preview inherited Times New Roman; fixed by restricting that font to cooperative name. Standards review found no documented policy violation. A later client clarification removed the live-data fallback for missing legacy fields.
risiko: Missing historical snapshot values remain blank, as requested. This avoids changing historical printouts when current campaign/member data changes. `jum.json` and other unrelated dirty files were not touched.
manual: NOT_RUN; Playwright covered the agreed deterministic scenario, no human-only question remains
agy: not used — temporary direct-execution policy
next: follow-up evidence recorded on GitHub issue #43; no commit requested or made.
```

### Follow-up client report — 2026-10-24

Chrome print layout now uses an A4-friendly 180 mm sheet width with unbounded content flow,
visible overflow, and page-break protection for the letterhead, identity table, and signature.
No `@page size/margin` rule was added so Chrome retains its paper and margin controls.

Snapshot availability no longer blocks preview or PDF output. An existing approval renders
the stored fields as available; missing title/body/identity/header/signature parts remain
blank, and invalid/missing images are omitted. The only render guard is a valid approval ID.

```text
task: #43 follow-up Chrome print clipping and partial snapshots
status: DONE
scope: Chrome A4 print flow and preview/download of incomplete approval snapshots
files_changed: [app/Cooperative/SuratKuasa/SuratKuasaApprovalSnapshotValidator.php, app/Cooperative/SuratKuasa/SuratKuasaService.php, app/Cooperative/SuratKuasa/SuratKuasaSnapshotImage.php, app/Cooperative/SuratKuasa/SuratKuasaPdfService.php, app/SuratKuasaOnlineController.php, views/Pages/SuratKuasaOnline/AdminPrint.blade.php, development/tests/Cooperative/SuratKuasaPdfTest.php, development/tests/uat/sqlite/surat-kuasa/provision-surat-kuasa-fixture.php, development/tests/uat/sqlite/surat-kuasa/surat-kuasa-admin-approvals.spec.js]
tests: PASS PHPUnit (7 tests, 37 assertions); PASS isolated SQLite Playwright (1 test); PASS PHP/JS syntax checks and `git diff --check`
graphify: query PASS; `graphify update .` PASS (11,633 nodes, 20,957 edges, 868 communities)
browser: PASS. Chromium's native PDF generation produced one A4 page for the normal approval; the test also loaded an approval with empty document/member/header/signature snapshots, confirmed the preview returned 200 without the incomplete-snapshot alert, and downloaded a valid PDF. Fixture data is synthetic and disposable.
manual: NOT_RUN; deterministic Playwright covers the report; no manual issue or permission was needed
risiko: This verifies Chromium's print renderer using Playwright, not the user's physical printer or native print-dialog settings. Missing snapshot values remain blank by request. No development/production database was used.
agy: not used — temporary direct-execution policy
next: follow-up evidence recorded in issue #43; no commit requested or made.
```

### Follow-up client report - 2026-10-24: download PDF visual mismatch

The client supplied a Chrome-print PDF and a server-download PDF for the same approval. The
download looked different: body text fell back to Times, tables gained full cell borders, and
the cooperative heading's stored line break was flattened. Issue #43 had been closed, so it was
reopened to continue this same acceptance scope.

The local comparison reproduced the report. The Chrome PDF used Times New Roman 24 pt for the
cooperative heading, Arial Narrow 10 pt for the letterhead, Arial 18/11/12 pt for the letter,
and a single A4 page. The old download used Times throughout most content and rendered borders
around the tables. The cause was two independent layouts: Chrome used `AdminPrint.blade.php`,
while the download used PHPWord's HTML writer, whose output DomPDF interpreted with different
font fallbacks, paragraph defaults, and table borders.

This implementation pass adds DomPDF compatibility styles to the PHPWord output, maps Arial
families to DomPDF's built-in Helvetica fallback, preserves the cooperative name's explicit line
breaks, removes default table grids while retaining the address rules, and aligns letter font
sizes and spacing with the Chrome template. PHPWord and DomPDF remain in the generation path;
the PDF is A4 and still uses the saved approval snapshot.

```text
task: #43 follow-up download/print visual parity
status: PARTIAL — implementation and unit tests complete; waiting for user feedback before review
scope: only app/Cooperative/SuratKuasa/SuratKuasaPdfService.php and its PDF unit regression, plus this handoff; issue #43 reopened
files_changed: [app/Cooperative/SuratKuasa/SuratKuasaPdfService.php, development/tests/Cooperative/SuratKuasaPdfTest.php, development/Rencana/FOLLOWUP-20261023-SURAT-KUASA-CABUT-PERSETUJUAN-DAN-PDF.md]
diff_stat: SuratKuasaPdfService.php was already untracked at task start; scoped changes are the renderer style normalization and the new font regression test; no commit
tests: RED then PASS `vendor/bin/phpunit development/tests/Cooperative/SuratKuasaPdfTest.php --filter testDownloadedPdfUsesPrintSansSerifForLetterContent`; PASS full `vendor/bin/phpunit development/tests/Cooperative/SuratKuasaPdfTest.php` (8 tests, 39 assertions)
graphify: PASS task query and dependency path; PASS `graphify update .` (11,637 nodes, 20,964 edges, 858 communities)
browser: NOT_RUN; no Playwright E2E or manual UAT in this implementation stage
visual: a synthetic snapshot rendered as one A4 page; heading line break, sans-serif body, borderless identity rows, and separate address rules visually match the Chrome-print layout. The client-provided download artifact was not overwritten.
risiko: DomPDF maps Arial/Arial Narrow to its built-in Helvetica fallback; this is visually close but is not the same embedded font as Chrome's Arial/Arial Narrow. The generated PDF still uses the approval snapshot and A4 page size.
keputusan: keep PHPWord + DomPDF per #43; no live profile/campaign fallback; no manual test run
next: wait for user feedback; after release, review against #43/spec, then consider optional Playwright PDF comparison
agy: not used — temporary direct-execution policy
```

### Client feedback — right align and enlarge the signature block — 2026-10-24

**Ticket/run instructions:** [#43 Unduh PDF per anggota dari snapshot persetujuan](https://github.com/nkurnia1031/03-koperasiv2/issues/43); clarification recorded in [issue comment](https://github.com/nkurnia1031/03-koperasiv2/issues/43#issuecomment-6383854368).

**Design read:** Anggota membaca atau mencetak surat sebagai bukti persetujuan. Tanggal,
tanda tangan, dan nama harus membentuk satu blok di sisi kanan halaman seperti preview
`AdminPrint`. Preview memakai blok 18rem di margin kanan dan gambar 13rem × 5rem. PDF
mengikuti batas ukuran tersebut dengan menjaga rasio gambar. Margin A4 dan tipografi yang
telah disepakati tetap.

**Goal:** Geser blok tanda tangan PDF ke kanan, perbesar sesuai area preview, dan samakan
garis nama dengan preview.

**Owned paths:** `app/Cooperative/SuratKuasa/SuratKuasaPdfService.php`,
`development/tests/Cooperative/SuratKuasaPdfTest.php`, dan handoff ini.

**Forbidden paths:** Perubahan worktree sebelumnya di luar ketiga path tersebut; khususnya
controller, migration, preview, dependencies, fixtures, `jum.json`, dan output pengguna.

**Acceptance:** Blok selebar 216 pt dan rata kanan; tanggal, gambar, dan nama berada di tengah
blok; garis nama selebar blok. Raster dan SVG dibatasi ke area 156 × 60 pt tanpa distorsi.
PDF tetap A4 dan berasal dari snapshot persetujuan.

**Verification scope:** PHPUnit PDF; PHP lint; `git diff --check`; PDF sintetis sementara.
Tidak memakai database/browser dan tidak menjalankan UAT manual.

```text
task: #43 follow-up posisi dan ukuran tanda tangan PDF
status: PARTIAL — implementasi dan unit test selesai; menunggu masukan pengguna sebelum review
files_changed: [app/Cooperative/SuratKuasa/SuratKuasaPdfService.php, development/tests/Cooperative/SuratKuasaPdfTest.php, development/Rencana/FOLLOWUP-20261023-SURAT-KUASA-CABUT-PERSETUJUAN-DAN-PDF.md]
diff_stat: service, test, dan handoff sudah untracked sebelum task; task-only diff terhadap HEAD tidak tersedia
tests: PASS `vendor/bin/phpunit development/tests/Cooperative/SuratKuasaPdfTest.php` (11 tests, 45 assertions); PASS PHP lint kedua file PHP; PASS `git diff --check` (peringatan LF/CRLF hanya pada file tracked dirty lain)
graphify: PASS query khusus signature PDF; PASS `graphify update .` (11,644 nodes, 20,983 edges, 843 communities)
visual: PASS PDF sintetis A4 (595.3 × 841.9 pt). Raster persegi dan SVG berada proporsional di tengah blok kanan; tanggal dan nama juga di tengah; garis selebar blok. Artefak pemeriksaan pertama di `%TEMP%` sudah dihapus. File `development/output/` dan PDF client tidak diubah.
database: NOT_USED; browser/e2e: NOT_RUN; manual: NOT_RUN
risiko: font fallback Arial ke Helvetica yang dicatat pada follow-up sebelumnya tetap berlaku; tidak ada perubahan data atau layout preview.
keputusan: gunakan geometri preview 18rem dan area gambar 13rem × 5rem dengan rasio sumber dipertahankan.
next: menunggu masukan pengguna; review #43 setelah gerbang masukan dilepas; E2E opsional setelah review.
agy: not used — temporary direct-execution policy
```

### Client feedback — legacy SVG signature remains too small in downloaded PDF — 2026-10-24

**Ticket:** #43. Feedback: the signature still occupies only a small part of its expected
area. Older saved SVGs can have a large canvas around the actual stroke. The client suggested
normalizing the signature in PHP and converting it to PNG if SVG handling limits the PDF.

**Implementation:** At PDF render time, PHP now measures supported path geometry in a sanitized
SVG, crops its unused canvas, and applies the preview's 2.8:1 aspect ratio and 8% padding.
The transformed copy remains vector SVG for sharp printing; the saved approval snapshot is not
modified. SVG transforms, arc paths, and unsupported shape types keep their original viewport
so the renderer does not crop their stroke incorrectly.

**PNG decision:** GD is available locally, but no SVG rasterizer (Imagick, librsvg, or an
equivalent CLI) is installed. A handwritten path-to-PNG renderer would risk changing signature
geometry, so this fix normalizes the SVG viewport and leaves the vector intact without adding a
runtime dependency.

```text
task: #43 follow-up normalize legacy SVG signature for PDF
status: PARTIAL — implementation and unit tests complete; waiting for user feedback before review
scope: PDF-only copy of the approval signature; no database, browser, preview, or output-file changes
files_changed: [app/Cooperative/SuratKuasa/SuratKuasaPdfService.php, app/Cooperative/SuratKuasa/SuratKuasaSnapshotImage.php, development/tests/Cooperative/SuratKuasaPdfTest.php, development/Rencana/FOLLOWUP-20261023-SURAT-KUASA-CABUT-PERSETUJUAN-DAN-PDF.md]
tests: PASS `vendor/bin/phpunit development/tests/Cooperative/SuratKuasaPdfTest.php` (13 tests, 65 assertions); PASS PHP lint for the service, image helper, and test
graphify: PASS task query; PASS `graphify update .` (11,651 nodes, 20,999 edges, 850 communities)
visual: NOT_RUN; PHPUnit verified crop ratio, preview-sized dimensions, unsupported-geometry fallback, and generation from a legacy whitespace-heavy SVG. No client PDF was overwritten.
database: NOT_USED; browser/e2e: NOT_RUN; manual: NOT_RUN
risiko: legacy SVGs that use transforms, arc paths, or non-path geometry retain their original viewport; no PNG raster conversion is available without adding a renderer dependency.
keputusan: normalize the PDF-only SVG viewBox to the preview geometry and preserve vector quality and stored snapshot bytes.
next: wait for user feedback; after release, review #43/spec, then decide whether optional E2E is needed.
agy: not used — temporary direct-execution policy
```

### Client reports signature still small; production reference requested — 2026-10-24

The client reported that the downloaded signature was still small, authorized temporary
read-only use of the production signature, and confirmed that the configured `localhost` database
is production. One active approval matching the member and timestamp in the supplied reference
was read. Only its signature snapshot was used in memory; the generated letter used synthetic
member and letter data. No production data was changed.

```text
task: #43 diagnose and fix small Surat Kuasa PDF signature
status: PARTIAL — implementation and unit tests complete; waiting at user-feedback gate before review
scope: one user-confirmed production signature read in a read-only transaction; rendered with synthetic letter/member fields
files_changed:
  - app/Cooperative/SuratKuasa/SuratKuasaSnapshotImage.php
  - development/tests/Cooperative/SuratKuasaPdfTest.php
  - development/Rencana/FOLLOWUP-20261023-SURAT-KUASA-CABUT-PERSETUJUAN-DAN-PDF.md
tests:
  - RED: scoped PHPUnit failed because SVG intrinsic dimensions did not match the cropped viewBox
  - GREEN: `vendor/bin/phpunit development/tests/Cooperative/SuratKuasaPdfTest.php` — 13 tests, 65 assertions
  - PASS: PHP lint for the changed PHP files; `git diff --check`
  - PASS: generated one-page synthetic A4 PDF and compared rendered vector bounds with PyMuPDF; signature ink grew from 26.7 × 16.1 pt to 79.6 × 48 pt and is centered over the name line
graphify: task queries completed; `graphify update .` passed (11,652 nodes, 21,000 edges, 872 communities)
database: user confirmed localhost is production; one matching active approval was read; no writes
privacy: credentials were not displayed; signature existed only in process memory and a unique TEMP PDF/PNG used for visual diagnosis; temporary artifacts were removed; no signature or screenshot was copied to the repository
browser: NOT_RUN; this was a renderer artifact diagnosis, not app/browser UAT
manual: NOT_RUN; no manual UAT needed for the scoped renderer comparison
root_cause: PDF normalization cropped `viewBox` geometry but left root width/height fixed at 1000×357. Dompdf scaled the cropped vector again. Root width/height now match the normalized viewBox, preserving vector output at the intended physical size.
next: await user feedback; after release, review #43/spec and decide whether optional E2E is needed
agy: not used — temporary direct-execution policy
```

### Release verification for #43 - 2026-10-25

The latest #43 signature geometry changes were reviewed against the ticket/spec, followed by deterministic SQLite Playwright. A later spec review questioned partial PDF output from incomplete legacy snapshots. On 2026-10-25, the user confirmed partial preview/PDF output is allowed: render only saved approval snapshot fields, leave missing fields blank, and never substitute current member or campaign data. AC #4 and this spec reflect that decision. Final standards/spec review found no remaining gaps, and Playwright verified partial PDF output and the missing-approval denial.

```text
task: #43 Surat Kuasa PDF snapshot and print preview
status: DONE - partial snapshot behavior, final review, unit tests, and deterministic E2E verified; commit/push and issue closure pending
scope: per-member PDF from the active approval snapshot, inline print preview, signature normalization, mobile fit, and denied role
tests:
  - PASS `vendor/bin/phpunit development/tests/Cooperative/SuratKuasaPdfTest.php` - 13 tests, 72 assertions; partial snapshot PDF and missing approval lookup covered
  - Prior PASS `vendor/bin/phpunit development/tests/Cooperative/SuratKuasaRevocationTest.php` - 5 tests, 63 assertions
  - PASS `npm --prefix development run e2e:sqlite -- tests/uat/sqlite/surat-kuasa` - 1 test passed; fixture used 19 synthetic actors. Verified PDF response/headers/bytes/A4, saved snapshot, inline print modal, mobile fit, unauthorized denial, partial PDF with missing fields blank/no live-data fallback, and missing approval HTTP 404/no PDF
fixture: disposable per-run SQLite; 19 synthetic accounts; no source rows copied; temporary runtime cleaned after completion
database: no production writes or deployment; MySQL migration integration not run because a dedicated disposable schema was unavailable
browser: deterministic SQLite Playwright 1/1 after the user's partial-PDF decision; no manual browser/UAT
graphify: latest source update passed (11,748 nodes, 21,211 edges, 859 communities)
risiko: deployment and production acceptance remain separate from issue code/test completion
next: commit/push and close #43 and #44 while keeping parent #19 open; OTP reset deployment verification remains a separate pending scope
agy: not used - temporary direct-execution policy
```
