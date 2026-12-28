# Handoff — Panduan Video HRIS Seluruh Halaman V5

Tanggal: 2026-12-09

Status: PARTIAL — 15/15 video dan 128 screenshot selesai serta terverifikasi; dua route cetak terdaftar belum memiliki pemicu UI yang ditemukan dan menunggu keputusan produk pada #111. Implementasi menunggu review pengguna. Status akhir ada pada bagian paling bawah.

Spec: `development/Rencana/HRD-GUIDE-ALL-PAGES-V5-SPEC.md`

Route map: `development/Rencana/HRD-GUIDE-ROUTE-MAP-V5.md`

```text
task: HRD-GUIDE-V5
status: PARTIAL — output lengkap; 2 pemicu route cetak menunggu keputusan #111 dan review pengguna
scope: video 15 guide HRIS, screenshot 64 langkah/128 varian, navigasi dan permission 49 route, perbaikan entry-point reimbursement, staging sintetis lokal
files_changed: source HRIS reimbursement/Guide, assets/guides 15 guide, 15 proyek HyperFrames, capture maps/manifests, route map, spec, scripts render/check/build, handoff V5; unrelated dirty user file `development/scripts/uat/create-payroll-ci-auth-states.cjs` preserved
diff_stat: 15 guide / 64 langkah / 128 PNG / 15 MP4; HyperFrames 15/15, ffprobe 15/15, browser player 15/15; 15 REVIEW.md
tests: suite aplikasi PHPUnit/Playwright tidak dijalankan lokal; `check_hrd_guides.py --snapshots` 15/15 pass; ffprobe H.264 1920×1080 30fps + AAC stereo 48kHz 15/15; audit PNG 0 error; PHP lint 3 file, py_compile 4 helper, dan `git diff --check` pass
graphify: query HRIS Guide V5 dan route registry; `graphify update .` sukses, 28,235 nodes / 55,358 edges
browser: staging non-produksi `http://127.0.0.1:8089`, DB sintetis `hrd_guide_v5`, loopback saja; semua 15 detail menerima media 200 `video/mp4`, metadata cocok dan playback bergerak; refresh Reimbursement tetap memuat video. Tidak ada aksi bisnis. Sebelumnya employee reimbursement menu tersembunyi/GET 403; Admin/Bendahara/Ketua/Auditor GET 200 (lihat bukti #111).
risiko: gunakan hanya `/tmp/kjppt-hrd-guide-v5-stage-20261209`; secret sintetis tetap di `/tmp/kjppt-hrd-guide-v5-secrets/` (jangan baca/tampilkan/salin nilainya). Ada blocker login lokal 419 yang tercatat #114; workaround hanya in-memory untuk bootstrap. Dua route cetak belum terbukti memiliki trigger UI. Tidak ada production capture.
keputusan: 49 route dipetakan; seluruh permission dan langkah sidebar/tab/tombol dicatat di route map serta GuideCatalog/video. Pembayaran Reimbursement kini entry sidebar dengan `.view`; aksi catat bayar tetap `.pay`. Role & Akses disegarkan memakai sesi Admin lokal valid. #110–#113 tetap OPEN; #97/#100/#102 dirujuk.
next: tunggu review pengguna dan keputusan apakah dua route print tanpa pemicu UI perlu diberi entry-point; setelah pengguna menerima implementasi, ikuti engineering-flow sebelum code review/Playwright/commit/push/Actions. Semua output final sudah di-sync ke staging lokal.
agy: not used — temporary direct-execution policy
```

## Temuan yang harus dipertahankan

Komentar tiket dengan progres dan konteks teknis tersimpan pada [#110](https://github.com/nkurnia1031/03-koperasiv2/issues/110#issuecomment-7545196446), [#111](https://github.com/nkurnia1031/03-koperasiv2/issues/111#issuecomment-7545196950), [#112](https://github.com/nkurnia1031/03-koperasiv2/issues/112#issuecomment-7545612179), dan [#113](https://github.com/nkurnia1031/03-koperasiv2/issues/113#issuecomment-7545072473).

- `HRD-BusinessTrip-Reimbursements` kini punya item sidebar **Pembayaran Reimbursement** dengan
  permission baca `hrd.trip.reimbursement.view`; desktop klik sidebar, mobile ketuk **Menu / Buka semua menu** lalu pilih entry yang sama. Jalur header pada **Management Dinas & Settlement** hanya tersedia bagi aktor yang juga dapat membuka halaman Management.
- Route baca reimbursement memiliki default role `bendahara`, `ketua`, dan `auditor`; grant staging
  juga mencakup `super_admin`. Aksi catat bayar memerlukan `hrd.trip.reimbursement.pay` (grant default
  `bendahara` dan `super_admin`). `payroll_admin` tidak otomatis berhak hanya karena nama role. Ketua/Auditor default baca-saja.
- Halaman pembayaran kini menjelaskan syarat hak catat berbasis permission, bukan menyatakan dua
  role tertentu selalu dapat melakukan pembayaran.
- Shortcut header pada Management sebelumnya dapat tampil untuk akun yang hanya memiliki izin `.pay`,
  walaupun route tujuan tetap mensyaratkan `.view`. Guard shortcut kini hanya memeriksa `.view`, sama
  seperti route dan item sidebar, agar tidak menawarkan tautan yang akan ditolak.
- `router/hrd-routes.php` mengembalikan 49 route HTML workspace HRD. Beberapa nama route alias
  menggunakan view yang sama; semuanya tetap harus tercatat dalam matriks.
- `HRD-Overtime-Pdf` dan `HRD-BusinessTrip-Verification-PrintSppd` terdaftar tetapi belum ditemukan
  tautan pemanggil di view aktif. `HRD-BusinessTrip-Verification` dan `HRD-Overtime-Recap` memakai
  handler/halaman yang juga tersedia lewat route Management.
- Browser staging membuktikan Admin HRIS, Bendahara, Ketua, dan Auditor melihat entry reimbursement
  dan mendapat GET 200; Ketua/Auditor mendapat badge read-only. Akun employee tidak melihat entry,
  direct GET ditolak 403 dan tetap ditolak setelah refresh. Raw role captures berada di
  `development/test-results/hrd-guide-v5/raw/` (di-ignore Git), belum dipakai sebagai gambar final.
- Lima kelompok halaman yang belum punya guide: Master Data/Organisasi, ESS, Reporting,
  Approval/Notifikasi, dan Akses Role.
- Issue #102 masih OPEN untuk panduan Dinas/Reimburse. Issue #97 masih OPEN untuk screenshot
  Payroll/Kalender (9 langkah, 18 varian). Issue #100 adalah parent spec historis dan menyatakan
  perubahan alur pembayaran manual out of scope; permintaan pengguna saat ini secara eksplisit
  mengizinkan perbaikan entry-point navigasi saja.
- User meminta tiket/handoff agar pekerjaan dapat diteruskan oleh siapa pun. #110 adalah parent;
  #111 menangani route/role/reimbursement, #112 screenshot, #113 video. #112 menunggu #111; #113
  menunggu #111 dan #112. #97 dan #102 tetap OPEN dan direferensikan, bukan diganti.

## Tooling dan bukti

- Graphify CLI tidak ada saat mulai. `graphifyy` dipasang di `/tmp/hrd-guide-graphify-venv`; graph
  code-only berhasil, dengan peringatan sembilan SQL file tidak diekstrak (tree-sitter SQL belum
  dipasang), 168 file tanpa simbol, serta docs/images/audio/video sengaja dilewati.
- HyperFrames doctor: 0.10.26; Node 26.13.1; FFmpeg/FFprobe tersedia; Chrome sistem aktif.
  Doctor memberi peringatan capture mode fallback ke screenshot karena system Chrome tidak
  menyediakan `HeadlessExperimental.beginFrame`; perender tetap dapat digunakan.
- `development/tests/browser/.auth/admin.json`, `development/AkunDemo.md`, dan `.env` tidak tersedia.
  User memilih bootstrap lokal-only dan aktor/data sintetis. Staging berada di luar web root pada
  `/tmp/kjppt-hrd-guide-v5-stage-20261209`; DB MariaDB `hrd_guide_v5` terikat ke loopback:33107 dan
  PHP app terikat ke `127.0.0.1:8089`. Env dan password sintetis ada di
  `/tmp/kjppt-hrd-guide-v5-secrets/` dengan permission terbatas; jangan menampilkan atau menyalin
  isinya. Six aktor fixture HRD memakai password sintetis yang sama; ID pekerja mereka adalah
  `UAT-EMPLOYEE`, `UAT-MANAGER`, `UAT-KETUA`, `UAT-BENDAHARA`, `UAT-PAYROLL-ADMIN`, dan `UAT-AUDITOR`.
- Phinx HRD terbaru sampai `20261208010000` sudah diterapkan. Staging-only: import workbook gaji
  dilewati dengan dua kolom schema tetap dibuat; migrasi koperasi Surat Kuasa dibuat no-op karena
  tidak ada tabel/data legacy; satu role cooperative bootstrap ditambahkan untuk route registry;
  tabel legacy `log` sintetis ditambahkan. Tidak ada source repository atau DB selain stage yang
  diubah. Temporary stage `index.php` menyediakan no-op `$GLOBALS['msg']` karena source view
  membaca objek itu meskipun bootstrap Master mengomentari pembuatannya. File `assets/vendor/`
  disalin setelah pola exclude awal menghilangkannya.
- Source reimbursement menu kini valid: `module.php` hanya menyebut route/label/icon/order,
  permission berasal dari registry `/router`. Local Admin Dashboard merespons 200 dan memuat link
  sidebar **Pembayaran Reimbursement**. Raw screenshot yang sudah diperiksa:
  `development/test-results/hrd-guide-v5/raw/admin/hrd-dashboard-desktop.png` dan
  `development/test-results/hrd-guide-v5/raw/admin/hrd-dashboard-mobile.png`; file berada dalam
  `development/test-results/` yang di-ignore Git. Belum ada final annotated asset yang diterbitkan.
- Auto-launch agent-browser menggunakan Chromium Snap gagal pada ARM64. Jalankan `snap run chromium`
  terpisah dengan user data dir di `/tmp`, `--remote-debugging-port=9222`, lalu pakai
  `agent-browser --cdp 9222 --session hrd-guide-v5-chrome-6fa27acb65f0 ...`. Sesi tersebut sudah
  berfungsi dan bernama untuk scope screenshot HRD V5.
- Browser login page normal mengirim JSON Axios ke `/ProsesLogin` dan request lokal tercatat 419;
  header X-HRD-CSRF di halaman kosong meski token form ada. Form URL-encoded + header yang diatur
  hanya di memori browser mencapai handler login; belum ada source auth fix. Temuan terpisah ini
  tercatat di [#114](https://github.com/nkurnia1031/03-koperasiv2/issues/114); jangan menyembunyikan
  workaround itu sebagai flow UI normal.
- `agent-browser` dipasang global versi 0.45.0 di prefix Node lokal; binari berada di
  `/usr/local/lib/nodejs/node-v26.13.1-linux-arm64/bin/agent-browser` (prefix bin tidak berada
  di PATH shell).
- Composer autoload lokal gagal memuat `vendor/symfony/deprecation-contracts/function.php`; jangan
  mengubah vendor runtime bersama. Jangan login/capture pada
  `https://panel.koperasi-ppt.com`; screenshot/video task harus berasal dari staging lokal sintetis.

