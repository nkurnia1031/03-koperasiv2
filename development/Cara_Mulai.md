# Cara Memulai dan Menguji Workspace HRD

Dokumen ini sesuai kondisi setelah profil Karyawan dan Absensi diselaraskan dengan brief `Super App Karywan KJPPT.pdf`.

## 1. Persiapan

```powershell
Set-Location D:\Laragon\www\2024\panel.koperasi-ppt.com
composer install
vendor\bin\phinx migrate -e development
```

Pastikan Laragon dan MySQL berjalan serta `.env` menunjuk database development yang benar.

## 1B. Kalender libur untuk payroll

Payroll tidak mengambil hari libur dari internet saat menghitung. Admin mengisi cache lokal
melalui menu `HRD-Payroll` -> `Kelola kalender payroll` -> `Ambil pembaruan`. Sumber bawaan adalah
API hari libur Indonesia berikut dan tidak memerlukan API key:

```dotenv
HR_HOLIDAY_API_URL='https://api-hari-libur.vercel.app/api?year={year}'
HR_HOLIDAY_API_KEY=''
```

Letakkan konfigurasi tersebut pada `.env` aplikasi. Template lengkapnya ada di `.example.env`.
Jika tidak ditulis, aplikasi tetap memakai URL bawaan yang sama. Data yang berhasil diambil
disimpan ke `hr_holidays`; jika API sedang tidak tersedia, cache lokal tetap digunakan. Admin
tetap wajib memeriksa hasilnya terhadap SKB 3 Menteri dan dapat memakai `Tambah / ubah tanggal`.
`HR_HOLIDAY_API_KEY` hanya diperlukan bila mengganti provider ke layanan yang memerlukan header
`x-api-key`, misalnya API Indonesia. Contoh endpoint alternatifnya:

```dotenv
# HR_HOLIDAY_API_URL='https://use.apiindonesia.id/api/v1/libur?tahun={year}'
```

Jangan menaruh API key di URL, browser example, screenshot,
atau repository.

## 1A. Status AGY dan cara kerja saat ini

AGY **bukan default**. Kerjakan task langsung pada agent utama/Codex. Jangan menjalankan `agy`
otomatis atau menunggu agent lain; ini berlaku terutama untuk debugging, capture browser, anotasi
screenshot, dan scope kecil. AGY hanya digunakan jika user memintanya atau agent utama menilai
delegasi tersebut lebih efektif/efisien; alasannya harus dicatat pada work order/handoff.

Graphify, `agent-browser`, lint, test, serta pemeriksaan ownership tetap wajib.

### Jika AGY dipilih

AGY dapat digunakan untuk menjalankan pekerjaan agent, tetapi gunakan satu scope rencana pada
satu waktu. Aturan lengkap ada di
`development/Rencana/AGY-ORKESTRASI-DAN-PARALLEL.md`.

Pola default yang paling hemat dan aman:

1. Satu AGY implementer memakai `gemini-3.7-flash-high`.
2. Hanya jika scope berisiko atau kompleks, tambahkan AGY kedua memakai `gemini-3.1-pro-high`
   untuk review read-only.
3. Jangan menjalankan dua AGY yang mengedit worktree, database, browser session, screenshot,
   test-results, cache, atau `graphify-out` yang sama.
4. Paralel implementasi hanya boleh memakai worktree/branch terpisah dan `owned_paths` yang tidak
   tumpang tindih. Integrasi dilakukan satu per satu.
5. Migration, rollback, restore, deployment, dan verifikasi akhir tidak boleh paralel.

Contoh prompt awal untuk AGY:

```text
Kerjakan hanya development/Rencana/<file-tugas>. Baca AGENTS.md, development/Rencana/00-README-ORKESTRASI.md,
development/Rencana/01-KONTRAK-BERSAMA.md, lalu jalankan Graphify query khusus scope.
Gunakan owned_paths dari file tugas, pertahankan perubahan dirty, jangan ubah scope lain,
dan berhenti setelah acceptance serta handoff selesai.
```

