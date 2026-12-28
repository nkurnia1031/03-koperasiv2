# Matriks Navigasi & Akses Panduan HRIS V5

Tanggal audit: 2026-12-09

Sumber utama: `router/hrd-routes.php`, manifest `app/HRD/Modules/*/module.php`, dan link yang benar-benar dirender di `views/Pages/HRD/`.

Task: [#110](https://github.com/nkurnia1031/03-koperasiv2/issues/110), implementasi entry-point: [#111](https://github.com/nkurnia1031/03-koperasiv2/issues/111).

## Aturan membaca akses

- Permission di kolom akses adalah gate route yang berlaku. Provider sidebar memeriksa permission item terhadap aktor; karena itu permission yang ditulis pada manifest harus sama dengan permission baca route.
- Selain tiga route dengan `default_role_codes` yang tercantum eksplisit di bawah, registry tidak mendeklarasikan daftar role statis. Periksa grant aktual pada **Role & Akses**; jangan menyimpulkan role hanya dari label halaman.
- Default role pada route saat ini: `HRD-Payroll-Tax-Rules` = `super_admin`, `payroll_admin`, `bendahara`; `HRD-Payroll-Payments` = `super_admin`, `payroll_admin`, `bendahara`, `ketua`, `auditor`; `HRD-BusinessTrip-Reimbursements` = `bendahara`, `ketua`, `auditor`.
- Catat pembayaran reimbursement memerlukan permission terpisah `hrd.trip.reimbursement.pay` (grant default `bendahara` dan `super_admin`). Pemegang izin baca lain dapat melihat status/bukti dalam mode baca. Hak role Admin bergantung pada grant aktual, bukan nama role semata; `payroll_admin` tidak otomatis memperoleh hak reimburse.
- Route alias/print yang tidak punya tombol terlihat dicatat sebagai *tidak ditemukan entry-point UI*. Video tidak boleh memberi instruksi klik yang tidak ada; putuskan di tiket #111 apakah perlu tautan UI atau route tersebut hanya kompatibilitas internal.

## 49 route HTML HRD

| Route | Cara masuk yang terlihat di UI | Permission | Panduan V5 |
|---|---|---|---|
| `HRD-Dashboard` | Workspace HRIS → **Dashboard HRD**. | `hrd.workspace.access` | `hrd-dashboard` |
| `HRD-Reporting` | Sidebar HRIS → **Dashboard & Laporan**. | `hrd.dashboard.view` | Baru: Laporan HRD |
| `Access-Role` | Sidebar HRIS → **Role & Akses**. | `access.role.view` | Baru: Role & Akses |
| `HRD-Guide` | Sidebar HRIS → **Panduan**. | `hrd.guide.view` | Panduan HRIS |
| `HRD-Guide-Detail` | Panduan → kartu panduan → **Buka panduan**; atau tombol Panduan pada fitur terkait. | `hrd.guide.view` | Detail katalog sesuai modul |
| `HRD-Karyawan` | Sidebar HRIS → **Karyawan**. | `hrd.employee.view` | `hrd-employee-create`, `hrd-login-as` |
| `HRD-Identity-Employees` | Route kompatibilitas dengan controller/list Karyawan yang sama; tidak ada item menu kedua. | `hrd.employee.view` | Sama dengan Karyawan |
| `HRD-Karyawan-IDCard` | Karyawan → menu aksi pada baris karyawan → **Cetak ID card**. | `hrd.employee.view` | `hrd-employee-create` |
| `HRD-Organisasi` | Sidebar HRIS → **Organisasi**. | `hrd.master.view` | Baru: Master Data & Organisasi |
| `HRD-MasterData-Index` | Route kompatibilitas ke controller/halaman Organisasi yang sama; tidak ada item menu kedua. | `hrd.master.view` | Sama dengan Master Data |
| `HRD-ESS` | Sidebar HRIS → **Beranda Saya**. Kartu di halaman memberi tautan ke cuti, lembur, dan notifikasi. | `hrd.ess.self` | Baru: ESS |
| `HRD-ESS-Profile` | Sidebar HRIS → **Profil Saya**. | `hrd.ess.self` | Baru: ESS |
| `HRD-ESS-Downloads` | Sidebar HRIS → **Unduhan Saya**. | `hrd.ess.self` | Baru: ESS |
| `HRD-ESS-Documents-Admin` | Sidebar HRIS → **Dokumen Karyawan**. | `hrd.employee.manage` | Baru: ESS/Admin Dokumen |
| `HRD-Absensi` | Sidebar HRIS → **Absensi**. | `hrd.attendance.self` | `hrd-attendance` |
| `HRD-Absensi-Management` | Sidebar HRIS → **Manajemen Absensi**. | `hrd.attendance.view` | `hrd-attendance` |
| `HRD-Absensi-QR` | Absensi → tombol **Cetak QR** (tombol hanya dirender jika halaman memberi `canManageAttendance`). | `hrd.attendance.manage` | `hrd-attendance` |
| `HRD-Leave` | Sidebar HRIS → **Cuti & Izin**; tombol **Ajukan Cuti** / **Ajukan Izin** membuka form pada halaman ini. | `hrd.leave.self` | `hrd-leave` |
| `HRD-Leave-Management` | Sidebar HRIS → **Manajemen Cuti & Izin**. | `hrd.leave.manage` | `hrd-leave` |
| `HRD-Overtime` | Sidebar HRIS → **Lembur**; tombol pengajuan berada di halaman tersebut. | `hrd.overtime.self` | `hrd-overtime` |
| `HRD-Overtime-Management` | Sidebar HRIS → **Manajemen Lembur**. | `hrd.overtime.manage` | `hrd-overtime` |
| `HRD-Overtime-Recap` | Alias/controller recap yang sama dengan **Manajemen Lembur**; tidak ada item menu terpisah. | `hrd.overtime.manage` | `hrd-overtime` |
| `HRD-Overtime-Management-Pdf` | Manajemen Lembur → tabel recap → tombol **Lihat dokumen/Dokumen** pada baris. | `hrd.overtime.manage` | `hrd-overtime` |
| `HRD-Overtime-Pdf` | Tidak ditemukan link pemanggil di view HRD saat audit; route render PDF pengajuan lembur. Jalur klik belum terbukti. | `hrd.overtime.view` | Tinjau di #111; jangan ajarkan klik fiktif |
| `HRD-BusinessTrip` | Sidebar HRIS → **Perjalanan Dinas**. Tab halaman: Semua Perjalanan Dinas dan Klaim Reimburse Dinas. | `hrd.trip.self` | `hrd-business-trip`, `hrd-business-trip-reimburse` |
| `HRD-BusinessTrip-Detail` | Perjalanan Dinas → tab Semua Perjalanan Dinas → tombol **Detail dinas** pada baris. | `hrd.trip.self` | Dinas & Reimburse |
| `HRD-BusinessTrip-Settlement-Detail` | Perjalanan Dinas → **Isi Klaim / Deklarasi**, **Perbaiki Klaim / Deklarasi**, atau **Lihat Klaim / Deklarasi** pada baris; juga dari tab klaim. | `hrd.trip.self` | Dinas & Reimburse |
| `HRD-BusinessTrip-PrintSettlement` | Perjalanan Dinas → baris yang sudah memiliki settlement → **Cetak**; tersedia juga dari detail/settlement. | `hrd.trip.self` | Dinas & Reimburse |
| `HRD-BusinessTrip-PrintSppd` | Perjalanan Dinas → tombol **SPPD** pada baris. | `hrd.trip.self` | Dinas & Reimburse |
| `HRD-BusinessTrip-Verification` | Route kompatibilitas ke halaman index Management Perjalanan Dinas; tidak ada tombol terpisah. | `hrd.trip.review` | Dinas & Reimburse |
| `HRD-BusinessTrip-Management` | Sidebar HRIS → **Management Dinas & Settlement**. Header kanan juga menampilkan tautan Pembayaran Reimbursement jika gate mengizinkan. | `hrd.trip.review` | Dinas & Reimburse |
| `HRD-BusinessTrip-Management-Detail` | Management Dinas & Settlement → tombol **Detail dinas** pada baris. | `hrd.trip.review` | Dinas & Reimburse |
| `HRD-BusinessTrip-Management-Settlement` | Management Dinas & Settlement → tombol **Settlement** pada baris; detail menyediakan tombol **Buka settlement/Lihat settlement**. | `hrd.trip.review` | Dinas & Reimburse |
| `HRD-BusinessTrip-Verification-PrintSettlement` | Management detail/settlement → tombol **Cetak**. | `hrd.trip.verify` | Dinas & Reimburse |
| `HRD-BusinessTrip-Verification-PrintSppd` | Tidak ditemukan link pemanggil di view HRD saat audit. Route terdaftar, tetapi tombol SPPD Management belum terbukti. | `hrd.trip.verify` | Tinjau di #111; jangan ajarkan klik fiktif |
| `HRD-BusinessTrip-Reimbursements` | Desktop: sidebar HRIS → **Pembayaran Reimbursement** (entry memakai permission baca route yang sama). Mobile: ketuk **Menu** pada navigasi bawah untuk membuka daftar menu → pilih **Pembayaran Reimbursement**. Alternatif: hanya untuk aktor yang juga punya `hrd.trip.review`, buka **Management Dinas & Settlement** → tautan **Pembayaran Reimbursement** di header kanan. | `hrd.trip.reimbursement.view` (`bendahara`, `ketua`, `auditor` default; `super_admin` melalui grant) | `hrd-business-trip-reimburse` |
| `HRD-Payroll` | Sidebar HRIS → **Payroll**. Tombol halaman menuju kalender, komponen, review, pembayaran, dan gate produksi mengikuti permission masing-masing. | `hrd.payroll.prepare` | `hrd-payroll-workflow` |
| `HRD-Payroll-Calendar` | Payroll → tombol **Kelola Kalender Payroll**. | `hrd.payroll.prepare` | `hrd-payroll-calendar` |
| `HRD-Payroll-Review` | Payroll → tombol **Buka Review**, atau tombol Review/Tinjau Persetujuan pada baris periode. | `hrd.payroll.review` | `hrd-payroll-workflow` |
| `HRD-Payroll-Slip` | Payroll → baris periode berstatus final → **Lihat Slip**; halaman slip juga menyediakan **Kembali ke Review** dan, jika diizinkan, **Pembayaran**. | `hrd.payroll.review` | `hrd-payroll-workflow` |
| `HRD-Payroll-My-Slips` | Sidebar HRIS → **Slip Gaji Saya**. | `hrd.payroll.self` | `hrd-payroll-workflow` |
| `HRD-Payroll-My-Slip` | Slip Gaji Saya → **Lihat Slip** pada periode yang tersedia. | `hrd.payroll.self` | `hrd-payroll-workflow` |
| `HRD-Karyawan-Komponen-Gaji` | Sidebar HRIS → **Komponen Gaji** (menu untuk assignment) atau halaman Payroll bila izin assignment tersedia. | `hrd.payroll.component.assign` | `hrd-payroll-workflow` |
| `HRD-Payroll-Components` | Sidebar HRIS → **Riwayat Komponen Gaji** atau Payroll → **Atur Komponen Gaji**. | `hrd.payroll.component.view` | `hrd-payroll-workflow` |
| `HRD-Payroll-Tax-Rules` | Sidebar HRIS → **Aturan PPh21**; alternatif: halaman komponen → tab pajak → **Kelola aturan PPh21**. | `hrd.payroll.tax.view` (`super_admin`, `payroll_admin`, `bendahara` default) | `hrd-payroll-workflow` |
| `HRD-Payroll-Payments` | Sidebar HRIS → **Pembayaran Payroll**; juga Payroll → **Pembayaran** atau slip final → **Pembayaran**. | `hrd.payroll.payment.view` (`super_admin`, `payroll_admin`, `bendahara`, `ketua`, `auditor` default) | `hrd-payroll-workflow` |
| `HRD-Payroll-Release-Gate` | Payroll → tombol **Gate Produksi**. Halaman ini tidak mengaktifkan finalisasi dengan sendirinya. | `hrd.payroll.release.view` | `hrd-payroll-workflow` |
| `HRD-Approval` | Sidebar HRIS → **Approval**. Baris payroll memiliki tombol **Review payroll** ke halaman review. | `hrd.approval.inbox` | Baru: Approval & Notifikasi |
| `HRD-Notifikasi` | Sidebar HRIS → **Notifikasi**; Beranda Saya juga punya tautan **Lihat semua**. | `hrd.notification.view` | Baru: Approval & Notifikasi |

## Pengelompokan video dan status awal

| Kelompok panduan | Route yang dibahas | Status V5 2026-12-09 |
|---|---|---|
| Dashboard | `HRD-Dashboard` | Guide, video, dan screenshot aktual tersedia; video memperlihatkan kartu modul dan jalur Panduan. |
| Master Data & Organisasi | `HRD-Organisasi`, `HRD-MasterData-Index` | Video/screenshot menjelaskan sidebar Organisasi, alias, Karyawan, Komponen Gaji, dan Dokumen Karyawan. |
| Identitas Karyawan | `HRD-Karyawan`, `HRD-Identity-Employees`, `HRD-Karyawan-IDCard` | Video/screenshot Karyawan; alias dibahas satu kali. ID card dibuka melalui Aksi baris → Cetak ID card. |
| Login as | aksi dari Karyawan ke ESS dalam sesi terotorisasi | Video/screenshot menjelaskan Sidebar Karyawan → Aksi → Login sebagai karyawan, syarat fitur, dan Kembali ke Admin. |
| Absensi | tiga route absensi termasuk QR | Video/screenshot menjelaskan sidebar desktop, navigasi bawah mobile, izin kamera/lokasi, tombol gabungan, dan riwayat; QR lewat tombol Cetak QR bagi pemegang izin manage. |
| ESS | empat route ESS | Video/screenshot menjelaskan sidebar, navigasi bawah Menu, Beranda Saya, Profil Saya, Unduhan Saya, dan kartu cepat. |
| Cuti & Izin | dua route leave | Video/screenshot menghubungkan pengajuan melalui Cuti & Izin dan antrean manajemen melalui sidebar berizin. |
| Lembur | lima route overtime | Video/screenshot memuat pengajuan karyawan, tombol Detail/dokumen management, serta gate `self` vs `manage`. |
| Perjalanan Dinas & Reimburse | dua belas route trip termasuk reimbursement | Video/screenshot memuat pengajuan, detail, settlement, cetak, Management, dan jalur langsung reimbursement desktop/mobile. |
| Payroll | sebelas route payroll, termasuk subhalaman dan route cetak | Video/screenshot Payroll, Review, Approval, Gate Produksi, pembayaran, slip pribadi, dan Aturan PPh21; Kalender dan Komponen dijelaskan di guide terkait. |
| Laporan | `HRD-Reporting` | Video/screenshot sidebar Dashboard & Laporan, filter tanggal, tabel, dan ekspor sesuai grant. |
| Approval & Notifikasi | dua route workflow | Video/screenshot sidebar Approval → Detail dan Notifikasi/sidebar atau Beranda Saya → Lihat semua. |
| Panduan | index dan detail | Video Dashboard menunjukkan sidebar Panduan → pencarian/kategori/kartu → Buka panduan; setiap guide juga menyediakan detail video. |
| Role & Akses | `Access-Role` | Video/screenshot sidebar desktop atau Menu mobile → Role & Akses → tab HRIS → pilih role; permission view/manage dibedakan. |

Artefak V5: 15 proyek video HRIS, 64 langkah screenshot, 128 PNG desktop/mobile aktual. Render MP4 sedang divalidasi; jangan menyimpulkan semua output telah final sebelum status render berisi 15 file. Setiap entry route pada tabel 49 route di atas dipetakan ke halaman, alias, panduan terkait, dan permission registry. Dua route print tanpa trigger visual tetap ditandai sebagai gap, bukan diberi jalur klik rekaan.

## Temuan entry-point yang belum selesai

1. Sebelum task ini, `HRD-BusinessTrip-Reimbursements` hanya dapat ditemukan melalui tautan header di Management Dinas & Settlement; tidak ada item sidebar. `business-trip/module.php` kini menambah item sidebar dengan permission baca route yang sama. Tautan header tetap tersedia sebagai jalur kedua.
2. `HRD-Overtime-Pdf` dan `HRD-BusinessTrip-Verification-PrintSppd` terdaftar tetapi pemanggil visual tidak ditemukan pada view aktif yang diperiksa. Verifikasi di tiket #111 apakah route memang harus mendapat tombol, hanya kompatibilitas, atau dikeluarkan dari jalur panduan.
3. `HRD-BusinessTrip-Verification` dan `HRD-Overtime-Recap` memiliki handler/halaman yang sama dengan route Management masing-masing; jangan menggandakan video untuk alias.

## Bukti runtime entry-point reimbursement — staging lokal sintetis

- Admin HRIS, Bendahara, Ketua, dan Auditor menampilkan item sidebar **Pembayaran Reimbursement**. Klik membuka route yang sama dengan GET 200. Ketua dan Auditor menampilkan badge **Mode baca (read-only)**; daftar staging kosong, jadi aksi pembayaran tidak dicoba.
- Pada lebar 390 px, jalur aktual adalah navigasi bawah **Menu** → daftar menu HRIS yang terbuka → **Pembayaran Reimbursement**. Item muncul di drawer dan klik menghasilkan GET 200.
- Akun karyawan sintetis tidak menampilkan item tersebut. GET langsung ke route menghasilkan 403 dan tetap 403 setelah refresh.
- Grant aktual staging: `.view` untuk Bendahara, Ketua, Auditor, `super_admin`; `.pay` untuk Bendahara dan `super_admin`. `payroll_admin` tidak memiliki permission reimbursement default. Tautan header dari Management memerlukan akses Management (`hrd.trip.review`) di samping `.view`; jangan menyebutnya sebagai jalur universal.
- Raw capture role desktop/mobile tersimpan sementara di `development/test-results/hrd-guide-v5/raw/{admin,bendahara,ketua,auditor,employee}/` (di-ignore); PNG final beranotasi tersedia di `assets/guides/hrd-business-trip-reimburse/`.
- Tidak ada aksi pembayaran/CRUD atau akses produksi. Normal login form lokal masih memerlukan workaround CSRF di memori browser dan dicatat terpisah pada #114.

## Bukti UI Absensi — staging lokal sintetis

- Route karyawan yang diuji: `HRD-Absensi`, izin `hrd.attendance.self`. Desktop memakai sidebar **Absensi**; mobile memakai tab navigasi bawah **Absensi**.
- UI saat ini meminta izin kamera dan lokasi melalui browser. Saat lokasi ditolak, aplikasi menampilkan **Izin lokasi ditolak** dan tombol **Coba lagi lokasi**; aksi absensi tetap nonaktif sampai prasyarat siap.
- Setelah izin diizinkan pada profil Chromium lokal, UI menampilkan **Kamera siap**, **Lokasi siap**, lokasi valid, dan tombol gabungan **Ambil Foto & Absen Masuk**. Aplikasi menyebut foto akan langsung dikirim setelah tombol dipilih; tidak ada tombol Ambil Foto terpisah atau pemilih Absen Masuk/Pulang terpisah.
- Kamera adalah fake stream dan lokasi adalah koordinat sintetis `-6.2, 106.8`. Tombol tidak ditekan, sehingga tidak ada data absensi yang dibuat/diubah. Raw ready capture berada di `development/test-results/hrd-guide-v5/raw/guide/hrd-attendance/03-camera-location-ready.{desktop,mobile}.png` dan bersifat sementara/di-ignore.
- Pada viewport 390×844, state tersimpan menampilkan kartu **Selesai** dan status hari ini tetapi tidak menampilkan tabel **Riwayat Absensi**. Tabel terlihat pada viewport desktop setelah menggulir ke bagian bawah; guide sudah memberi instruksi berbeda untuk dua ukuran layar.
- Isi `GuideCatalog.php` dan 16 aset Absensi sudah diselaraskan dengan kontrol aktual; manifest dan SHA-256 telah diperbarui. Aset guide lain masih perlu capture dan review final.

## Bukti Role & Akses — staging lokal sintetis

- Jalur halaman: sidebar HRIS → **Role & Akses** (`access.role.view`); pada mobile: ketuk navigasi bawah **Menu** untuk membuka daftar → **Role & Akses**. Di halaman, pilih tab **HRIS** di samping **Koperasi**.
- Capture Admin HRIS yang baru diambil dengan sesi staging lokal yang valid menampilkan tujuh role bawaan (Bendahara, Ketua, Super Admin, Admin Payroll, Auditor, Karyawan, Manager) dan kelompok permission pada detail role Bendahara. Tab **HRIS** aktif, daftar Koperasi tidak tercampur, dan role sistem ditandai terlindungi. Tidak ada permission atau akun yang diubah.
- Desktop masuk melalui sidebar **Role & Akses**. Mobile ketuk **Menu** di navigasi bawah; drawer daftar menu HRIS terbuka dan menampilkan **Role & Akses**. Di halaman, pilih tab **HRIS**, pilih role, lalu baca kelompok izin dan tingkat akses. View memerlukan `access.role.view`; membuat role khusus atau mengubah penugasan memerlukan `access.role.manage`.
- Screenshot desktop dan mobile yang diperbarui menunjukkan tab HRIS, tujuh role, detail permission aktual, dan drawer Menu. Sesi Admin lama memang kedaluwarsa, tetapi sesi sintetis lokal berhasil dibuat ulang; profil credential sementara sudah dihapus setelah login dan tidak disalin ke repo.

## Hasil capture V5

- Capture map umum berisi 14 kelompok, 54 langkah, 108 PNG desktop/mobile; setelah ditambah 8 langkah Absensi, keseluruhan target adalah 62 langkah dan 124 PNG. Setiap manifest berisi checksum file hasil bake.
- Kelompok HRD berjumlah 15: Dashboard, Master Data/Organisasi, Identitas Karyawan, Login as, Absensi, ESS, Cuti & Izin, Lembur, Perjalanan Dinas, Pembayaran Reimbursement, Payroll, Kalender Payroll, Laporan, Approval/Notifikasi, dan Role & Akses. Katalog Panduan serta detail panduan ikut diperlihatkan pada video Dashboard.
- Dua route PDF yang tidak memiliki pemanggil UI tetap berstatus belum terbukti; tidak ada video yang mengarang tombol untuk keduanya.

## Bukti verifikasi yang masih diperlukan

- Periksa route print yang belum memiliki pemanggil UI pada runtime staging terisolasi; jangan menulis instruksi klik fiktif.
- Capture ulang semua screenshot panduan dan render detail pada desktop/mobile. Raw capture reimbursement di atas merupakan bukti route/role, belum menggantikan target 80 gambar final issue #112.