## Batas tindak lanjut

Jangan menjalankan test payroll lokal atau mengambil screenshot yang mungkin berisi data nyata.
Jangan menganggap proyek video HTML yang menggambar ulang tabel/komponen sebagai UI aplikasi aktual;
semua footage V5 harus berasal dari browser aplikasi terbaru pada staging sintetis. Setelah
implementasi dan pemeriksaan statis ditampilkan, tunggu review pengguna sebelum code review,
Playwright, commit/push, atau pemeriksaan GitHub Actions.

## Addendum capture Absensi — 2026-12-09

- Izin Lokasi untuk origin `http://127.0.0.1:8089` diaktifkan pada profil Chromium capture terisolasi setelah ditemukan aturan situs `Block`. Koordinat uji `-6.2, 106.8` dan stream kamera bersifat sintetis.
- UI aktual menampilkan `Kamera siap`, `Lokasi siap`, lokasi valid, serta tombol gabungan `Ambil Foto & Absen Masuk`. Pesan halaman menyatakan foto langsung dikirim setelah tombol dipilih. Panduan lama tentang tombol Ambil Foto dan Absen Masuk/Pulang terpisah sudah diperbaiki di `GuideCatalog.php`.
- Raw capture baru: `development/test-results/hrd-guide-v5/raw/guide/hrd-attendance/03-camera-location-ready.desktop.png` dan `.mobile.png`. State lokasi ditolak ada di `02-camera-location-ready.*.png`. Semua raw berada dalam folder di-ignore dan belum menjadi aset panduan final.
- Tidak ada tombol absensi yang ditekan atau record yang dibuat/diubah. Komentar tiket #112: https://github.com/nkurnia1031/03-koperasiv2/issues/112#issuecomment-7548459807.
- Mobile capture memakai viewport 390×844 dan navigasi bawah aktual; feed kamera sintetis harus ditandai pada manifest/video. Pemeriksaan statis terbaru: PHP lint dan `git diff --check` lulus; aplikasi test suite tidak dijalankan.
- Delapan langkah Absensi kini mempunyai 16 screenshot final `assets/guides/hrd-attendance/*.desktop.png` / `*.mobile.png` dan `manifest.json` dengan checksum. Sumber dan callout terdokumentasi pada `development/Rencana/HRD-GUIDE-ATTENDANCE-CAPTURE-V5.json`; generator umum ada di `development/scripts/guides/bake_capture_manifest.py`.
- `Riwayat Absensi` tabel terlihat pada desktop. Pada viewport 390×844, UI hanya menampilkan kartu status hari ini; teks guide menjelaskan perbedaan ini. Raw desktop history bersumber dari record `UAT-EMPLOYEE` sintetis yang sudah ada.