Paralel tidak menghemat total token; manfaat utamanya adalah mengurangi waktu tunggu. Karena itu,
scope kecil tetap dijalankan serial. Setelah AGY selesai, periksa `git status`, `git diff --stat`,
file di luar ownership, lint, test, dan `graphify update .`. Jika ada keraguan atau proses gagal
sebagian, jangan langsung menjalankan worker baru; simpan log dan review hasil yang ada terlebih
dahulu.

Jika AGY headless menolak command karena tidak ada allow-rule scoped, `--dangerously-skip-permissions`
hanya boleh dipakai untuk satu implementasi lokal dengan scope dan `owned_paths` yang jelas. Jangan
gunakan flag tersebut untuk migration, deployment, atau production; catat pengecualian pada handoff.

### Fixture demo lintas alur HRIS

Fixture demo bersifat synthetic dan hanya boleh diaktifkan pada development, local, atau
staging yang memang dipakai untuk demo. Migration production tidak membutuhkan akun UAT dan
akan melewati seed demo secara aman. Untuk production, tambahkan konfigurasi eksplisit berikut
pada `.env` (jangan menimpa konfigurasi lain):

```dotenv
HRD_DEMO_FIXTURES_ENABLED='false'
```

Untuk development/demo, aktifkan seed berikut. Migration akan memastikan enam akun UAT non-anggota
beserta role HRIS secara idempotent. Password akun dibuat acak dan tidak ditampilkan; gunakan
**Login as** dari Admin untuk melihat alur sebagai karyawan. Jika akun UAT sudah ada, migration
akan menggunakannya kembali.

```powershell
$env:HRD_DEMO_FIXTURES_ENABLED = 'true'
vendor\bin\phinx migrate -e development
```

Migration `20260813010000_hr_demo_fixtures` mengisi data berprefix `DEMO-` untuk master
organisasi, akun non-anggota UAT, absensi, cuti/izin, lembur, perjalanan dinas, payroll draft,
approval, notifikasi, audit, dan dashboard. Tidak ada akun anggota koperasi yang dibuat atau
diubah. Untuk reseed di development, rollback migration tersebut lalu migrate kembali setelah
membuat backup:

```powershell
vendor\bin\phinx rollback -e development -t 20260812100000
vendor\bin\phinx migrate -e development
```

Fixture dicatat pada `hr_demo_fixture_registry` dan tidak boleh dihapus dengan SQL manual.

Jika migration fixture sudah sempat tercatat `up` saat seed dinonaktifkan, data demo memang tidak
dibuat. Untuk mengisi demo, rollback migration fixture ke migration sebelumnya lalu jalankan
migrate kembali dengan flag `HRD_DEMO_FIXTURES_ENABLED=true`. Pada production, lakukan hanya
setelah backup tervalidasi dan persetujuan Admin; matikan flag kembali setelah migration selesai.

## 2. Admin melengkapi karyawan

1. Login sebagai Admin, pilih **Kelola HRD**, lalu buka `HRD-Karyawan`.
2. Klik **Tambah Karyawan** untuk membuat akun non-anggota atau menautkan akun lama.
3. Isi identitas, hubungan kerja, status, tanggal masuk, kontak darurat, organisasi, jadwal, BPJS, rekening, dan komponen dasar.
4. Data yang belum diketahui boleh dikosongkan; jangan mengarang departemen, jabatan, lokasi, BPJS, atau rekening.
5. Gunakan tombol **Edit** untuk melengkapi karyawan lama dan tombol ID Card untuk mencetak kartu.

Akun non-anggota dibuat dengan `noAnggota = NULL`, level `Karyawan`, verifikasi, profil employee, assignment jadwal, dan role `employee` dalam satu transaksi.

## 3. Login karyawan

1. Logout dari Admin.
2. Login memakai nomor pekerja dan password sementara.
3. Pada perangkat baru, masukkan OTP dari email.
4. Karyawan diarahkan ke `HRD-Dashboard` dan tidak mendapatkan menu koperasi.

