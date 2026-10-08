# Manifest Inventaris Capture dan Kontrak Output (Tahap 18B)

Tanggal: **15 Agustus 2026**  
Status: **Evidence-Safe Capture Manifest Validated** (Sumber Kebenaran Inventaris Capture 18B)  
Standar Viewport Wajib: **Desktop: 1440x900 px** | **Mobile: 390x844 px** (Tambahan `360x800 px` untuk uji responsif)  
Metode Anotasi: **Baked PNG via Python/Pillow** (Bebas ketergantungan SVG/JavaScript overlay pada runtime)  
Design Token Sorotan: Aksen Oranye-Merah `#D66634`, Teks Putih `#FFFFFF`, Border `#D9E2E1`

---

## 1. Ringkasan Status Alur Panduan

| ID Panduan | Judul Alur | Kategori | Rute HTML | Status Alur | Bukti Rute (Source Evidence) | Target Ready / Pending |
|---|---|---|---|---|---|---|
| `hrd-attendance` | Cara melakukan absensi | HRIS ESS | `HRD-Absensi` | **ready** *(published)* | `app/HRD/Modules/Attendance/module.php:12` | 8 ready / 0 pending |
| `hrd-dashboard` | Mengenal halaman HRIS | HRIS Admin/All | `HRD-Dashboard` | **ready** | `app/HRD/Modules/Workspace/module.php:12` | 3 ready / 0 pending |
| `hrd-employee-create` | Cara menambahkan karyawan | HRIS Admin | `HRD-Karyawan` | **ready** | `app/HRD/Modules/Identity/module.php:12` | 4 ready / 0 pending |
| `hrd-login-as` | Cara mencoba sebagai karyawan | HRIS Admin | `HRD-Karyawan` | **ready** | `app/HRD/Modules/Identity/module.php:14` | 3 ready / 0 pending |
| `hrd-leave` | Cara mengajukan cuti atau izin | HRIS ESS | `HRD-Leave` | **ready** | `app/HRD/Modules/Leave/module.php:12` | 4 ready / 0 pending |
| `hrd-overtime` | Cara mengajukan dan mencatat lembur | HRIS ESS | `HRD-Overtime` | **ready** | `app/HRD/Modules/Overtime/module.php:12` | 4 ready / 0 pending |
| `hrd-business-trip` | Cara mengajukan dinas dan laporan biaya | HRIS ESS | `HRD-BusinessTrip` | **ready** | `app/HRD/Modules/BusinessTrip/module.php:12` | 5 ready / 0 pending |
| `coop-umrah-simulation` | Cara melihat paket dan simulasi Umroh | Koperasi Anggota | `TabunganUmroh` | **ready** | `Link.php:1028` (`app/TabunganUmrohController.php:26`) | 4 ready / 0 pending |
| `coop-surat-kuasa` | Cara mengajukan surat kuasa online | Koperasi Anggota | `SuratKuasaOnline` | **ready** | `Link.php:97` (`app/SuratKuasaOnlineController.php:58,66`) | 3 ready / 0 pending |
| `coop-shu` | Cara melihat pembagian SHU | Koperasi Anggota | `SHU` | **ready** | `Link.php:1432` (`app/SHUController.php:38`) | 3 ready / 0 pending |
| `coop-admin-umrah` | Cara memverifikasi setoran tabungan Umroh | Koperasi Admin | `TabunganUmrohAdmin` | **ready** | `Link.php:1148` (`app/TabunganUmrohAdminController.php:27`) | 3 ready / 0 pending |
| `hrd-my-slip` | Cara memeriksa dan mengunduh slip gaji | HRIS ESS | `HRD-My-Slip` | **blocked** | *Rute HTML tidak ada di modul/Link.php* (`DemoReadinessCatalog.php:61-64`) | 0 ready / 0 pending |

---

## 2. Matriks Inventaris Capture dan Kontrak Target Visual Berbasis Bukti

### A. Scope TEMP-02: HRIS ESS (Employee Self Service)

