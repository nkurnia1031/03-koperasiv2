# Spec — Panduan Video HRIS Seluruh Halaman V5

Tanggal: 2026-12-09

Status: IMPLEMENTED — 15/15 MP4 selesai; 15/15 HyperFrames checks, ffprobe, dan browser player lulus; 64 langkah / 128 screenshot aktual sudah dibake dan diverifikasi. Menunggu review pengguna. Dua route cetak tanpa pemicu UI yang ditemukan masih menunggu keputusan produk pada issue #111; lihat handoff V5 untuk detail.

Handoff dasar: `HANDOFF-20261209-HRD-GUIDE-VIDEOS-V4.md`

Issue kerja: [#110](https://github.com/nkurnia1031/03-koperasiv2/issues/110), [#111](https://github.com/nkurnia1031/03-koperasiv2/issues/111), [#112](https://github.com/nkurnia1031/03-koperasiv2/issues/112), [#113](https://github.com/nkurnia1031/03-koperasiv2/issues/113). Referensi lama: #97 (screenshot Payroll/Kalender), #102 (panduan Dinas/Reimburse), #100 (parent historis).
Matriks route: `HRD-GUIDE-ROUTE-MAP-V5.md`.

## Tujuan

Lengkapi panduan HRIS agar setiap route HTML HRIS yang operasional punya video panduan dengan UI
aplikasi saat ini. Setiap video dan langkah bergambar menunjukkan cara masuk secara berurutan,
termasuk menu sidebar, tab/tombol pemicu, prasyarat, permission, dan role yang boleh melihat atau
melakukan aksi. Perjelas jalur Pembayaran Reimbursement Dinas agar dapat ditemukan pengguna yang
memiliki izin.

## Audit awal

- `router/hrd-routes.php` memuat 49 route HTML pada workspace HRD.
- `GuideCatalog.php` memuat 10 panduan HRIS dan 4 panduan Koperasi; baru 3 panduan HRIS memiliki
  MP4 (`hrd-overtime`, `hrd-business-trip-reimburse`, `hrd-payroll-workflow`). Tujuh panduan HRIS
  lainnya belum memiliki video.
- Tujuh katalog HRIS memiliki manifest screenshot: Dashboard, Karyawan, Login as, Absensi, Cuti,
  Lembur, dan Perjalanan Dinas. Jumlah awal 31 langkah / 62 varian desktop-mobile.
- Issue #97 masih OPEN dan meminta 9 langkah / 18 varian untuk Payroll dan Kalender Payroll.
- Lima kelompok halaman operasional belum memiliki panduan katalog: Master Data/Organisasi,
  ESS, Reporting, Approval/Notifikasi, dan Akses Role.
- Sebelum perubahan task ini, route Pembayaran Reimbursement (`HRD-BusinessTrip-Reimbursements`)
  belum terdaftar di sidebar; satu-satunya entry-point adalah tautan header di halaman
  `Management Dinas & Settlement` jika pengguna memiliki izin reimbursement.
- Akses baca route pembayaran secara default diberikan kepada `bendahara`, `ketua`, dan `auditor`;
  akses Admin bergantung pada grant aktif. Aksi catat bayar memakai
  `hrd.trip.reimbursement.pay` (default `bendahara`). Jangan menyatakan Admin dapat mencatat
  otomatis hanya dari label role; sebutkan izin yang disyaratkan. Ketua dan Auditor default hanya
  baca. Detail entry-point, alias, dan route cetak tanpa tombol terlihat ada di
  `HRD-GUIDE-ROUTE-MAP-V5.md`.
- Graphify code-only lokal berhasil dibuat: 26.246 node dan 51.354 edge. Ekstraksi melewati
  dokumen/gambar/media; sembilan file SQL tidak dipetakan karena grammar SQL belum terpasang.

## Cakupan implementasi

1. Buat matriks 49 route HTML → halaman/alias → permission/default role → entry-point sidebar,
   tab, tombol, dan guide video. Alias yang menggunakan controller/view sama dicatat sebagai alias
   dan diperlihatkan satu kali.
2. Item navigasi `Pembayaran Reimbursement` telah ditambahkan pada `business-trip/module.php`,
   sesudah Management Dinas, dengan izin baca `hrd.trip.reimbursement.view`. Pertahankan permission
   route dan aksi pembayaran yang ada. Tautan dalam halaman Management tetap menjadi jalur kedua.
3. Tambahkan katalog panduan untuk Master Data/Organisasi, ESS, Reporting, Approval/Notifikasi,
   dan Akses Role agar seluruh route operasional mendapat tujuan guide yang jelas.
4. Tambahkan MP4 untuk 12 katalog HRIS yang belum memiliki video setelah lima guide modul di atas
   ditambahkan. Revisi tiga video V4 agar langkah masuk dan role/permission semua halaman yang
   ditampilkan jelas, terutama Pembayaran Reimbursement.
5. Capture ulang screenshot semua 15 guide: 64 langkah / 128 varian desktop-mobile. Cakupan ini
   termasuk 9 langkah Payroll/Kalender dari issue #97. Semua gambar berasal dari halaman aplikasi
   yang dirender dengan kode terbaru, memakai data sintetis, viewport desktop 1440×900 dan mobile
   390×844, anotasi Pillow baked-in, alt text, manifest, dan SHA-256.
6. Video memakai format V4: HyperFrames 1920×1080 30fps, UI aplikasi aktual sebagai footage,
   VO Bahasa Indonesia `id-ID-GadisNeural` rate `+8%`, captions kata aktif, role-gate stickers,
   serta gerak kamera yang membantu membaca target. Tidak merekam atau menerbitkan data produksi.

## Acceptance criteria

- Semua 49 route HTML HRD tercantum pada matriks navigasi/akses dan dipetakan ke video atau
  dinyatakan sebagai halaman panduan/alias/print yang ditampilkan dalam video modul terkait.
- Setiap halaman fitur yang ditampilkan punya langkah masuk eksplisit dari sidebar atau dari
  halaman sebelumnya; entry-point tersembunyi dan kondisi permission disebutkan.
- Menu Pembayaran Reimbursement tampil hanya bagi pemegang izin baca; tombol `Catat pembayaran`
  tetap tunduk pada izin bayar. Video membedakan role baca-saja dan pencatat pembayaran.
- Semua 15 guide HRIS di katalog memiliki MP4 valid, atau gap yang benar-benar terhalang lingkungan
  tetap diberi status PARTIAL dengan alasan dan langkah pertama untuk melanjutkan.
- Seluruh 128 varian screenshot HRIS berukuran dan ber-checksum sesuai manifest; target anotasi
  benar pada screenshot sumber yang sama; tidak ada data pribadi, kredensial, token, atau data
  payroll produksi.
- Semua proyek video lolos `hyperframes check --json`; snapshot setiap scene dan hasil render
  diperiksa; MP4 H.264 1920×1080 30fps + AAC stereo 48kHz terverifikasi dengan ffprobe.
- `php -l` untuk file PHP yang berubah dan `git diff --check` lulus. Unit/E2E aplikasi tidak
  dijalankan lokal; mengikuti gate GitHub Actions setelah review pengguna.
- Handoff mencatat rute, role, screenshot/source, video, hasil verifikasi, blocker, dan batasan.

## Batasan

- Tidak mengubah schema, formula, workflow, permission route, alur pembayaran, atau gate produksi
  payroll. Satu-satunya perubahan UI aplikasi yang direncanakan adalah entry-point sidebar yang
  menggunakan izin baca route yang telah ada.
- Dilarang memakai mockup/DOM tiruan untuk menggantikan tampilan aplikasi.
- Pengujian payroll tidak boleh dijalankan pada database produksi atau database development
  bersama. Tidak ada aktivasi produksi.
- Semua aset/sumber baru berada di `development/` atau `assets/guides/` sesuai aturan repo.

## Rencana verifikasi yang disetujui oleh permintaan ini

- Cocokkan route dan permission melalui registry saat ini serta Graphify.
- Inspeksi screenshot desktop/mobile aktual untuk setiap langkah.
- Jalankan check/snapshot HyperFrames dan verifikasi codec/durasi/resolusi/loudness berkas.
- Jalankan pemeriksaan statis PHP dan diff; tunggu review pengguna sebelum code review, Playwright,
  commit, push, atau pemeriksaan Actions.

## Catatan lingkungan dan kemajuan

Pada audit awal, file session browser admin, `development/AkunDemo.md`, dan `.env` tidak ada; URL
localhost contoh memberi 404 dan host production tidak boleh dipakai untuk capture. Pengguna memilih
bootstrap lokal dengan aktor/data sintetis. Runtime terisolasi kini tersedia pada
`http://127.0.0.1:8089` dan MariaDB loopback port `33107`, dibuat di luar web root. Raw capture
terkini mencakup 26 route Admin dan 9 route karyawan pada desktop/mobile; reimbursement sudah
dibuktikan per role. Screenshot final Absensi kini mencakup 8 langkah / 16 varian aktual,
beranotasi, dan tercatat SHA-256 di manifest. Raw capture Absensi ready memakai kamera sintetis
dan lokasi loopback `-6.2, 106.8`, tanpa mengirim absensi. Screenshot guide lain dan video belum
diperbarui. Composer autoload lokal gagal karena
`vendor/symfony/deprecation-contracts/function.php` tidak ada; jangan memasang dependency ke vendor
runtime bersama. Salinan staging dan dependensi lokal yang diperlukan sudah disiapkan di luar web
root.

Pengguna memilih **staging non-production** dan mengizinkan bootstrap lokal aktor/data sintetis pada
2026-12-09. URL lokal yang aktif `http://127.0.0.1:8089`; tidak ada alamat staging produksi yang
digunakan. Perbaikan CSRF login belum masuk scope ini dan dicatat terpisah pada issue #114.

Issue #111 mencatat dua route cetak yang terdaftar tetapi tidak punya link pemanggil yang ditemukan:
`HRD-Overtime-Pdf` dan `HRD-BusinessTrip-Verification-PrintSppd`. Jangan membuat langkah klik atau
gambar tombol sebelum diputuskan apakah route internal, perlu ditautkan, atau alias yang dikecualikan.
Langkah berikutnya memakai runtime/sumber sintetis yang sudah disiapkan untuk menyelesaikan capture,
anotasi, katalog guide, dan video. Jangan memakai `.env`, database payroll production, atau
screenshot yang berisi data pribadi.

## Status lanjutan 2026-12-09

- Staging yang dipakai tetap lokal non-produksi pada `127.0.0.1:8089` dengan database sintetis
  terisolasi. Tidak ada production URL, data payroll production, maupun credential di repo.
- Kelima belas guide sekarang memiliki proyek HyperFrames. Seluruh 64 scene/step menggunakan 128
  PNG aktual desktop/mobile; manifest, dimensi, dan SHA-256 diverifikasi (0 error). Payroll kini
  menautkan screenshot Kalender/Payroll di katalog serta menambah langkah Slip Gaji Saya dan Aturan
  PPh21; dua scene Payroll diperiksa ulang dan lolos check/snapshot. Pemeriksaan penuh diulang
  setelah antrean render selesai.
- Koreksi Role & Akses memakai capture Admin valid: halaman menampilkan 7 role HRIS dan permission
  aktual. Desktop: sidebar **Role & Akses**; mobile: Menu → drawer → **Role & Akses**; lalu tab
  **HRIS** → pilih role. View membutuhkan `access.role.view`; perubahan memerlukan
  `access.role.manage`. Tidak ada role/grant yang diubah.
- Reimbursement: desktop sidebar HRIS → **Pembayaran Reimbursement**; mobile navigasi bawah
  **Menu** → drawer → **Pembayaran Reimbursement**. Item baru memakai izin baca `.view`; tautan
  header dari Management tetap jalur kedua dan hanya tersedia bagi pemegang izin Management serta
  `.view`. Catat bayar terpisah memakai `.pay`. Staging membuktikan GET 200 untuk Admin,
  Bendahara, Ketua, Auditor; karyawan tidak melihat menu dan direct GET 403. Tidak ada pembayaran.
- Render awal menemukan bug pada fungsi `output_is_valid()` di skrip render (validator tidak
  mengembalikan hasil pemeriksaan stream). Validator diperbaiki dan MP4 Dashboard sudah dibuktikan
  H.264 1920×1080 30fps + AAC stereo 48kHz. Render ulang 15 guide berjalan pada PID 105230;
  log: `/tmp/hrd-guide-v5-renders.log`; status/checksum dicatat ke
  `HRD-GUIDE-VIDEOS-V5-RENDER-STATUS.json`. Jangan meluncurkan renderer kedua saat PID ini aktif.
- Setelah render: cek status berisi 15 output dan ffprobe setiap MP4; buat `REVIEW.md` pada setiap
  proyek; salin MP4 serta GuideCatalog/screenshot terakhir ke staging; verifikasi halaman detail
  Panduan dari sesi karyawan sintetis; jalankan PHP lint, `git diff --check`, dan Graphify update.
  Unit/E2E lokal, code review, commit/push, dan pemeriksaan Actions menunggu gate review pengguna
  sesuai `docs/agents/engineering-flow.md`.
- Tiket #110–#113 tetap OPEN sampai review pengguna dan bukti final terdokumentasi. Pembaruan tiket
  paling baru dicatat setelah render/validasi selesai.