### Login-as untuk uji coba Admin

Pada mode development, Admin dapat menekan tombol **Login as** pada baris karyawan aktif. Alur ini hanya mengganti session sementara, tidak mengubah password, OTP, JWT, role, atau data akun. Gunakan tombol **Kembali ke Admin** pada banner kuning untuk mengakhiri sesi uji coba.

Untuk mengaktifkan sementara pada production/demo, tambahkan `HRD_IMPERSONATION_ENABLED=true` pada environment. Setelah pengujian selesai, kembalikan ke `false` atau hapus variabel tersebut.

## 4. Absensi

1. Buka `HRD-Absensi`.
2. Saat halaman dibuka, browser otomatis meminta izin kamera dan lokasi. Izinkan keduanya.
3. Pastikan video webcam tampil, lalu klik **Ambil Foto**. Foto harus diambil dari webcam; unggah file tidak digunakan.
4. Jika browser memblokir kamera/lokasi, klik **Coba Lagi Kamera** atau **Coba Lagi** pada panel lokasi. Tanpa foto dan lokasi, tombol absensi tetap tidak aktif.
5. Jika lokasi kerja memiliki geofence, absensi di luar radius akan ditolak. Jika radius belum dikonfigurasi, koordinat tetap dicatat sebagai audit.
6. Klik **Absen Masuk** atau **Absen Pulang**.
7. Waktu resmi diambil dari server; waktu HP hanya metadata.

Jadwal awal adalah Senin–Jumat 08.00–17.00, istirahat 60 menit, toleransi 10 menit. Admin dapat membuka `HRD-Absensi-QR` untuk mencetak QR pintu masuk dan keluar.

## 5. Endpoint utama

- `HRD-Karyawan` — halaman master karyawan.
- `HRD-Karyawan-Api` — daftar JSON.
- `HRD-Karyawan-Detail-Api?key={id}` — detail untuk edit.
- `HRD-Karyawan-CRUD` — POST tambah.
- `HRD-Karyawan-Update` — POST ubah.
- `HRD-Karyawan-IDCard?key={id}` — ID Card HTML cetak.
- `HRD-Absensi` — absensi mandiri.
- `HRD-Absensi-Api` — status, riwayat, jadwal, dan ringkasan JSON.
- `HRD-Absensi-CheckIn` / `HRD-Absensi-CheckOut` — POST mutasi.
- `HRD-Absensi-QR` — lembar QR masuk/pulang untuk Admin.

Mutasi tanpa CSRF menghasilkan 419, tanpa permission 403, method salah 405, konflik 409, dan validasi 422.

## 6. Verifikasi

```powershell
vendor\bin\phpunit development\tests\HRD --testdox
Get-ChildItem app\HRD,development\tests\HRD,db\migrations -Recurse -File -Filter *.php |
    ForEach-Object { php -l $_.FullName }
vendor\bin\phinx status -e development
graphify update .
```

Uji migration `down/up` pada database lokal/development setelah membuat backup tervalidasi.
Database `testing` bukan gate untuk eksekusi berikutnya; test yang membutuhkan fixture khusus
boleh tetap skip bila database tersebut tidak disiapkan.

```powershell
vendor\bin\phinx rollback -e development -t 20260810050000
vendor\bin\phinx migrate -e development
```

Simpan dump dan SHA-256 backup di luar repository. Kosongkan `ACCESS_DYNAMIC_GROUPS` untuk
rollback runtime ke adapter legacy sebelum memulihkan schema/mapping.

## 7. Batas implementasi

Koreksi/approval absensi, status otomatis dari Cuti/Izin/Dinas, kalender libur, QR dinamis bertanda tangan, admin monitor, retention foto, dan integrasi Payroll belum dianggap selesai. Perhitungan dasar 173 jam dan potongan gaji berada di modul Payroll; absensi hanya menyediakan menit yang dapat diaudit.

## 8. Migration production tanpa terminal

