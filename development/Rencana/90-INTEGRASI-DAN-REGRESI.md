# Integrasi Seluruh Modul dan Regresi Koperasi

> Status: **baseline integrasi selesai (8 Agustus 2026)**. Router HRD sekarang fail-safe,
> tipe respons HTML/JSON/file terpisah, login/workspace terintegrasi, batas anggota eksplisit,
> dan export XLSX absensi dapat diunduh. Hardening 9 Agustus 2026 menambahkan sinkronisasi
> keputusan approval transaksional ke Cuti, Lembur, dan Perjalanan Dinas.

`depends_on: [02-FONDASI-MODUL-HRD, 03-IDENTITAS-ROLE-DAN-AKSES, 04-MASTER-KARYAWAN-DAN-ORGANISASI, 05-APPROVAL-AUDIT-DAN-NOTIFIKASI, 06-WORKSPACE-SWITCH-DAN-NAVIGASI, 07-ABSENSI-DAN-JADWAL-KERJA, 08-CUTI-DAN-IZIN, 09-LEMBUR, 10-PERJALANAN-DINAS-DAN-SETTLEMENT, 11-PAYROLL-DAN-SLIP-GAJI, 12-DASHBOARD-LAPORAN-DAN-EXPORT, 13-EMPLOYEE-SELF-SERVICE]`

## Hasil akhir

Seluruh modul terpasang ke router/session/layout proyek, migration dan permission konsisten, workspace switch bekerja, serta fitur koperasi lama tetap berjalan. Ini satu-satunya agent yang boleh mengubah file pusat untuk integrasi HRD.

## Graphify dan konteks

```powershell
graphify query "integrasi module registry Link.php index.php session login layout sidebar route authorization seluruh HRD" --budget 5000
graphify path "Link.php" "sidebar/Anggota.blade.php"
graphify path ".ProsesLogin()" ".Dashboard()"
```

Mulai dari semua handoff, bukan membaca seluruh source modul. Baca `Link.php`, `index.php`, login/session, layout/sidebar, kernel adapter, Identity adapter, dan file yang disebut handoff. Jika handoff tidak lengkap, kembalikan ke agent asal.

## Ownership

`owned_paths`:

- `Link.php`
- `index.php`
- `app/Master.php` hanya hook login/session/workspace minimum
- `app/Anggota.php` dan `app/AnggotaController.php` hanya filter membership eksplisit yang disyaratkan Identity
- `views/Layout/html.blade.php`
- `views/Layout/sidebar/**` untuk pemasangan switch/registry tanpa redesign koperasi
- `development/tests/HRD/Integration/**`
- file konfigurasi/bootstrap kecil yang memang diperlukan kernel

`forbidden_paths`: service/schema internal modul yang sudah dihandoff, migration lama, data/upload produksi, `.env`, `vendor/`. Jangan mengubah aturan bisnis internal modul atau melakukan refactor kosmetik controller lama.

## Integrasi wajib

1. Merge `RouteRegistry` ke `$route` lama setelah route koperasi dimuat; duplikasi adalah startup/test error.
2. Di dispatcher, validasi HTTP method, session, CSRF untuk mutasi, dan permission HRD. Route lama tetap memakai akses lama sampai dimigrasikan terpisah.
3. Setelah login/OTP berhasil, muat role aktif dan tentukan workspace melalui `WorkspaceContext`; rotasi CSRF.
4. Render workspace switch dan sidebar HRD dari NavigationRegistry. Sidebar koperasi lama tidak dipindahkan ke modul HRD.
5. Terapkan filter anggota eksplisit sehingga account employee dengan `noAnggota = NULL` tidak masuk daftar/statistik/transaksi anggota. Audit semua query anggota yang sebelumnya hanya mengecualikan `Admin/Management`.
6. Seed permission dari seluruh manifest dan role mapping secara idempotent.
7. Susun migration order berdasarkan timestamp yang dialokasikan; cek FK prerequisite dan rollback reverse dependency.
8. Pastikan error domain/validation/authorization menjadi pesan HTML/JSON ramah; PDO/SQL tetap masuk log tersensor.

## Langkah implementasi

1. Validasi seluruh handoff/manifest/migration sebelum cherry-pick atau merge.
2. Integrasikan kernel ke route dispatcher, lalu authorization/method/CSRF.
3. Integrasikan login/session/workspace, kemudian navigation/layout.
4. Terapkan adapter identity/filter membership dengan patch sekecil mungkin.
5. Seed permission dan jalankan contract/event/migration audit.
6. Jalankan test berlapis dari modul, integration, lalu regresi koperasi dan UI.

## Kegagalan dan keamanan

- Jika kontrak antarmodul berbeda, perbaiki di branch pemilik domain; jangan menyisipkan konversi tersembunyi di dispatcher.
- Jangan deploy atau menjalankan migration production dari tugas integrasi.
- Jangan mencetak secret, data gaji, KTP, rekening, atau foto pada log/test artifact.
- Kegagalan satu modul tidak boleh membuat route koperasi hilang; fail closed hanya untuk route HRD yang invalid.

## Audit kontrak

- Jalankan validator manifest: nama module/route/permission unik, class/handler ada, method valid, semua POST/PUT/DELETE memiliki permission.
- Cocokkan event producer/consumer: Leave/Trip→Attendance, Attendance→Overtime, sumber approved/verified→Payroll, seluruh modul→Reporting/ESS.
- Cocokkan status enum/string antara migration, service, query DTO, dan test.
- Pastikan tidak ada module agent mengubah file milik modul lain atau menyalin identity data ke transaksi.
- Pastikan no external provider dipanggil pada v1.