## Addendum status aktual dan resume — 2026-12-09

Addendum ini adalah status terbaru dan menggantikan angka capture/video lama di bagian historis di atas.

- Scope saat ini **staging non-produksi lokal** sesuai keputusan pengguna: app `http://127.0.0.1:8089`, MariaDB loopback `33107`, database sintetis `hrd_guide_v5`. Tidak ada akses/capture production.
- Route map mencakup **49 route HTML HRD** dengan entry-point yang ditemukan, tab/tombol, alias, permission dan catatan batas role. Dua route cetak belum memiliki trigger UI yang terverifikasi: `HRD-Overtime-Pdf` dan `HRD-BusinessTrip-Verification-PrintSppd`; jangan merekayasa langkah klik.
- Guide: **15 katalog/proyek HRIS**, **64 langkah**, **128 screenshot PNG** (desktop 1440×900 + mobile 390×844). Manifest, dimensi, hash, dan target anotasi diverifikasi tanpa error. Audit `GuideCatalog::all()` memastikan semua 15 guide/64 langkah, file desktop/mobile tertaut, dan teks alt terisi. Semua sumber berasal dari halaman browser aplikasi staging terkini, bukan mockup. Payroll memiliki 7 langkah termasuk Slip Gaji Saya dan Aturan PPh21. Contact sheet 15 MP4 diperiksa pada frame awal/tengah/akhir; setiap proyek memiliki `REVIEW.md` dan lolos check/snapshot HyperFrames.
- Screenshot Role & Akses sudah diambil ulang dari sesi Admin staging yang valid: tab **HRIS**, 7 role bawaan dan permission detail aktual. Cara buka: desktop sidebar → **Role & Akses**; mobile **Menu** → drawer → **Role & Akses**; halaman → tab **HRIS** → pilih role. Lihat butuh `access.role.view`; ubah role/penugasan butuh `access.role.manage`. Tidak ada grant yang diubah.
- Reimbursement: item desktop sidebar HRIS → **Pembayaran Reimbursement**; mobile navigasi bawah **Menu** → drawer → item tersebut. Link header dari **Management Dinas & Settlement** adalah jalur tambahan dan hanya muncul jika aktor dapat membuka Management serta memenuhi `.view`. Item sidebar memakai `hrd.trip.reimbursement.view`; aksi bayar memakai `hrd.trip.reimbursement.pay`. Staging: Admin/Bendahara/Ketua/Auditor GET 200; employee menu tersembunyi dan GET langsung 403; tidak ada pembayaran/CRUD.
- Renderer tunggal telah selesai; PID **105230** berhenti. Render status mencatat **15/15** output dan SHA/fingerprint. Log final `/tmp/hrd-guide-v5-renders.log`; seluruh MP4 lolos pemeriksaan akhir ffprobe.
- Jika suatu output rusak pada sesi mendatang, cek status, fingerprint, dan SHA terlebih dahulu. Resume memakai `python3 -u development/scripts/videos/render_hrd_guides.py --workers 2 --skip-current` dengan `HYPERFRAMES_BROWSER_PATH=/tmp/hrd-guide-v5-chrome-headless-shell/linux_arm-158.0.8127.107/chrome-headless-shell-linux-arm64/chrome-headless-shell`; satu renderer saja karena lock HyperFrames bersama.
- Payroll di-rebake setelah anotasi dipersempit ke judul/area header; contact sheet desktop/mobile diperiksa dan callout tidak lagi menutupi isi utama. Build project Payroll dan check/snapshot lulus untuk project itu. Payroll mencakup 7 scene (draft, review, approval inbox, gate fail-closed, pembayaran manual, slip mandiri, aturan PPh21); dua route cetak tanpa trigger UI tetap tidak diberi jalur klik rekaan.
- Pemeriksaan final telah selesai: 15/15 HyperFrames checks, 15/15 ffprobe profile/durasi/hash, 15/15 detail player browser, aset tersalin ke staging sintetis, PHP lint/py_compile/`git diff --check` lulus, Graphify update sukses.
- #110 parent, #111 route/reimbursement, #112 screenshot, #113 video tetap OPEN sampai review pengguna dan keputusan dua route cetak. #97/#100/#102 tetap referensi OPEN. **Jangan** lanjut code review, Playwright, commit/push, atau cek GitHub Actions sebelum pengguna meninjau implementasi dan meminta lanjut. Suite aplikasi tidak dijalankan lokal.
- File `development/scripts/uat/create-payroll-ci-auth-states.cjs` sudah dirty sebelumnya dan tidak dimiliki scope V5; biarkan persis seperti keadaan pengguna.
- `agy: not used — temporary direct-execution policy`.


