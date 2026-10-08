# Rencana Tes Browser Per Scope Rencana

Nama file lama dipertahankan agar referensi agent tidak rusak; aturan “per modul” di dalamnya
telah diganti menjadi “per scope rencana Markdown”.

> Status 12 Agustus 2026: fondasi `agent-browser`, Playwright, dan sesi persisten tersedia. Smoke
> test Karyawan, shell HRIS, dan sebagian koperasi anggota sudah dijalankan. CRUD penuh,
> role matrix, visual empat viewport, serta modul Absensi sampai Payroll belum lengkap.

## Tujuan

Menguji aplikasi lewat browser secara bertahap, satu sesi mengikuti satu file scope rencana
Markdown. Scope boleh mencakup beberapa route yang saling terkait dan tercantum dalam acceptance
criteria file tersebut.

## Prinsip

- Satu sesi = satu scope rencana Markdown.
- Jangan mencampur scope yang tidak memiliki dependency atau acceptance criteria bersama.
- Contoh: scope `14F` boleh menguji Profil, Simpanan, Tabungan Umroh, dan Surat Kuasa anggota.
- Urutan uji dalam tiap sesi: tampil data -> cari/filter -> detail -> tambah -> edit -> hapus/arsip -> restore bila ada.
- Jika modul read-only, berhenti pada langkah terakhir yang memang tersedia.
- Pakai akun dari `development/AkunDemo.md` sesuai kebutuhan role.
- Pemeriksaan browser dan visual selalu memakai `agent-browser`; satu session hanya untuk satu
  scope rencana. Jangan menggantinya dengan klaim berdasarkan render test atau screenshot lama.
- `agent-browser` adalah alat uji alur pengguna, bukan sekadar alat mengambil screenshot. Screenshot
  hanya menjadi bukti pendukung setelah action benar-benar dijalankan dan hasilnya diverifikasi.
- Setiap action penting wajib diuji dengan urutan: precondition -> click/type/submit nyata -> tunggu
  response/state -> verifikasi feedback -> refresh atau buka detail -> verifikasi persistensi.
- Test UX wajib membuktikan hal yang pengguna lihat dan rasakan: tombol aktif/disabled yang benar,
  loading dan anti-double-submit, validasi dekat field, pesan sukses/error, perubahan daftar/detail,
  keyboard focus, drawer/modal, dan tidak tertutup bottom navigation.
- Jangan menandai action lulus hanya karena tombol terlihat atau screenshot tampak benar. Jika request
  gagal, response bukan JSON/HTML yang diharapkan, state tidak berubah, atau data hilang setelah
  refresh, hasilnya `FAIL` walaupun visualnya rapi.
- AGY bukan default untuk browser test; agent utama mengerjakannya langsung. AGY hanya boleh dipilih
  bila agent utama menilai delegasi lebih efektif/efisien atau user memintanya. Jika dipilih, gunakan
  satu AGY per scope; AGY kedua hanya boleh melakukan review read-only dengan session dan artefak
  berbeda. Jangan memakai session, database, screenshot, atau `test-results` yang sama secara paralel.
- Aturan pemilihan model, worktree, dan paralelisasi AGY mengikuti
  `development/Rencana/AGY-ORKESTRASI-DAN-PARALLEL.md`.

## Model Pengujian Yang Dipakai

Pengujian dibagi menjadi empat lapisan agar cepat sekaligus tetap menemukan masalah nyata:

1. PHPUnit dan integration test untuk service, permission, transaksi, dan database.
2. Contract test HTTP untuk membedakan halaman HTML, API JSON, redirect, CSRF, dan status HTTP.
3. `agent-browser` sebagai alat wajib untuk alur pengguna, debugging, dan pemeriksaan visual
   pada viewport desktop, tablet, dan mobile.
4. Playwright untuk assertion otomatis yang stabil, screenshot/trace kegagalan, dan regresi
   berulang per scope rencana.

Alur yang sudah stabil boleh ditambahkan ke Playwright, tetapi acceptance browser tetap belum
lulus sebelum alur tersebut diperiksa melalui `agent-browser`.

Setiap test file menyatakan scope rencana yang diuji. Satu command boleh menjalankan beberapa
route dalam scope tersebut, tetapi tidak boleh diam-diam masuk ke scope rencana lain.

