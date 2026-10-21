# Pengujian Browser

## CI quality gates

GitHub Actions menjalankan dua gate otomatis pada push, pull request, dan workflow dispatch:

- PHPUnit seluruh `development/tests/` dengan PHP 8.2, tanpa koneksi database aplikasi.
- Playwright Chromium untuk kontrak browser helper HRIS pada HTML dan respons sintetis.

Gate Playwright ini memeriksa DOM browser sungguhan untuk refresh tabel/fragment, penolakan saat
respons menandai redirect login, pemulihan state loading, dan prioritas kolom aksi. Ia tidak
menjalankan login atau halaman aplikasi penuh. Suite yang membutuhkan Laragon, database lokal,
atau sesi admin tetap memakai alur modular di bawah; hasil CI tidak menggantikan verifikasi
aplikasi atau UAT manual.

Padanan lokal untuk gate browser:

```powershell
npm --prefix development ci
npx --prefix development playwright install chromium
npm --prefix development run ci:playwright
```

Playwright menjadi runner deterministik utama untuk pilot UAT payroll (#11–#13). Config khususnya
adalah `development/playwright.uat.config.js`; suite mendatang berada di `development/tests/uat/`.
Runner dan direktori sudah disiapkan, tetapi penulisan script UAT ditunda sampai pengguna meminta
untuk melanjutkannya. Suite di `tests/browser/` tetap memakai command dan scope yang ada.

Jalankan app Laragon secara lokal sebelum nanti menjalankan suite deterministik dari root repo:

```powershell
npm --prefix development install
npm --prefix development run uat:playwright
```

Runner hanya menerima URL HTTP localhost tanpa kredensial, query, atau fragment. Runner memakai
setting Playwright yang sudah ada, satu worker tanpa retry, dan direktori output terpisah di
`development/test-results/uat-playwright/` serta `development/playwright-report/uat-playwright/`.
Runner tidak menyalakan app. Di Windows, Playwright berjalan dengan Node.js lokal tanpa WSL.
Jangan menjalankan command UAT sampai pengguna membuka kembali pekerjaan dan script suite tersedia.

## Gerbang persetujuan untuk tes manual

Gunakan tes end-to-end manual yang kontekstual hanya jika hasil Playwright terasa janggal, ada gap
alur pengguna yang belum tercakup, atau pertanyaan visual/interaksi membutuhkan penilaian manusia.
Kegagalan Playwright tidak otomatis mengizinkan tes manual.

Sebelum setiap tes manual:

1. Buat satu issue GitHub khusus untuk tes tersebut. Jangan menggabungkan beberapa skenario manual
   dalam satu tiket atau memakai issue suite otomatis sebagai tiket persetujuannya.
2. Catat alasan, skenario, actor/role, prasyarat, hasil yang diharapkan, scope data/browser,
   langkah, bukti yang dikumpulkan, batas cleanup, dan kondisi berhenti.
3. Minta izin eksplisit pengguna untuk menjalankan issue itu. Catat persetujuan dan tanggalnya di
   issue. Pembuatan tiket atau izin untuk tes lain tidak mengizinkan tes ini.
4. Tanpa izin, biarkan status `NOT_RUN` / `AWAITING_USER_APPROVAL`; jangan buka browser untuk tes itu.

Setelah izin diberikan, `agent-browser` boleh dipakai untuk interaksi kontekstual tersebut. Hasil
Playwright tidak menggantikan tes manual terpisah yang disetujui untuk tujuan visual/kontekstual.
Hasil manual juga tidak menggantikan assertion regresi deterministik.

## Bukti untuk pemeriksaan browser yang disetujui

Screenshot adalah bukti visual, bukan bukti bahwa fitur bekerja. Untuk action manual yang sudah
disetujui, catat dan periksa:

1. actor, role, permission, dan prasyarat;
2. action click/type/select/submit yang nyata melalui browser;
3. method, status, dan content type request;
4. loading, disabled, validasi, toast/pesan inline, redirect, serta state DOM/data;
5. persistence setelah membuka detail atau refresh;
6. setidaknya satu jalur invalid atau denied yang relevan;
7. screenshot aman setelah state akhir tercapai.

Jangan mengganti action pengguna dengan `fetch`, penulisan langsung ke database, atau screenshot
dari sesi lama. Untuk CRUD, gunakan data sintetis bertanda dan cleanup eksplisit. Jangan menghapus
data production, keuangan, audit, atau payroll final demi hasil hijau. Jika kemampuan belum ada,
catat `NOT_AVAILABLE` alih-alih mensimulasikan perubahan yang berhasil.

Session Admin tersimpan di `development/tests/browser/.auth/admin.json` dan tidak boleh di-commit.
Gunakan kembali melalui `development/scripts/browser/Use-AdminSession.ps1`; jangan login lagi
selama session masih valid. Jika kedaluwarsa, gunakan login demo dari `development/AkunDemo.md`.
Jangan menyalin kredensial ke source, log, screenshot, atau handoff.

Untuk issue manual yang sudah disetujui, helper dapat membuka route dalam scope, contohnya:

```powershell
powershell -ExecutionPolicy Bypass -File development/scripts/browser/Use-AdminSession.ps1 -Route HRD-Payroll
```

Jalankan `npm --prefix development run browser:auth` hanya jika session tersimpan belum ada atau
sudah kedaluwarsa; berikan kredensial demo melalui environment lokal. Helper menggunakan session
browser `kjppt-admin`. Route dan action harus tetap di dalam cakupan issue manual yang disetujui.

Suite browser modular yang sudah ada tetap dapat dijalankan satu per satu, misalnya:

```powershell
npm --prefix development run browser:karyawan
```

## Fixture Playwright route anggota #28

Jalankan alur guest/Admin dan write/persistence anggota pada schema lokal terisolasi:

```powershell
npm --prefix development run browser:access-security:fixture
```

Fixture menyalin struktur tabel dari database lokal yang ditentukan `.env`, tanpa menyalin
record. Setup awal hanya menerima schema lokal dengan prefix khusus issue #28 dan memastikan
tabel fixture kosong sebelum membuat akun sintetis. Pada pemakaian ulang, helper memeriksa marker,
ID dan identitas akun sintetis, hash password Admin, kredensial lokal, serta grant superadmin;
helper tidak mengubah record yang sudah ada. Akun Admin dan anggota bersifat sintetis; kredensial
serta session browser disimpan di `tests/browser/.auth/` yang di-ignore Git. Runner menyalakan PHP
built-in server di localhost dengan `DB_NAME` diarahkan ke schema fixture, menyiapkan katalog
permission dari `/router`, lalu menjalankan setup session, suite `browser:access-role`, dan suite
`browser:access-security` pada desktop/tablet/mobile. Ini tetap tes otomatis Playwright; tidak menjalankan UAT manual.

`E2E_BASE_URL` dan `E2E_BROWSER_CHANNEL` dapat mengubah default Playwright bersama. Simpan
screenshot, video, dan trace di direktori test output yang di-ignore; buka laporan HTML dengan
`npm --prefix development run browser:report`.

## Login-as anggota koperasi

Verifikasi alur Login-as memakai akun Admin dan anggota sintetis pada schema disposable yang
sama, tanpa menyalin record dari database sumber:

```powershell
npm --prefix development run browser:member-impersonation:fixture
```

Runner memakai prefix schema issue #28, seeder role anggota yang dibatasi pada fixture itu, serta
session Playwright sintetis tersendiri. Tes memeriksa tombol lokal, penolakan host non-lokal,
peralihan ke Beranda anggota, larangan membuka daftar Admin sebagai anggota, persistensi banner,
pemulihan sesi Admin, keyboard, dan viewport mobile. Runner tidak membuka atau mengubah database
development aktif dan tidak menjalankan UAT manual.