#### 1. `hrd-attendance` (Cara melakukan absensi)
- **Rute HTML**: `HRD-Absensi`
- **Dispatcher**: `app\HRD\Modules\Attendance\Controllers\AttendanceController@Index` (`app/HRD/Modules/Attendance/module.php:12`)
- **View Template**: `views/Pages/HRD/Attendance/Index.blade.php`
- **Audience / Role**: Karyawan HRIS / Admin (`development/tests/browser/.auth/admin.json`)
- **State Demo**: Sensor kamera siap sintetis, koordinat geolokasi tervalidasi, riwayat presensi terisi.
- **Output Directory**: `assets/guides/hrd-attendance/` (Asset saat ini sudah lengkap 8 pasang PNG).
- **Sanitasi Data**: Preview kamera sintetis berlabel contoh (bukan foto orang nyata), koordinat GPS disanitasi.
- **Status Alur**: `ready` *(Asset Lengkap & Tervalidasi)*
- **Target Langkah & Bukti Source**:
  1. `01-buka-absensi`: Judul halaman dan panel jam server resmi.
     - **Selector**: `.kj-page.hrd-employee-page h2`, `span.badge`
     - **Source Evidence**: `views/Pages/HRD/Attendance/Index.blade.php:38-42`
     - **Target Status**: `ready`
  2. `02-izin-kamera`: Ilustrasi Pillow dialog izin kamera browser.
     - **Selector**: `Contoh dialog izin browser` (Baked visual Pillow)
     - **Source Evidence**: `views/Pages/HRD/Attendance/Index.blade.php:69,115` (Akses getUserMedia)
     - **Target Status**: `ready`
  3. `03-izin-lokasi`: Ilustrasi Pillow dialog izin lokasi browser.
     - **Selector**: `Contoh dialog izin browser` (Baked visual Pillow)
     - **Source Evidence**: `views/Pages/HRD/Attendance/Index.blade.php:75,132` (Akses geolocation)
     - **Target Status**: `ready`
  4. `04-periksa-kamera-lokasi` (`01-izin-kamera-lokasi`): Kotak penanda area foto webcam bukti absensi.
     - **Selector**: `.attendance-camera-frame`, `#attendanceCamera`
     - **Source Evidence**: `views/Pages/HRD/Attendance/Index.blade.php:59-63`
     - **Target Status**: `ready`
  5. `05-ambil-foto`: Tombol Ambil Foto di bawah pratinjau kamera.
     - **Selector**: `#capturePhotoButton`
     - **Source Evidence**: `views/Pages/HRD/Attendance/Index.blade.php:66`
     - **Target Status**: `ready`
  6. `06-pilih-jenis-absensi`: Tombol Absen Masuk dan Absen Pulang.
     - **Selector**: `#checkInButton`, `#checkOutButton`
     - **Source Evidence**: `views/Pages/HRD/Attendance/Index.blade.php:81`
     - **Target Status**: `ready`
  7. `07-tunggu-konfirmasi`: Teks petunjuk konfirmasi penyimpanan presensi hari ini.
     - **Selector**: `.card-body small.text-muted`, `#attendanceMessage`
     - **Source Evidence**: `views/Pages/HRD/Attendance/Index.blade.php:49,82`
     - **Target Status**: `ready`
  8. `08-riwayat-absensi`: Tabel Riwayat Absensi harian.
     - **Selector**: `.card .table-responsive table.table`
     - **Source Evidence**: `views/Pages/HRD/Attendance/Index.blade.php:90-93`
     - **Target Status**: `ready`