### UAT scope 12 - Dashboard, Laporan, dan Export

Scope ini diuji khusus dengan session `kjppt-uat-12-reporting-admin` menggunakan `agent-browser`.
Fixture migration `20260813010000_hr_demo_fixtures` harus sudah `up` pada development sebelum
tes dimulai. Pada 13 Agustus 2026, route `HRD-Reporting` menghasilkan HTML pada desktop
`1440x900` dan mobile `390x844`; ringkasan menampilkan 7 karyawan aktif, 4 hadir, 2 belum
hadir, 3 terlambat, 1 cuti berjalan, 1 dinas berjalan, dan 120 menit bukti lembur.

Filter absensi valid menampilkan row demo UAT dan API merespons JSON 200. Route
`HRD-Reporting-Attendance-XLSX` terdeteksi sebagai dokumen 200 melalui network browser dan
builder XLSX lulus PHPUnit. Filter lebih dari 93 hari menampilkan pesan ramah
`Periode laporan absensi maksimal 93 hari.` tanpa exception. HTML tidak menampilkan envelope
JSON, tidak ada error browser, dan tidak ada horizontal overflow pada dua viewport.

Artefak final:

- `development/tests/browser/artifacts/12-reporting-admin-1440-demo.png`
- `development/tests/browser/artifacts/12-reporting-admin-390-demo.png`
- `development/tests/browser/artifacts/12-reporting-attendance-390-demo.png`

PDF dan laporan domain selain absensi tetap pending; jangan menandai scope 12 sebagai laporan
lengkap sebelum route tersebut diimplementasikan dan diuji.

## Sesi Login Persisten

State Admin disimpan lokal di `development/tests/browser/.auth/admin.json`. File ini berisi cookie/token dan diabaikan Git. Jangan menyalin atau commit file tersebut.

Bootstrap atau perbarui sesi hanya jika state belum ada atau sudah kedaluwarsa:

```powershell
$env:E2E_ADMIN_USERNAME='000000'
$env:E2E_ADMIN_PASSWORD='admin'
npm --prefix development run browser:auth
```

Setelah sesi tersedia, agent wajib memuat state tersebut dan tidak login ulang. Gunakan helper:

```powershell
powershell -ExecutionPolicy Bypass -File development/scripts/browser/Use-AdminSession.ps1 -Route HRD-Karyawan
```

Atau gunakan langsung:

```powershell
agent-browser --session kjppt-admin state load development/tests/browser/.auth/admin.json
agent-browser --session kjppt-admin open http://localhost/2024/panel.koperasi-ppt.com/HRD-Karyawan
```

Jika halaman kembali ke `Login`, state dianggap kedaluwarsa. Perbarui dengan `npm --prefix development run browser:auth`
memakai akun Admin dari `development/AkunDemo.md`, lalu ulangi helper `agent-browser`. Bootstrap auth bukan
pengganti tes modul. Kredensial hanya boleh dibaca dari environment dan tidak ditulis ke source,
log, screenshot, atau handoff.

## Command Yang Tersedia

```powershell
npm --prefix development install
npm --prefix development run browser:auth
npm --prefix development run browser:karyawan
npm --prefix development run browser:karyawan:desktop
npm --prefix development run browser:karyawan:mobile
npm --prefix development run browser:report
```

`npm --prefix development run browser:karyawan` menjalankan scope Karyawan pada tiga viewport. Untuk menghemat waktu
ketika hanya memeriksa satu ukuran, gunakan command desktop atau mobile.

Base URL dapat diganti tanpa mengubah test:

```powershell
$env:E2E_BASE_URL='http://localhost/2024/panel.koperasi-ppt.com'
```

## Pemeriksaan Browser Minimum

Setiap sesi modul dengan `agent-browser` wajib memeriksa:

- response navigasi berstatus di bawah 400 dan `content-type: text/html`;
- URL tidak terlempar ke login tanpa alasan;
- tidak ada warning PHP, exception SQL, path cache Blade, atau envelope JSON di halaman HTML;
- tidak ada error console yang relevan;
- navigasi utama dan kontrol inti terlihat;
- tidak ada horizontal overflow pada viewport target;
- modal/form berada dalam viewport, termasuk footer dan tombol submit;
- validasi client-side muncul dekat input sebelum request dikirim;
- screenshot state index dan state penting disimpan sebagai artefak saat test.