Jika hosting tidak menyediakan terminal, gunakan runner web hanya sementara:

1. Atur `MIGRATION_WEB_ENABLED=true` dan `MIGRATION_WEB_SECRET` minimal 32 karakter acak pada environment production.
2. Login sebagai `Admin`, buka `Migration-Web`, masukkan secret, lalu jalankan setelah backup database.
3. Runner memakai database aktif dari `.env`, mengunci proses agar tidak berjalan bersamaan, dan hanya menjalankan migration pending Phinx.
4. Setelah selesai, segera ubah `MIGRATION_WEB_ENABLED=false` atau hapus secret. Jangan menaruh secret pada URL, commit, screenshot, atau log.

Insiden lama—array-to-string, CSRF dari bentuk request, menu hilang, halaman menghasilkan JSON, path cache Blade, dan kegagalan berstatus HTTP 200—tetap dicatat pada rencana 04A dan sudah dilindungi oleh runtime test.

Jika setelah membuka runner migration atau melakukan switch workspace muncul pesan **Silakan login terlebih dahulu** padahal akun Admin masih aktif, muat ulang halaman dan login ulang pada domain production yang sama. Runtime sekarang menormalisasi session Admin berbentuk object maupun array; jangan mencampur host/domain login dan host/domain aplikasi karena cookie session dapat berbeda.

Jika switch menampilkan pesan generik **Terjadi kesalahan pada layanan HRD**, periksa status
`HrWorkspacePreferences` atau tabel `hr_account_preferences`. Insiden development 9 Agustus
2026 terjadi karena migration tersebut masih `down` meskipun migration HRD yang lebih baru sudah
`up`. Jalankan kembali seluruh migration pending dan pastikan status akhirnya `up`. Session kini
tetap dapat berpindah workspace ketika penyimpanan preferensi opsional gagal; kegagalan database
dicatat sebagai `[HRD workspace preference]` pada log PHP.

## 9. Pengujian integrasi opsional

Test penuh dapat dijalankan tanpa kredensial dan akan melewati smoke login eksternal secara aman.
Untuk mengaktifkan test tersebut pada database/host pengujian, isi environment berikut dengan
akun fixture khusus—jangan memakai atau menulis kredensial production ke repository:

```text
LOGIN_UNIT_ACCOUNT_ID=
LOGIN_SMOKE_BASE_URL=
LOGIN_SMOKE_TURNSTILE_TOKEN=
LOGIN_SMOKE_USERNAME=
LOGIN_SMOKE_PASSWORD=
```

Laporan XLSX dapat diuji dari menu **Laporan HRD**, pilih periode maksimal 93 hari, lalu klik
**Download Excel**. Payroll masih berstatus draft; tombol slip gaji final belum boleh dianggap
tersedia sampai finalisasi payroll dan endpoint slip terotorisasi selesai.

### Tes browser dan visual

Setiap agent yang menjalankan pemeriksaan browser, visual, responsif, atau alur pengguna wajib
memakai `agent-browser`. Gunakan session Admin yang sudah tersimpan agar tidak login berulang:

```powershell
powershell -ExecutionPolicy Bypass -File development/scripts/browser/Use-AdminSession.ps1 -Route HRD-Karyawan
```

Ganti `HRD-Karyawan` dengan route modul yang sedang diuji. Satu sesi hanya menguji satu modul.
Jika halaman kembali ke Login, perbarui session menggunakan akun demo pada `development/AkunDemo.md`:

```powershell
$env:E2E_ADMIN_USERNAME='000000'
$env:E2E_ADMIN_PASSWORD='admin'
npm --prefix development run browser:auth
```

Setelah state diperbarui, jalankan kembali helper `agent-browser`. Jangan commit atau tampilkan isi
`development/tests/browser/.auth/admin.json`. Playwright boleh dijalankan sesudahnya sebagai regresi otomatis,
tetapi tidak menggantikan pemeriksaan visual `agent-browser`. Prosedur lengkap dan urutan modul
ada di `development/Rencana/15-BROWSER-TEST-PER-MODUL.md`.