#### 2. `hrd-leave` (Cara mengajukan cuti atau izin)
- **Rute HTML**: `HRD-Leave`
- **Dispatcher**: `app\HRD\Modules\Leave\Controllers\LeaveController@Index` (`app/HRD/Modules/Leave/module.php:12`)
- **View Template**: `views/Pages/HRD/Leave/Index.blade.php`
- **Audience / Role**: Karyawan HRIS (`development/tests/browser/.auth/admin.json` atau sesi impersonasi)
- **State Demo**: Kuota saldo cuti tahunan aktif (12 hari), form pengajuan bersih, riwayat pengajuan cuti berstatus Menunggu/Disetujui.
- **Output Directory**: `assets/guides/hrd-leave/` (Raw: `development/test-results/temp/18b-hris-ess/leave/`)
- **Sanitasi Data**: Alasan cuti generik ("Keperluan Keluarga"), surat keterangan dokter dummy tanpa data medis nyata.
- **Status Alur**: `ready`
- **Target Langkah & Bukti Source**:
  1. `hrd-leave-01`: Kartu saldo cuti dan tombol Ajukan Cuti.
     - **Selector**: `button[data-target="#leaveModal"]`, `.card:has(.card-body)`
     - **Source Evidence**: `views/Pages/HRD/Leave/Index.blade.php:20,29-42`
     - **Target Status**: `ready`
  2. `hrd-leave-02`: Pemilih jenis cuti dan rentang tanggal pada modal.
     - **Selector**: `#leaveType`, `#leaveStartDate`, `#leaveEndDate`
     - **Source Evidence**: `views/Pages/HRD/Leave/Index.blade.php:83-84`
     - **Target Status**: `ready`
  3. `hrd-leave-03`: Kolom alasan cuti, unggah lampiran, dan panel estimasi saldo.
     - **Selector**: `#leaveReason`, `#leaveAttachment`, `#leavePreview`
     - **Source Evidence**: `views/Pages/HRD/Leave/Index.blade.php:85-87`
     - **Target Status**: `ready`
  4. `hrd-leave-04`: Tombol Kirim Pengajuan dan tabel riwayat pengajuan cuti/izin.
     - **Selector**: `#leaveSubmitButton`, `.card .table-responsive table.table`
     - **Source Evidence**: `views/Pages/HRD/Leave/Index.blade.php:47,90`
     - **Target Status**: `ready`

#### 3. `hrd-overtime` (Cara mengajukan dan mencatat lembur)
- **Rute HTML**: `HRD-Overtime`
- **Dispatcher**: `app\HRD\Modules\Overtime\Controllers\OvertimeController@Index` (`app/HRD/Modules/Overtime/module.php:12`)
- **View Template**: `views/Pages/HRD/Overtime/Index.blade.php`
- **Audience / Role**: Karyawan HRIS (`admin.json` / impersonasi)
- **State Demo**: Batas kuota lembur bulanan (maks 60 jam/bulan), tombol Ajukan Lembur aktif, tabel riwayat SPKL.
- **Output Directory**: `assets/guides/hrd-overtime/` (Raw: `development/test-results/temp/18b-hris-ess/overtime/`)
- **Sanitasi Data**: Uraian tugas lembur generik ("Pemeliharaan Server Berkala"), lampiran foto pekerjaan sintetis.
- **Status Alur**: `ready`
- **Target Langkah & Bukti Source**:
  1. `hrd-ot-01`: Tabel Perintah Lembur Aktif dan tombol Ajukan Lembur.
     - **Selector**: `button[data-target="#overtimeModal"]`, `.card:has(table) table`
     - **Source Evidence**: `views/Pages/HRD/Overtime/Index.blade.php:16-18,32-54`
     - **Target Status**: `ready`
  2. `hrd-ot-02`: Pemilihan perintah lembur, tanggal kerja, rencana mulai & selesai.
     - **Selector**: `select[name="order_id"]`, `input[name="work_date"]`, `input[name="planned_start"]`, `input[name="planned_end"]`
     - **Source Evidence**: `views/Pages/HRD/Overtime/Index.blade.php:108,117,123,127`
     - **Target Status**: `ready`
  3. `hrd-ot-03`: Isian jenis pekerjaan, alasan, dan catatan bukti.
     - **Selector**: `input[name="project"]`, `textarea[name="reason"]`, `input[name="evidence_notes"]`
     - **Source Evidence**: `views/Pages/HRD/Overtime/Index.blade.php:132,136,140`
     - **Target Status**: `ready`
  4. `hrd-ot-04`: Tombol Kirim Pengajuan dan tabel Riwayat Pengajuan lembur.
     - **Selector**: `#overtimeForm button[type="submit"]`, `.kj-page.hrd-employee-page > .card table.table`
     - **Source Evidence**: `views/Pages/HRD/Overtime/Index.blade.php:60-90,146`
     - **Target Status**: `ready`