### Acceptance UX: action sampai selesai

Untuk setiap action yang tercantum pada acceptance criteria scope, agent wajib mencatat:

| Bukti | Yang harus diverifikasi |
|---|---|
| Precondition | Actor, route, data awal, permission, dan state tombol sesuai |
| Interaction | Pengguna melakukan click/type/select/submit melalui `agent-browser`, bukan memanggil API langsung |
| Request | Method, URL scope, status HTTP, dan content type sesuai kontrak; jangan menyimpan token/payload sensitif |
| Immediate feedback | Loading, disabled sementara, validasi, toast/inline message, atau redirect tampil sesuai hasil |
| State result | Daftar, detail, badge, saldo, status approval, atau field berubah sesuai aturan bisnis |
| Persistence | Refresh/reopen tetap menampilkan hasil yang sama; jika gagal harus dapat diulang dengan aman |
| Negative path | Required invalid, CSRF/permission, konflik, server error, retry, dan double-submit ditangani ramah |
| Visual evidence | Screenshot diambil setelah state selesai, diberi nama berdasarkan route/state/viewport |

Minimal dua action per scope harus diuji lengkap: satu alur berhasil dan satu alur ditolak/invalid.
Untuk CRUD, gunakan data bertanda `E2E-<timestamp>` dan uji `tambah -> lihat -> ubah -> arsip/hapus
sesuai aturan -> refresh -> cleanup`. Jika action tidak tersedia, catat `NOT_AVAILABLE`, jangan
mengarang hasil atau melewati endpoint dengan `fetch`.

### Cara membaca hasil browser

Laporan tiap action wajib menggunakan format ringkas berikut, bukan hanya melampirkan gambar:

```text
scope: 20E
route: HRD-Payroll-Components
action: simpan assignment BPJS nominal custom
precondition: Admin, employee aktif, form valid
execution: click/type/submit via agent-browser
response: HTTP 200 JSON
feedback: toast sukses + row assignment berubah
persistence: lulus setelah refresh
negative_path: nominal kosong -> HTTP request tidak dikirim, pesan dekat field
visual: 20e-assignment-saved-390.png
result: PASS
```

`PASS visual` dan `PASS functional/UX` adalah status berbeda. Scope hanya boleh berstatus lulus
jika keduanya lulus dan tidak ada console error, overflow, SQL mentah, atau data demo yang rusak.

Playwright spec modul, jika tersedia, menjalankan assertion yang sama secara otomatis. Kedua
pemeriksaan browser ini tidak menggantikan assertion bisnis di PHPUnit atau endpoint test.

## Urutan Sesi

1. Workspace dan shell.
2. Karyawan.
3. Absensi.
4. Cuti dan izin.
5. Lembur.
6. Perjalanan dinas.
7. Payroll dan slip gaji.
8. Data master HRD.
9. Koperasi anggota.
10. Simpanan.
11. Tabungan umroh.
12. Surat Kuasa Online.

## Checklist Tiap Sesi

1. Muat session tersimpan dengan `Use-AdminSession.ps1`; login ulang hanya bila state kedaluwarsa.
2. Buka halaman index modul melalui `agent-browser`.
3. Pastikan data tampil.
4. Coba search, filter, dan paging bila ada.
5. Buka detail atau lihat item.
6. Tambah data baru bila modul mendukung.
7. Edit data yang baru dibuat atau data demo.
8. Hapus, arsip, atau nonaktifkan sesuai aturan modul.
9. Tunggu request selesai dan verifikasi status HTTP/content type serta feedback pengguna.
10. Pastikan daftar/detail/status berubah sesuai action, bukan hanya tombol berubah warna.
11. Uji satu jalur invalid/ditolak dan pastikan tidak ada write parsial.
12. Refresh atau buka ulang route untuk memastikan data tetap konsisten.
13. Ambil screenshot setelah state final; screenshot tidak menggantikan catatan action.
14. Catat hasil action, defect, dan cleanup sebelum pindah scope.