## 10. Menjalankan rangkaian redesign

Redesign dijalankan setelah tahap `90` dan sebelum UAT `99`. Kerjakan satu file rencana per
agent dan berhenti setelah handoff:

```text
14A -> 14B -> 14C -> 14D -> 14E -> 14F -> 16A -> 16B -> 16C -> 16D -> 16E -> 16F -> 16G -> 14G -> 14H -> 99
```

Skill `redesign-existing-projects` sudah dipasang untuk user Codex saat audit `14A`. Pada mesin
atau user lain, instal revisi terpin memakai skill `skill-installer` sesuai
`development/Rencana/REDESIGN/UPSTREAM-LOCK.md`, lalu mulai sesi agent baru.

Sebelum menjalankan tahap:

```powershell
graphify query "tahap redesign yang akan dijalankan dan area UI terkait" --budget 4000
$skill = "$env:USERPROFILE\.codex\skills\redesign-existing-projects\SKILL.md"
Get-FileHash -Algorithm SHA256 -LiteralPath $skill
```

Hash wajib sama dengan nilai pada lock. Mulai tahap berikutnya dengan:

```text
Jalankan development/Rencana/14C-SHELL-NAVIGASI-HRIS.md saja, lalu berhenti dan berikan rekomendasi tahap selanjutnya.
```

Jangan langsung menjalankan beberapa tahap karena ownership, baseline, dan regresinya sengaja
dipisahkan. Tahap `14A` dan `14B` sudah selesai; tahap aman berikut adalah `14C`.

## 11. Hardening production tanpa SSH

Urutan kerja terbaru: `17A` migration/backup/rollback → `18A` katalog panduan → `18B` screenshot
dan anotasi → `18C` halaman panduan → `18D` copy status → `18E` penghapusan Driver.js → `18F`
regresi panduan → upload manual FTP/File Manager → `17F` security/UAT. Untuk deployment,
backup harus berhasil
dan terverifikasi sebelum migration. Jika binary `mysqldump`/`mysql` atau folder backup privat tidak
tersedia, hentikan proses.

Migration Web menyediakan **Migrasi Pending**, **Rollback Batch Terakhir**, **Buat Backup Sekarang**,
**Download Backup**, dan **Pulihkan Backup Terakhir Terverifikasi**. Aktifkan flag dan secret hanya
selama operasi, lalu matikan kembali. Migration total berarti seluruh pending migration, bukan reset
database.

## 12. Manifest upload production tanpa Git/SSH

Peta file yang boleh dipilih untuk upload manual ada di [README root](../README.md). Kode
aplikasi berada di root repository; seluruh `development/` tetap lokal dan tidak di-upload.
Runtime wajib mencakup `app/`, `router/`, `assets/`, `db/`, `views/`, `vendor/`, `Link.php`, `index.php`,
`env.php`, `phinx.php`, `bank.json`, `favicon.svg`, `.htaccess` (bila dipakai), manifest
Composer, dan lisensi. Route dan middleware authorization pusat berada di `router/`.

Jangan mengunggah atau menimpa `.env`, `upload/`, `cache/`, `export/`, `ttd.json`, `jum.json`,
folder konfigurasi hosting, backup production, data user, `.git/`, `.agents/`, `.codex/`,
`.vscode/`, `graphify-out/`, seluruh `development/`, dump database, kredensial, atau file
cache lokal. `development/` berisi semua rencana, test, referensi, script, Node/Playwright,
arsip, dan scratch.

### Urutan praktis

1. Backup dari `Migration-Web`, download dan simpan SHA-256 di tempat aman.
2. Upload manifest release tanpa mengganti `.env`/data production.
3. Pastikan binary backup dan `MIGRATION_WEB_BACKUP_DIR` tersedia di luar web root.
4. Aktifkan `MIGRATION_WEB_ENABLED` dan secret kuat sementara.
5. Untuk demo HRIS sementara, set `HRD_DEMO_FIXTURES_ENABLED=true` dan
   `HRD_IMPERSONATION_ENABLED=true`, lalu jalankan **Migrasi Pending**. Akun demo dibuat sebagai
   non-anggota; gunakan `Login as` Admin dan jangan membagikan kredensialnya.
