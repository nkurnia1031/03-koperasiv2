# Rencana Tes Browser Per Modul

> Status 12 Agustus 2026: fondasi `agent-browser`, Playwright, dan sesi persisten tersedia. Smoke
> test Karyawan, shell HRIS, dan sebagian koperasi anggota sudah dijalankan. CRUD penuh,
> role matrix, visual empat viewport, serta modul Absensi sampai Payroll belum lengkap.

## Tujuan

Menguji aplikasi lewat browser secara bertahap, satu sesi hanya untuk satu modul atau satu bagian kecil.

## Prinsip

- Satu sesi = satu modul saja.
- Jangan campur `Karyawan` dengan `Absensi`, atau `Payroll` dengan `Dinas`.
- Urutan uji dalam tiap sesi: tampil data -> cari/filter -> detail -> tambah -> edit -> hapus/arsip -> restore bila ada.
- Jika modul read-only, berhenti pada langkah terakhir yang memang tersedia.
- Pakai akun dari `AkunDemo.md` sesuai kebutuhan role.
- Pemeriksaan browser dan visual selalu memakai `agent-browser`; satu session hanya untuk satu
  modul. Jangan menggantinya dengan klaim berdasarkan render test atau screenshot lama.

## Model Pengujian Yang Dipakai

Pengujian dibagi menjadi empat lapisan agar cepat sekaligus tetap menemukan masalah nyata:

1. PHPUnit dan integration test untuk service, permission, transaksi, dan database.
2. Contract test HTTP untuk membedakan halaman HTML, API JSON, redirect, CSRF, dan status HTTP.
3. `agent-browser` sebagai alat wajib untuk alur pengguna, debugging, dan pemeriksaan visual
   pada viewport desktop, tablet, dan mobile.
4. Playwright untuk assertion otomatis yang stabil, screenshot/trace kegagalan, dan regresi
   berulang per modul.

Alur yang sudah stabil boleh ditambahkan ke Playwright, tetapi acceptance browser tetap belum
lulus sebelum alur tersebut diperiksa melalui `agent-browser`.

Setiap test file hanya memiliki satu modul. Satu command test tidak boleh menjalankan modul lain.

## Sesi Login Persisten

State Admin disimpan lokal di `tests/browser/.auth/admin.json`. File ini berisi cookie/token dan diabaikan Git. Jangan menyalin atau commit file tersebut.

Bootstrap atau perbarui sesi hanya jika state belum ada atau sudah kedaluwarsa:

```powershell
$env:E2E_ADMIN_USERNAME='000000'
$env:E2E_ADMIN_PASSWORD='admin'
npm run browser:auth
```

Setelah sesi tersedia, agent wajib memuat state tersebut dan tidak login ulang. Gunakan helper:

```powershell
powershell -ExecutionPolicy Bypass -File scripts/browser/Use-AdminSession.ps1 -Route HRD-Karyawan
```

Atau gunakan langsung:

```powershell
agent-browser --session kjppt-admin state load tests/browser/.auth/admin.json
agent-browser --session kjppt-admin open http://localhost/2024/panel.koperasi-ppt.com/HRD-Karyawan
```

Jika halaman kembali ke `Login`, state dianggap kedaluwarsa. Perbarui dengan `npm run browser:auth`
memakai akun Admin dari `AkunDemo.md`, lalu ulangi helper `agent-browser`. Bootstrap auth bukan
pengganti tes modul. Kredensial hanya boleh dibaca dari environment dan tidak ditulis ke source,
log, screenshot, atau handoff.

## Command Yang Tersedia

```powershell
npm install
npm run browser:auth
npm run browser:karyawan
npm run browser:karyawan:desktop
npm run browser:karyawan:mobile
npm run browser:report
```

`npm run browser:karyawan` menjalankan satu modul pada tiga viewport. Untuk menghemat waktu ketika hanya memeriksa satu ukuran, gunakan command desktop atau mobile.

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
9. Cek pesan sukses, validasi, dan error.
10. Refresh halaman untuk memastikan data tetap konsisten.
11. Catat screenshot dan defect sebelum pindah modul.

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

## Contoh Scope Per Modul

- Karyawan: daftar, tambah, edit, nonaktif, hapus.
- Absensi: daftar, input hadir, input pulang, koreksi, pembatalan jika ada.
- Cuti: daftar, ajukan, ubah, batalkan, approve/reject bila terkait role.
- Lembur: daftar, ajukan, ubah, hapus/arsip bila tersedia.
- Dinas: daftar, ajukan, settlement, hapus/arsip bila tersedia.
- Payroll: daftar, generate, detail, finalisasi, batal jika ada.
- Koperasi anggota: daftar, detail, tambah, edit, hapus.
- Simpanan: daftar, detail, tambah, export, hapus bila memang ada.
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