#### 4. `hrd-business-trip` (Cara mengajukan dinas dan laporan biaya)
- **Rute HTML**: `HRD-BusinessTrip`
- **Dispatcher**: `app\HRD\Modules\BusinessTrip\Controllers\BusinessTripController@Index` (`app/HRD/Modules/BusinessTrip/module.php:12`)
- **View Template**: `views/Pages/HRD/BusinessTrip/Index.blade.php`
- **Audience / Role**: Karyawan HRIS (`admin.json` / impersonasi)
- **State Demo**: Daftar surat tugas SPPD aktif, tombol Buat Pengajuan Dinas, aksi klaim biaya/cetak SPPD.
- **Output Directory**: `assets/guides/hrd-business-trip/` (Raw: `development/test-results/temp/18b-hris-ess/business-trip/`)
- **Sanitasi Data**: Nomor SPPD format dummy (`SPPD/2026/08/001`), kota tujuan contoh, kwitansi/struk biaya transportasi sintetis.
- **Status Alur**: `ready`
- **Target Langkah & Bukti Source**:
  1. `hrd-bt-01`: Halaman Perjalanan Dinas dan tombol Ajukan Dinas.
     - **Selector**: `button[data-target="#tripModal"]`
     - **Source Evidence**: `views/Pages/HRD/BusinessTrip/Index.blade.php:15-17`
     - **Target Status**: `ready`
  2. `hrd-bt-02`: Formulir nama dinas, tanggal, tujuan tugas, dan lokasi.
     - **Selector**: `input[name="trip_name"]`, `input[name="start_date"]`, `input[name="end_date"]`, `textarea[name="purpose"]`, `input[name="destination"]`
     - **Source Evidence**: `views/Pages/HRD/BusinessTrip/Index.blade.php:92,97,101,106,110`
     - **Target Status**: `ready`
  3. `hrd-bt-03`: Rincian moda transportasi darat/laut/udara, rencana hotel, dan unggah dokumen perintah.
     - **Selector**: `input[name="transport_land"]`, `input[name="hotel_plan"]`, `input[name="assignment_documents[]"]`
     - **Source Evidence**: `views/Pages/HRD/BusinessTrip/Index.blade.php:115,128,132`
     - **Target Status**: `ready`
  4. `hrd-bt-04`: Tabel Riwayat Dinas dengan tautan cetak SPPD.
     - **Selector**: `a[href*="HRD-BusinessTrip-PrintSppd"]`
     - **Source Evidence**: `views/Pages/HRD/BusinessTrip/Index.blade.php:34-73,60,65`
     - **Target Status**: `ready`
  5. `hrd-bt-05`: Tombol dan alur klaim settlement biaya riil.
     - **Selector**: `button.settlement-trip`, `a[href*="HRD-BusinessTrip-PrintSettlement"]`
     - **Source Evidence**: `views/Pages/HRD/BusinessTrip/Index.blade.php:59,63`
     - **Target Status**: `ready`

---

### B. Scope TEMP-03: HRIS Admin & Manajemen

#### 1. `hrd-dashboard` (Mengenal halaman HRIS)
- **Rute HTML**: `HRD-Dashboard`
- **Dispatcher**: `app\HRD\Modules\Workspace\Controllers\WorkspaceController@Index` (`app/HRD/Modules/Workspace/module.php:12`)
- **View Template**: `views/Pages/HRD/Workspace/Dashboard.blade.php`
- **Audience / Role**: Seluruh Pengguna HRIS / Admin (`admin.json`)
- **State Demo**: Fixture dashboard HRIS lengkap (hero workspace aktif, modul kerja, status kesiapan sistem).
- **Output Directory**: `assets/guides/hrd-dashboard/` (Raw: `development/test-results/temp/18b-hris-admin/dashboard/`)
- **Sanitasi Data**: Statistik angka sintetis, daftar nama karyawan disamarkan.
- **Status Alur**: `ready`
- **Target Langkah & Bukti Source**:
  1. `hrd-dash-01`: Header hero workspace HRIS KJPPT.
     - **Selector**: `.hrd-admin-hero`, `#hrdDashboardTitle`
     - **Source Evidence**: `views/Pages/HRD/Workspace/Dashboard.blade.php:7,11`
     - **Target Status**: `ready`
  2. `hrd-dash-02`: Tombol alih workspace ke Kelola Koperasi.
     - **Selector**: `form[action="Workspace-Switch"] button[type="submit"]`
     - **Source Evidence**: `views/Pages/HRD/Workspace/Dashboard.blade.php:15-19`
     - **Target Status**: `ready`
  3. `hrd-dash-03`: Grid kartu modul kerja yang dapat diakses.
     - **Selector**: `.hrd-module-card`, `#hrdModulesTitle`
     - **Source Evidence**: `views/Pages/HRD/Workspace/Dashboard.blade.php:26,32`
     - **Target Status**: `ready`