## Verifikasi akhir dan keputusan terbuka — 2026-12-09

- **15/15** MP4 tercatat dengan SHA/fingerprint pada `development/Rencana/HRD-GUIDE-VIDEOS-V5-RENDER-STATUS.json`. `ffprobe` memeriksa H.264, 1920×1080, 30fps, AAC stereo 48kHz, serta durasi manifest: **15/15 lulus**, 0 error.
- HyperFrames `check --json --snapshots`: **15/15 project lulus**. Ringkasan (di-ignore) ada di `development/test-results/hrd-guide-v5/hyperframes-checks-summary.json`; contact sheet MP4 awal/tengah/akhir di `development/test-results/hrd-guide-v5/video-review/all-guides-contact-sheet.jpg`. Setiap proyek memiliki `REVIEW.md`.
- Audit aset: **15 katalog, 64 langkah, 128 PNG**; hash dan ukuran desktop 1440×900/mobile 390×844 cocok, 0 error. `GuideCatalog::all()` memuat 15 guide/64 langkah, semua gambar tertaut dan teks alt terisi.
- Browser staging membuka seluruh **15** detail Panduan. Semua media merespons HEAD **200 `video/mp4`**, metadata siap/durasi cocok, dan playback bergerak sebelum dijeda. Refresh detail Reimbursement tetap memuat player. Bukti agregat (di-ignore): `development/test-results/hrd-guide-v5/player-audit.json`. Tidak ada submit, approval, pembayaran, absensi, atau perubahan grant.
- PNG/manifest dan 15 MP4 tersalin ke `/tmp/kjppt-hrd-guide-v5-stage-20261209`; SHA MP4 staging cocok dan beranda merespons HTTP 200. Produksi tidak diakses atau diubah.
- Pemeriksaan statis: `git diff --check`, PHP lint tiga file HRIS, dan `py_compile` empat helper lulus. Suite aplikasi tidak dijalankan lokal. Graphify query spesifik dilakukan dan update source sukses: 28.235 node / 55.358 edge.
- **Keputusan terbuka:** `HRD-Overtime-Pdf` dan `HRD-BusinessTrip-Verification-PrintSppd` tidak memiliki pemicu UI yang ditemukan. Matriks menandai kondisi aktual dan panduan tidak mengarang tombol. Issue #111 perlu keputusan apakah keduanya merupakan route internal/kompatibilitas atau memerlukan entry-point.
- Komentar final tiket: [#110](https://github.com/nkurnia1031/03-koperasiv2/issues/110#issuecomment-7554489764), [#111](https://github.com/nkurnia1031/03-koperasiv2/issues/111#issuecomment-7554490278), [#112](https://github.com/nkurnia1031/03-koperasiv2/issues/112#issuecomment-7554490899), [#113](https://github.com/nkurnia1031/03-koperasiv2/issues/113#issuecomment-7554491442). Semua tiket tetap OPEN.
- Sesudah hasil disampaikan, berhenti pada user-review gate. Jangan menjalankan code review, Playwright, commit/push, atau cek Actions sebelum pengguna menerima implementasi dan meminta lanjut.
- `agy: not used — temporary direct-execution policy`.