## Status Sesi Yang Sudah Dijalankan

### Karyawan — baseline browser

- Admin state: lulus, state tersimpan dan dapat dimuat ulang.
- Desktop `1440x900`: lulus.
- Tablet `1024x768`: lulus.
- Mobile Pixel 7: lulus.
- Index HTML, heading, workspace, tombol tambah: lulus.
- Modal tambah, validasi form, dan footer modal: lulus.
- Error console/page dan overflow: tidak ditemukan.

Insiden yang ditemukan dan sudah diperbaiki:

- Runner awal mengarah ke `http://localhost/HRD-Karyawan` karena route absolut mengabaikan subfolder aplikasi; base URL dan route test diubah menjadi relatif.
- Modal tambah sebelumnya membuat footer keluar viewport; layout modal sudah memakai `modal-dialog-scrollable` dan body internal scroll.

Yang belum diuji pada sesi Karyawan:

- create/update terhadap data database nyata;
- archive/restore karena endpoint bisnis belum tersedia pada scope test ini;
- login-as karyawan dan pembatasan akses koperasi.

Mutation test wajib memakai data bertanda `E2E-<timestamp>` dan cleanup eksplisit agar tidak mengubah data demo.

### UAT role Karyawan non-anggota — 12 Agustus 2026

- Session `agent-browser` `kjppt-uat-99-karyawan` digunakan khusus scope ini; password
  dibaca dari file backup di luar repository dan tidak ditulis ke artefak.
- Login, Dashboard HRIS, ESS, Absensi, Cuti & Izin, Lembur, Perjalanan Dinas, dan Notifikasi
  menghasilkan HTML. Pada `1440x900` route smoke tidak menemukan overflow.
- Pada `390x844`, ESS dan Absensi tetap terbaca, bottom navigation tampil, dan tidak ada
  horizontal overflow. Preview kamera/GPS terlihat sebagai kontrol wajib dan tombol submit
  tetap disabled ketika izin belum tersedia.
- Direct access karyawan ke `/Beranda` menghasilkan HTTP 403 tanpa logout. Setelah memilih
  `Kembali ke Dashboard HRIS`, sesi tetap aktif. Ini adalah retest `UAT-002`.
- Belum mengirim check-in/check-out; izin webcam/GPS dan uji perangkat nyata masih pending.

### UAT scope Absensi Karyawan — 12 Agustus 2026

- `HRD-Absensi` diuji pada `1440x900` dan `390x844` menggunakan session Karyawan yang sama;
  route HTML, state kontrol, dan overflow lulus smoke test.
- Webcam dan GPS otomatis diminta. Ketika izin tidak tersedia, pesan dekat kontrol tampil dan
  tombol foto/Absen Masuk/Absen Pulang tetap disabled. Tidak ada pengiriman foto/lokasi atau
  check-in palsu.
- Ditemukan dan diperbaiki UAT-003: label jadwal ganda dan state disabled yang kurang jelas.
- Bottom navigation fixed dapat melintasi preview kamera pada posisi awal mobile; ini dicatat
  sebagai catatan visual minor untuk regresi shell, bukan alasan untuk mengirim data absensi
  tanpa perangkat nyata.

### UAT scope Cuti & Izin Karyawan — 13 Agustus 2026

- `HRD-Leave` lulus smoke HTML desktop/mobile, state kosong, modal, footer, dan overflow.
- Form memiliki label, required validation, modal scrollable, serta perlindungan double-submit.
- Validasi tanggal selesai sebelum tanggal mulai menahan form dan menampilkan pesan dekat
  `end_date`; tidak ada request dikirim.
- UAT-004 controlled fixture pass: cuti tahunan berhasil disubmit dan disetujui Manager;
  saldo berubah dari 12,00 menjadi 10,00 hari. Izin terlambat berhasil disubmit dan disetujui
  Manager. Record sintetis sengaja dipertahankan di development; upload file nyata, koreksi,
  resubmit, dan operator UAT masih pending.