#### 2. `hrd-employee-create` (Cara menambahkan karyawan)
- **Rute HTML**: `HRD-Karyawan`
- **Dispatcher**: `app\HRD\Modules\Identity\Controllers\IdentityController@Index` (`app/HRD/Modules/Identity/module.php:12`)
- **View Template**: `views/Pages/HRD/Identity/Index.blade.php`
- **Audience / Role**: Admin HRD & Pengurus Koperasi (`admin.json`)
- **State Demo**: Tabel master karyawan dengan data dummy UAT non-anggota, tombol Tambah Karyawan aktif.
- **Output Directory**: `assets/guides/hrd-employee-create/` (Raw: `development/test-results/temp/18b-hris-admin/employee-create/`)
- **Sanitasi Data**: NIK/NIP format contoh (`NIP-2026001`), email dummy (`karyawan.demo@kjppt.local`), no password terlihat.
- **Status Alur**: `ready`
- **Target Langkah & Bukti Source**:
  1. `hrd-emp-01`: Tabel daftar karyawan dan tombol Tambah Karyawan.
     - **Selector**: `#addEmployeeButton`, `.table-responsive.employee-table-wrap table`
     - **Source Evidence**: `views/Pages/HRD/Identity/Index.blade.php:19,25-43`
     - **Target Status**: `ready`
  2. `hrd-emp-02`: Pilihan Sumber Akun: Buat akun non-anggota vs Tautkan akun lama.
     - **Selector**: `#accountSource`, `#modeNew`, `#modeExisting`
     - **Source Evidence**: `views/Pages/HRD/Identity/Index.blade.php:56`
     - **Target Status**: `ready`
  3. `hrd-emp-03`: Formulir Identitas, Akun, Data Ketenagakerjaan, Organisasi & Gaji.
     - **Selector**: `#employeeForm`, `#employeeName`, `#workerNumber`, `#employeeEmail`, `#employeeNumber`
     - **Source Evidence**: `views/Pages/HRD/Identity/Index.blade.php:51,61-63,74`
     - **Target Status**: `ready`
  4. `hrd-emp-04`: Tombol Simpan Karyawan dan feedback penyimpanan.
     - **Selector**: `#employeeSubmit`
     - **Source Evidence**: `views/Pages/HRD/Identity/Index.blade.php:96`
     - **Target Status**: `ready`

#### 3. `hrd-login-as` (Cara mencoba sebagai karyawan)
- **Rute HTML**: `HRD-Karyawan`
- **Dispatcher**: `app\HRD\Modules\Identity\Controllers\IdentityController@Index` (`app/HRD/Modules/Identity/module.php:14`)
- **View Template**: `views/Pages/HRD/Identity/Index.blade.php` & `views/Layout/html.blade.php`
- **Audience / Role**: Admin HRD & Pengurus (`admin.json`)
- **State Demo**: Baris karyawan aktif dengan tombol aksi `Login as`, impersonation banner aktif.
- **Output Directory**: `assets/guides/hrd-login-as/` (Raw: `development/test-results/temp/18b-hris-admin/login-as/`)
- **Sanitasi Data**: Nama karyawan demo, ID session internal disensor.
- **Status Alur**: `ready`
- **Target Langkah & Bukti Source**:
  1. `hrd-loginas-01`: Tombol Login as pada baris tabel karyawan.
     - **Selector**: `form[action="HRD-Karyawan-Login-As"] button[type="submit"]`
     - **Source Evidence**: `views/Pages/HRD/Identity/Index.blade.php:37`
     - **Target Status**: `ready`
  2. `hrd-loginas-02`: Banner kuning mode uji coba di bagian atas workspace.
     - **Selector**: `.hris-impersonation-banner`
     - **Source Evidence**: `views/Layout/html.blade.php:110`
     - **Target Status**: `ready`
  3. `hrd-loginas-03`: Tombol Kembali ke Admin pada banner.
     - **Selector**: `form[action="HRD-Karyawan-Stop-Impersonation"] button[type="submit"]`
     - **Source Evidence**: `views/Layout/html.blade.php:112-115`
     - **Target Status**: `ready`