## Regresi wajib

Uji paling sedikit:

- login password, OTP device baru/dikenal, logout, reset password, session revoke;
- anggota dapat membuka Profil, Simpanan, Tabungan Umroh, Surat Kuasa, dan Saran;
- admin dapat membuka anggota, pegawai lama, simpanan, paket/jadwal/tabungan Umroh, Buku 16, log, session;
- account nonanggota HRD tidak mendapat nomor/saldo/menu anggota;
- user dual-access dapat switch dua arah tanpa logout; role dicabut langsung kehilangan akses;
- route koperasi tidak berubah method/URL dan export lama tetap berjalan;
- 403/404/405/419 tidak menampilkan placeholder gambar atau logout loop untuk endpoint HRD.

## Acceptance criteria

- Fresh migration dan `up/down/up` seluruh blok berhasil pada database lokal/development setelah
  backup tervalidasi. Database testing bersifat opsional dan tidak menjadi gate lanjutan.
- Semua manifest, unit, endpoint, integration, authorization, dan regression test lulus.
- Tidak ada route/menu duplikat atau endpoint mutasi tanpa CSRF/permission.
- Tidak ada query anggota yang memasukkan nonmember berdasarkan asumsi level.
- Tidak ada perubahan data koperasi saat hanya berpindah workspace.
- Desktop/mobile sidebar dan switch tetap dapat digunakan.

## Verifikasi dan handoff

Jalankan `composer dump-autoload` bila diperlukan, `php -l` seluruh PHP berubah, PHPUnit penuh, migration fresh dan `up/down/up`, smoke endpoint, lalu `graphify update .`. Handoff ke `14A` berisi commit integrasi, migration order final, seed command, hasil regresi, known issues, dan rollback teknis. Jangan deploy dari tugas ini.

## Implementasi aktual dan handoff ke Tahap 14A

- `HrdBootstrap` mengompilasi manifest secara fail-safe. Manifest HRD yang rusak dicatat ke
  server log tanpa menghilangkan route koperasi.
- Route tidak dikenal menghasilkan halaman HTML 404 atau envelope JSON 404 sesuai kontrak,
  bukan placeholder gambar. Runtime juga membedakan respons HTML, JSON, redirect, dan file.
- Login/OTP merotasi session ID dan CSRF, lalu memilih workspace berdasarkan permission dan
  preferensi akun. Switch memakai permission akses workspace serta tetap memvalidasi target.
- Daftar dan transaksi anggota utama memakai `noAnggota IS NOT NULL AND noAnggota <> ''`;
  akun karyawan non-anggota tidak dianggap anggota hanya karena mempunyai akun login.
- Laporan absensi memiliki download XLSX melalui `HRD-Reporting-Attendance-XLSX`, dibatasi
  maksimal 93 hari dan permission `hrd.report.export`.
- Migration HRD berhasil diuji rollback/migrate ulang pada database `testing`. Seluruh test
  aplikasi lulus; test login OTP/cURL yang memerlukan fixture atau kredensial eksternal hanya
  berjalan bila environment pengujian disediakan.

### Batas yang tidak boleh disembunyikan

- Keputusan final kini menyinkronkan `hr_leave_requests`, `hr_overtime_requests`, dan
  `hr_business_trips` melalui handler domain dalam transaksi yang sama. Ketidakcocokan source
  link menggagalkan seluruh keputusan agar workflow dan data sumber tidak berbeda.
- Payroll masih draft. Sumber lembur approved dan settlement verified sudah masuk secara
  idempotent; BPJS, TER PPh21 Januari-November, dan potongan kekurangan jam tersedia melalui
  policy versioned. Finalisasi, rekonsiliasi Desember, slip PDF, dan endpoint download slip
  belum boleh ditampilkan sebagai fitur selesai.
- Smoke HTTP dan browser automation sudah tersedia sebagai bukti tambahan. Cakupannya belum
  penuh; regresi visual desktop/mobile final tetap menjadi tanggung jawab `14H`.

Catatan eksekusi 12 Agustus 2026: rangkaian redesign `14A`-`14H` sudah diselesaikan sesuai
handoff masing-masing. Tahap 15/16 tidak dijalankan dalam sesi ini.

Rekomendasi setelah sinkronisasi 12 Agustus 2026: `14A`-`14D` sudah tersedia, sedangkan
`14E/14F` masih parsial. Tutup keduanya, jalankan `16A`–`16F`, lalu `14G`, `14H`, dan
`99-UAT-ROLLOUT-DAN-HANDOFF.md`. Jangan memulai rollout production sebelum regresi visual
lulus dan batas payroll, scope approver, serta fitur domain yang belum lengkap diputuskan.
## Handoff berikutnya

Integrasi regresi tidak langsung menuju 99. Setelah 90, jalankan rangkaian akses dinamis sampai
`16G-MIGRASI-LINK-KE-ROUTE-CATALOG.md`, kemudian rangkaian pre-production hardening
`development/Rencana/17A-MIGRATION-WEB-BACKUP-ROLLBACK.md` sampai `17F-INTEGRASI-SECURITY-UAT-HANDOFF.md`.
Production tetap NO-GO sampai restore drill dan security gate lulus.