- Login UI employee pada subfolder aplikasi lulus. Saat mengulang test, selalu kutip selector
  `agent-browser` seperti `'@e3'`; tanpa kutip PowerShell menganggap `@e3` sebagai splatting.
  Jangan menguji endpoint dengan `fetch('/ProsesLogin')` dari subfolder; gunakan base URL aplikasi
  atau `axiosInstance` yang sudah memuat `http://localhost/2024/panel.koperasi-ppt.com/`.
- Artefak final browser: `99-leave-employee-390-final.png`,
  `99-permission-employee-390-final.png`, `99-cuti-functional-after-approval-1440.png`, dan
  `99-cuti-izin-functional-after-approval-1440.png`; viewport mobile tidak overflow.

### UAT scope Lembur Karyawan — 13 Agustus 2026

- `HRD-Overtime` lulus smoke HTML desktop/mobile, state kosong, perintah resmi, modal input,
  riwayat, dan overflow `0` pada `1440x900` serta `390x844`.
- Fixture `UAT-OT-20260820` menyediakan perintah resmi dan attendance check-in/check-out dengan
  bukti lembur 120 menit. Submit karyawan berhasil masuk `in_approval`.
- Approval berhasil diuji dalam tiga session terpisah: Manager, Bendahara, dan Ketua KJPPT.
  Status akhir karyawan `approved`; request payroll belum dibuat/lock.
- Defect UAT-005: approval Ketua awalnya HTTP 500 karena query legacy `hr_salaries`. Handler
  diperbaiki menggunakan `hr_employees` dan retest `agent-browser` lulus.
- Artefak: `99-lembur-employee-final-1440.png`, `99-lembur-employee-final-390.png`,
  `99-lembur-manager-approved-1440.png`, `99-lembur-bendahara-approved-1440.png`, dan
  `99-lembur-ketua-approved-1440.png`.

### UAT scope Payroll dan Slip Gaji - 13 Agustus 2026

- Session `kjppt-uat-99-payroll-admin` memakai state Admin tersimpan dan hanya menguji scope
  Payroll. `HRD-Payroll` menghasilkan HTML, bukan JSON, pada desktop `1440x900` dan mobile
  `390x844`; tidak ada page error atau console error relevan.
- Admin membuat periode draft `PAY-2026-08-UAT`, menghitung tujuh karyawan, dan melihat status
  `review`. Snapshot kompensasi, lembur approved, dan settlement verified tersimpan.
- Hitung ulang lulus tanpa duplikasi detail atau payroll row. Periode overlap diuji melalui UI,
  ditolak dengan pesan bisnis yang jelas, dan tidak membuat row baru.
- FIN-05 pass controlled UAT. FIN-06 (final payroll/slip) dan FIN-07 (persetujuan policy
  PPh21/BPJS/potongan jam) tetap blocked oleh sign-off kebijakan, bukan defect browser.
- Artefak: `99-payroll-admin-1440.png`, `99-payroll-admin-390.png`,
  `99-payroll-admin-calculated-1440.png`, dan `99-payroll-policy-modal-390-fixed.png`.

## Contoh Scope Per Modul

- Karyawan: daftar, tambah, edit, nonaktif, hapus.
- Absensi: daftar, input hadir, input pulang, koreksi, pembatalan jika ada.
- Cuti: daftar, ajukan, ubah, batalkan, approve/reject bila terkait role.
- Lembur: daftar, ajukan, ubah, hapus/arsip bila tersedia.
- Dinas: daftar, ajukan, settlement, hapus/arsip bila tersedia.
- Payroll: daftar, generate, detail, finalisasi, batal jika ada.
- Koperasi anggota: daftar, detail, tambah, edit, hapus.
- Simpanan: daftar, detail, tambah, export, dan hapus oleh Admin bila memang ada. Saat menguji
  hapus, pastikan konfirmasi tampil, actor non-Admin mendapat HTTP 403, dan log menyimpan snapshot
  sebelum hapus; gunakan database disposable untuk eksekusi mutasi.
- Umroh: paket, jadwal, tabungan, arsip, restore, hapus permanen bila ada.

## Format Handoff

- Modul yang diuji.
- Akun yang dipakai.
- Hasil tiap langkah.
- Bug yang ditemukan.
- Screenshot penting.
- Sesi berikutnya yang disarankan.

## Insiden Lingkungan Browser — 11 Agustus 2026