---

### C. Scope TEMP-04: Koperasi Anggota

#### 1. `coop-umrah-simulation` (Cara melihat paket dan simulasi Umroh)
- **Rute HTML**: `TabunganUmroh`
- **Dispatcher**: `app\TabunganUmrohController@Index` (`Link.php:1028`, `app/TabunganUmrohController.php:26`)
- **View Template**: `views/Pages/TabunganUmroh/Index.blade.php`
- **Audience / Role**: Anggota Koperasi (`username: 756350` / `admin.json`)
- **State Demo**: Katalog paket Umroh aktif (Reguler/VIP), jadwal keberangkatan, kalkulator simulasi DP & tenor.
- **Output Directory**: `assets/guides/coop-umrah-simulation/` (Raw: `development/test-results/temp/18b-koperasi-anggota/umrah-simulation/`)
- **Sanitasi Data**: Brosur harga paket resmi contoh, nomor rekening bank penampung resmi koperasi disanitasi.
- **Status Alur**: `ready`
- **Target Langkah & Bukti Source**:
  1. `coop-umr-01`: Daftar kartu katalog paket perjalanan Umroh beserta harga dan detail fasilitas.
     - **Selector**: `.umroh-card-grid .umroh-package-card`
     - **Source Evidence**: `views/Pages/TabunganUmroh/Index.blade.php:1116-1171`
     - **Target Status**: `ready`
  2. `coop-umr-02`: Dropdown pilihan jadwal keberangkatan dan kolom input jumlah jamaah.
     - **Selector**: `#umroh-simulator select[v-model="selectedScheduleId"]`, `#umroh-simulator input[type="number"][v-model.number="jumlahOrang"]`
     - **Source Evidence**: `views/Pages/TabunganUmroh/Index.blade.php:1210,1226`
     - **Target Status**: `ready`
  3. `coop-umr-03`: Formulir simulasi uang muka (DP) dan input tenor setoran bulanan.
     - **Selector**: `#umroh-simulator input[v-model.number="uangMukaManual"]`, `#umroh-simulator input.custom-range[v-model.number="tenorBulan"]`
     - **Source Evidence**: `views/Pages/TabunganUmroh/Index.blade.php:1233,1251`
     - **Target Status**: `ready`
  4. `coop-umr-04`: Kartu ringkasan estimasi setoran bulanan dan tombol ajukan minat tabungan.
     - **Selector**: `.umroh-live-summary`, `.umroh-result-grid`, `#umroh-simulator button.btn-success`
     - **Source Evidence**: `views/Pages/TabunganUmroh/Index.blade.php:1242-1246,1258-1284,1285`
     - **Target Status**: `ready`

#### 2. `coop-surat-kuasa` (Cara mengajukan surat kuasa online)
- **Rute HTML**: `SuratKuasaOnline`
- **Dispatcher**: `app\SuratKuasaOnlineController@Index` (`Link.php:97`, `app/SuratKuasaOnlineController.php:58,66`)
- **View Template**: `views/Pages/SuratKuasaOnline/Anggota.blade.php` & `views/Pages/SuratKuasaOnline/AnggotaSudah.blade.php`
- **Audience / Role**: Anggota Koperasi (`username: 756350` / `admin.json`)
- **State Demo**: Formulir pembuatan surat kuasa RAT anggota atau pratinjau surat kuasa yang telah dibuat.
- **Output Directory**: `assets/guides/coop-surat-kuasa/` (Raw: `development/test-results/temp/18b-koperasi-anggota/surat-kuasa/`)
- **Sanitasi Data**: NIK penerima kuasa disamarkan `3201************`, tanda tangan digital dummy.
- **Status Alur**: `ready`
- **Target Langkah & Bukti Source**:
  1. `coop-sk-01`: Halaman Surat Kuasa Online dan formulir permohonan surat kuasa.
     - **Selector**: `#form-input`, `.surat-kuasa-card`
     - **Source Evidence**: `views/Pages/SuratKuasaOnline/Anggota.blade.php:162,170`
     - **Target Status**: `ready`
  2. `coop-sk-02`: Pengisian data penerima kuasa dan persetujuan syarat kehadiran RAT.
     - **Selector**: `input#customRadio1[name="customRadio"]`, `button[type="submit"]`
     - **Source Evidence**: `views/Pages/SuratKuasaOnline/Anggota.blade.php:266,273`
     - **Target Status**: `ready`
  3. `coop-sk-03`: Lembar surat kuasa digital dengan Kop Koperasi dan tombol Cetak Surat.
     - **Selector**: `#print-surat`, `a[onclick*="#print-surat"]`
     - **Source Evidence**: `views/Pages/SuratKuasaOnline/AnggotaSudah.blade.php:44-45,49`
     - **Target Status**: `ready`