6. Uji login, workspace, halaman HTML, API, dan logout.
7. Setelah demo selesai, set `HRD_DEMO_FIXTURES_ENABLED=false`,
   `HRD_IMPERSONATION_ENABLED=false`, dan matikan flag/secret Migration Web.

Jika backup gagal, Migration Web sekarang membuat `migration-web-diagnostics.jsonl` di folder
`MIGRATION_WEB_BACKUP_DIR` dan menampilkan blok **Log diagnosis terakhir**. Gunakan tombol
**Salin log diagnosis**, lalu kirimkan seluruh teksnya. Log tidak berisi password, secret, atau isi SQL.
Jika file log tidak dapat dibuat, teks diagnosis pada halaman tetap dapat disalin; periksa permission
folder backup dan pastikan PHP dapat menulis ke folder tersebut.

Diagnosis terakhir juga disimpan atomik sebagai `migration-web-diagnostic-latest.json`, sehingga
diagnosis baru tetap terbaca walaupun file histori JSONL sudah berisi kegagalan sebelumnya. Jangan
menghapus file JSONL untuk memaksa refresh; cukup muat ulang halaman setelah operasi selesai.

Kegagalan saat menjalankan migration atau rollback juga dicatat pada file yang sama. File operasi
`migration-web-operations.jsonl` menyimpan `diagnostic_id` agar setiap kegagalan dapat dicocokkan
dengan detail teknisnya.

## 13. Panduan penggunaan dan status demo

Panduan dibuka saat diperlukan dari menu **Panduan**, bukan muncul sebagai tour otomatis. Daftar
dan pencarian panduan tersedia di `HRD-Guide`; detail langkah tersedia di `HRD-Guide-Detail`.
Screenshot produksi hanya boleh dipasang setelah disanitasi dan diberi kotak/panah langsung pada
PNG menggunakan Python/Pillow di tahap 18B. Setiap langkah yang memiliki gambar harus menyediakan
varian desktop/mobile dan manifest checksum. Dashboard Admin/management menampilkan status fitur
dengan bahasa yang mudah dipahami;
anggota dan karyawan ESS tidak melihat gap internal.

Setiap agent tetap menjalankan Graphify sebelum membaca source. Pemeriksaan visual/e2e wajib memakai
`agent-browser` dengan session scope yang sesuai; Playwright tidak menggantikan pemeriksaan visual.

## 14. Upload release manual melalui FTP atau File Manager

Project tidak lagi menyediakan upload ZIP atau updater yang menimpa file melalui web. Upload
release dilakukan dengan cara biasa memakai FTP atau File Manager hosting.

Sebelum mengganti file:

1. Buka **Migration Web** sebagai Admin dan buat backup database terverifikasi.
2. Download backup dan simpan checksum di tempat aman di luar repository.
3. Upload file release ke folder aplikasi production secara bertahap.
4. Jangan menimpa `.env` production, folder `upload/`, backup, cache Blade, atau data user.
5. Pastikan seluruh file runtime dari [README root](../README.md) berasal dari release yang sama.
6. Setelah file selesai diunggah, buka halaman utama dan lakukan smoke test login, HTML, API,
   sidebar, dan halaman penting.
7. Jika release membawa migration, kembali ke **Migration Web** dan pilih **Migrasi Pending**.
8. Jika hasil tidak sesuai, hentikan proses dan pulihkan file release dari backup hosting/FTP,
   lalu gunakan **Rollback Batch Terakhir** atau **Pulihkan Backup Terakhir** sesuai jenis masalah.

Upload file dan migration database adalah dua langkah terpisah. Jangan mengaktifkan migration web
lebih lama dari yang diperlukan dan jangan menyimpan secret pada URL, screenshot, log, atau repository.