Catatan ini adalah histori insiden dan bukan status capability saat ini. Agent baru tetap wajib
memeriksa command `agent-browser`, helper, dan session tersimpan sebelum menyatakan browser blocked.

- `agent-browser` gagal menulis socket pada `C:\Users\Admin\.agent-browser` dengan pesan
  `Access is denied`.
- Fallback Playwright juga tidak dapat meluncurkan Chrome (`spawn EPERM`), sehingga screenshot
  lanjutan pada sesi ini belum dapat dianggap sebagai hasil lulus.
- Bukti visual sebelumnya tetap valid; setelah permission runner/browser dipulihkan, ulangi
  minimal modul Karyawan pada `390x844` dan `1440x900`.

## Smoke Check 14F — 11 Agustus 2026

- Sidebar koperasi mobile awalnya terbuka permanen karena state `toggled`; sudah diperbaiki.
- Simpanan `390x844`: sidebar tertutup, Menu dapat membuka sidebar, bottom navigation tampil,
  tanpa horizontal overflow.
- Profil, Tabungan Umroh, dan Surat Kuasa `390x844`: HTML berhasil dirender tanpa overflow.
- Tabungan Umroh `1440x900`: berhasil dirender tanpa overflow; tiga paket tampil setelah data
  selesai dimuat. Interaksi simulasi dan download brosur belum diuji pada sesi ini.

## Smoke Check Sidebar HRIS — 12 Agustus 2026

- `agent-browser` memuat session Admin tersimpan dan membuka `HRD-Dashboard` pada viewport
  `381x669`.
- Drawer menu terbuka melalui bottom navigation; logo tidak terpotong setelah perbaikan focus
  scroll dan cache-busting asset.
- Ukuran terukur: sidebar `304x669`, brand `280x129`, `document.body.scrollWidth = 381`.
- Screenshot: `development/test-results/hris-sidebar-381x669-fixed.png`.

## Smoke Check Koperasi Anggota — 12 Agustus 2026

- `agent-browser` memeriksa `Beranda`, `Profil`, dan `SuratKuasaOnline` pada `390x844` dengan
  session Admin sebagai smoke read-only; semuanya tetap HTML dan bottom navigation tampil.
- Session Admin juga memeriksa Simpanan dan Tabungan Umroh pada mobile; filter, kartu paket, dan
  CTA utama tidak melebar. Role anggota biasa sudah diuji; akun anggota tidak boleh menjadi role HRIS.

### Blocker matriks role koperasi

Anggota biasa `756350` sudah diuji melalui login UI dan session terpisah. Profil, Simpanan,
Surat Kuasa, dan simulasi Tabungan Umroh mobile lulus tanpa overflow pada `390x844`.
Akun anggota koperasi tidak memiliki skenario dual-role. Uji yang wajib dilakukan adalah
penolakan akun dengan `noAnggota IS NOT NULL` saat pembuatan/penautan karyawan HRIS. Jangan
mengubah data akun untuk memaksa skenario dual-role; itu bertentangan dengan aturan konflik
kepentingan.

### UAT scope Perjalanan Dinas dan Settlement - 13 Agustus 2026

- Session terpisah: `kjppt-uat-99-dinas-functional` (Karyawan),
  `kjppt-uat-99-dinas-manager` (Manager), dan `kjppt-uat-99-dinas-bendahara` (Bendahara).
- Alur yang diuji: tampil state kosong -> submit trip -> approval Manager -> approval Bendahara
  -> submit settlement -> input klaim manual -> detail/print -> verifikasi Bendahara.
- Hasil: PASS controlled fixture. Trip `TRIP-20260813004600-592` menjadi `settled`, claim
  `verified`; total expense/payable `Rp125.000`, advance `Rp0`.
- Viewport `1440x900` dan `390x844` diuji; employee page tidak overflow. Route print settlement
  tetap HTML dan menampilkan status `VERIFIED` serta rincian biaya.
- UAT-006 dan UAT-007 diperbaiki selama retest. Cabang returned -> Perbaiki Settlement ->
  Resubmit juga lulus setelah migration histori diterapkan. Upload receipt nyata, refund,
  posting payroll, dan perangkat operator masih pending.