#### 3. `coop-shu` (Cara melihat pembagian Sisa Hasil Usaha)
- **Rute HTML**: `SHU`
- **Dispatcher**: `app\SHUController@index` (`Link.php:1432`, `app/SHUController.php:38`)
- **View Template**: `views/Pages/SHU/Index.blade.php`
- **Audience / Role**: Anggota Koperasi (`username: 756350` / `admin.json`)
- **State Demo**: Dashboard SHU anggota (`#shuApp`), tabel riwayat pembagian SHU tahunan.
- **Output Directory**: `assets/guides/coop-shu/` (Raw: `development/test-results/temp/18b-koperasi-anggota/shu/`)
- **Sanitasi Data**: Nominal rupiah angka simulasi, nomor anggota contoh.
- **Status Alur**: `ready`
- **Target Langkah & Bukti Source**:
  1. `coop-shu-01`: Panel Data SHU dan deskripsi riwayat pembagian Sisa Hasil Usaha.
     - **Selector**: `#shuApp .card-header`, `#shuApp .card`
     - **Source Evidence**: `views/Pages/SHU/Index.blade.php:51,53-58`
     - **Target Status**: `ready`
  2. `coop-shu-02`: Tabel riwayat pembagian SHU per tahun.
     - **Selector**: `#shuApp table.table` (memuat No, Tahun, ID Anggota, Nilai SHU)
     - **Source Evidence**: `views/Pages/SHU/Index.blade.php:76-94`
     - **Target Status**: `ready`
  3. `coop-shu-03`: Tombol ekspor data SHU (Cetak & Excel).
     - **Selector**: `a[href="SHU-Cetak"]`, `a[href="SHU-XLSX"]`
     - **Source Evidence**: `views/Pages/SHU/Index.blade.php:60-63`
     - **Target Status**: `ready`

---

### D. Scope TEMP-05: Koperasi Admin & Pengurus

#### 1. `coop-admin-umrah` (Cara memverifikasi setoran tabungan Umroh)
- **Rute HTML**: `TabunganUmrohAdmin`
- **Dispatcher**: `app\TabunganUmrohAdminController@Index` (`Link.php:1148`, `app/TabunganUmrohAdminController.php:27`)
- **View Template**: `views/Pages/TabunganUmrohAdmin/Index.blade.php`
- **Audience / Role**: Pengurus & Admin Koperasi (`admin.json`)
- **State Demo**: Tab antrean tiket/setoran anggota, statistik tabungan umroh, modal mutasi setoran.
- **Output Directory**: `assets/guides/coop-admin-umrah/` (Raw: `development/test-results/temp/18b-koperasi-admin/admin-umrah/`)
- **Sanitasi Data**: Nomor rekening anggota pengirim disensor `****1234`, slip mutasi sintetis.
- **Status Alur**: `ready`
- **Target Langkah & Bukti Source**:
  1. `coop-adm-01`: Dashboard Tabungan Umroh Admin dengan kartu statistik total anggota & setoran.
     - **Selector**: `.cooperative-admin-page .umroh-admin-stat`
     - **Source Evidence**: `views/Pages/TabunganUmrohAdmin/Index.blade.php:806,808-844`
     - **Target Status**: `ready`
  2. `coop-adm-02`: Tabel daftar tabungan anggota dan filter pencarian/status tabungan.
     - **Selector**: `.cooperative-admin-page table.table`, `select[v-model="request.status"]`
     - **Source Evidence**: `views/Pages/TabunganUmrohAdmin/Index.blade.php:855,879-929`
     - **Target Status**: `ready`
  3. `coop-adm-03`: Antrean tiket layanan anggota dan modal mutasi setoran / verifikasi.
     - **Selector**: `#modalTabunganUmroh`, `.umroh-ticket-card`, `form[v-on\:submit\.prevent="submitSetoran"]`
     - **Source Evidence**: `views/Pages/TabunganUmrohAdmin/Index.blade.php:933,979,1011,1067`
     - **Target Status**: `ready`

---

### E. Analisis Alur Terblokir / Belum Tersedia

#### 1. `hrd-my-slip` (Cara memeriksa dan mengunduh slip gaji)
- **Rute Target yang Dicari**: `HRD-My-Slip`
- **Audience / Role**: Karyawan HRIS
- **Status Kesiapan**: **`BLOCKED`**
- **Alasan Teknis & Bukti Audit**:
  - Rute `HRD-My-Slip` belum didaftarkan pada routing modul HRIS (`app/HRD/Modules/Payroll/module.php` maupun `app/HRD/Modules/ESS/module.php`) maupun routing pusat `Link.php`.
  - Berdasarkan `app/DemoReadinessCatalog.php` (baris 61-64) dan `development/Rencana/00-README-ORKESTRASI.md` (baris 31-33), status domain Payroll masih pada tahap *draft payroll*. Komponen *finalisasi gaji, slip gaji PDF karyawan, pinjaman/kasbon, dan transfer bank* belum menjadi gate production dan belum memiliki view mandiri untuk ESS.
  - Sesuai prinsip **No Fictitious Screenshots**, alur ini tidak boleh dibuatkan capture buatan dan wajib ditandai `BLOCKED` pada manifest capture sampai route serta view slip ESS diimplementasikan resmi oleh tim payroll.

---

## 3. Ringkasan Metrik Kesiapan Capture

| Metrik | Jumlah | Detail |
|---|---|---|
| **Total Alur Teridentifikasi** | **12 Alur** | 11 Alur Valid & Ready, 1 Alur Blocked |
| **Alur Berstatus Ready** | **11 Alur** | Absensi, Leave, Lembur, Dinas, Dashboard, Tambah Karyawan, Login As, Umroh Simulasi, Surat Kuasa, SHU, Umroh Admin |
| **Alur Berstatus Blocked** | **1 Alur** | `hrd-my-slip` (Rute HTML belum diimplementasikan) |
| **Total Target Langkah/Visual** | **44 Target** | 44 Target terbukti dengan source evidence file:line |
| **Target Berstatus Ready** | **44 Target** | 100% target pada alur ready memiliki selector dan bukti source spesifik |
| **Target Pending Selector** | **0 Target** | Tidak ada target yang mengambang atau generic tanpa bukti |

---

## 4. Rincian Task Eksekusi Lanjutan

```text
[TEMP-00] Inventaris Capture & Kontrak Manifest (Selesai - Evidence Safe)
    │
    ▼
[TEMP-01] Publikasikan Katalog Guide di GuideCatalog.php (Hanya 11 Alur Ready)
    │
    ├──► [TEMP-02] Capture HRIS ESS (`hrd-leave`, `hrd-overtime`, `hrd-business-trip`)
    ├──► [TEMP-03] Capture HRIS Admin (`hrd-dashboard`, `hrd-employee-create`, `hrd-login-as`)
    ├──► [TEMP-04] Capture Koperasi Anggota (`coop-umrah-simulation`, `coop-surat-kuasa`, `coop-shu`)
    └──► [TEMP-05] Capture Koperasi Admin (`coop-admin-umrah`)
    │
    ▼
[TEMP-06] Integrasi Seluruh Asset, Perbarui Manifest Checksum SHA-256 & GuideCatalog
    │
    ▼
[TEMP-07] Regresi Visual 18F (Browser Multi-Viewport 1440x900, 390x844, 360x800)
```
