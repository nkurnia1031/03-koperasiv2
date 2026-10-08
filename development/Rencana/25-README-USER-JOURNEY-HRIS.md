# 25 — Orkestrasi User Journey HRIS KJPPT Berbasis CLI agent-browser

Status: **DOCUMENTED & READY FOR CLI TEST**  
Tujuan: Menyediakan panduan komprehensif alur perjalanan pengguna (*user journey*) per peran (*role*) untuk seluruh modul operasional HRIS KJPPT, yang dirancang khusus untuk dapat diuji secara langsung melalui peramban web menggunakan antarmuka baris perintah (CLI) `agent-browser`.

---

## 1. Prinsip Utama & Kebijakan Data

1. **Zero Source Code Modification**:
   - Penyusunan dan pelaksanaan uji alur ini tidak mengubah kode sumber aplikasi (`.php`, `.blade.php`, `.js`, `.css`, `.sql`).
2. **Data Diinput dan Dibiarkan (Audit Trail Preservation)**:
   - **Setiap data yang diinput ke dalam sistem DIBIARKAN dan TIDAK BOLEH DIHAPUS**.
   - Data transaksi (absensi, lembur, cuti, perjalanan dinas, klaim settlement, adjustment, dan draf payroll) menjadi bagian dari rekaman audit historis (*immutable audit trail*).
   - Pengujian pembatalan (*cancel* / *soft-delete* / *invalidation*) hanya dilakukan pada fitur yang secara resmi menyediakan alur tersebut, tanpa menghapus data mentah dari database.
   - Penandaan data uji menggunakan format prefix: `UJ-25-<MODUL>-<TIMESTAMP>` (contoh: `UJ-25-LEMBUR-2026091801`).
3. **Cakupan Seluruh Aksi (Full Action Coverage)**:
   - Menguji setiap aksi yang tersedia: **CRUD** (Create, Read, Update, Detail), **Aksi Keputusan** (Approve, Return dengan alasan wajib, Reject), **Komentar Pembelaan**, **Aksi Massal** (*Bulk Decision*), **Pengaturan Kebijakan/Master**, serta **Cetak/Export PDF**.
4. **Alur Pengujian Berbasis CLI `agent-browser`**:
   - Seluruh langkah interaksi diuji menggunakan perintah CLI `agent-browser` resmi dengan sesi bernama terisolasi per pengujian modul.

---

## 2. Arsitektur Sesi CLI `agent-browser` & Tata Kelola Akun

### 2.1 File State Autentikasi Admin
Sesi autentikasi Admin disimpan secara lokal pada:
`development/tests/browser/.auth/admin.json`

File ini digunakan sebagai basis awal setiap pengujian untuk membuka panel administrasi atau melakukan simulasi peran.

### 2.2 Mekanisme Beralih Peran (*Role Impersonation* via `Login as`)
Untuk menguji antarmuka peran selain Administrator (Karyawan, Atasan/Manager, Bendahara, Ketua), sistem menggunakan fitur resmi `Login as`:

```powershell
# 1. Buka halaman master karyawan sebagai Admin
agent-browser --session <nama-sesi> open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Karyawan"
agent-browser --session <nama-sesi> wait --load networkidle

# 2. Ambil snapshot interaktif untuk melihat daftar karyawan dan tombol 'Login as'
agent-browser --session <nama-sesi> snapshot -i

# 3. Klik tombol 'Login as' pada baris akun yang dituju
agent-browser --session <nama-sesi> click "@e<ref_tombol_login_as>"
agent-browser --session <nama-sesi> wait --load networkidle
```

### 2.3 Pemulihan Sesi Kembali ke Administrator
Setelah pengujian peran selesai, kembalikan sesi ke Administrator melalui banner mode uji coba:

```powershell
# Klik tombol 'Kembali ke Akun Admin' pada banner bagian atas
agent-browser --session <nama-sesi> click "@e<ref_kembali_admin>"
agent-browser --session <nama-sesi> wait --load networkidle
```

---

## 3. Matriks Peran & Lingkup Modul HRIS

| Peran (Role Code) | Nama Tampilan | Hak Akses Utama | Menu yang Terlihat di Navigasi |
| :--- | :--- | :--- | :--- |
| `employee` | **Karyawan** | Hak mandiri (*self*): presensi, buat pengajuan, klaim, lihat slip. | Beranda Saya (`HRD-ESS`), Absensi (`HRD-Absensi`), Lembur (`HRD-Overtime`), Cuti & Izin (`HRD-Leave`), Perjalanan Dinas (`HRD-BusinessTrip`), Slip Gaji. |
| `manager` | **Atasan / Manager** | Supervisi tim: review kehadiran, verifikasi lembur, rekomendasi cuti. | Menu Karyawan Mandiri + Manajemen Lembur (`HRD-Overtime-Management`), Manajemen Cuti (`HRD-Leave-Management`), Approval (`HRD-Approval`). |
| `super_admin` / `admin` | **Administrator HRD** | Manajemen penuh modul HRD, konfigurasi master, preparer payroll. | Master Karyawan (`HRD-Karyawan`), Manajemen Absensi (`HRD-Absensi-Management`), Manajemen Lembur, Manajemen Cuti, Manajemen Dinas (`HRD-BusinessTrip-Management`), Payroll (`HRD-Payroll`), Komponen Gaji (`HRD-Karyawan-Komponen-Gaji`), Laporan (`HRD-Reporting`). |
| `bendahara` | **Bendahara / Keuangan** | Reviewer keuangan: verifikasi kwitansi dinas, verifikasi lembur, review payroll. | Approval (`HRD-Approval`), Manajemen Dinas & Settlement, Review Payroll (`HRD-Payroll-Review`), Laporan Keuangan/Payroll. |
| `ketua` | **Ketua / Pimpinan** | Otoritas eksekutif: persetujuan akhir dinas, eskalasi izin, persetujuan payroll. | Approval (`HRD-Approval`), Review Payroll (`HRD-Payroll-Review`), Dashboard Eksekutif. |
| `payroll_admin` | **Admin Payroll** | Pengelolaan teknis kalender kerja, komponen gaji, dan kalkulasi jam. | Payroll (`HRD-Payroll`), Kalender Kerja (`HRD-Payroll-Calendar`), Komponen Gaji, Slip Gaji. |
| `auditor` | **Auditor / Pengawas** | Audit trail & pemeriksaan log kepatuhan (read-only). | Log Audit HRD, Laporan Kehadiran & Lembur, Arsip Snapshot Payroll. |

---

## 4. Peta Dokumen Rencana Per Menu

Rangkaian user journey per menu disusun ke dalam berkas-berkas terpisah berikut:

```text
development/Rencana/
├── 25-README-USER-JOURNEY-HRIS.md            (Dokumen ini - Panduan Orkestrasi & Standar CLI)
├── 25A-USER-JOURNEY-ABSENSI.md               (Menu: Absensi & Manajemen Absensi)
├── 25B-USER-JOURNEY-LEMBUR.md                (Menu: Lembur & Manajemen Lembur)
├── 25C-USER-JOURNEY-IZIN-DAN-CUTI.md         (Menu: Cuti & Izin serta Manajemen Cuti/Izin)
├── 25D-USER-JOURNEY-DINAS-DAN-SETTLEMENT.md  (Menu: Perjalanan Dinas & Settlement Biaya)
└── 25E-USER-JOURNEY-PAYROLL.md               (Menu: Payroll, Review, Kalender, Komponen, & Slip)
```

---

## 5. Standar Format Eksekusi Langkah Pengujian CLI

Setiap berkas rencana menu mengadopsi struktur pengujian berikut:

1. **Prasyarat & Konfigurasi Awal**:
   - State sesi yang dimuat.
   - Akun atau peran yang digunakan.
   - Data penanda (*marker*) yang disiapkan.
2. **Alur Interaksi Berurutan (Happy Path)**:
   - Perintah terminal `agent-browser` baris demi baris (`open`, `snapshot -i`, `click`, `fill`, `select`).
   - Kode elemen referensi (`@e1`, `@e2`, dst.).
3. **Verifikasi Respon & State**:
   - Status kode HTTP (200 OK, 302 Redirect).
   - Indikator antarmuka (pesan alert sukses, badge status, baris baru pada tabel).
4. **Verifikasi Persistensi Pasca-Reload**:
   - Perintah `reload` via CLI untuk membuktikan data tersimpan permanen di database.
5. **Cakupan Seluruh Aksi yang Tersedia**:
   - Eksekusi Create, Read, Update/Edit, Detail View, Invalidate/Restore, Approve, Return, Reject, Defense Comment, Bulk Action, Konfigurasi Kebijakan/Master, dan Cetak/Export PDF.
6. **Jalur Negatif & Pengujian Batas Otorisasi (Negative Paths)**:
   - Pengujian akses tanpa hak (verifikasi 403 Forbidden atau penolakan navigasi).
   - Pengujian validasi input tidak sah (verifikasi pesan kesalahan di sisi form).
   - Pengujian batasan bisnis (*No Self-Approval*, batasan tanggal, limit jam/kuota).
7. **Penyimpanan Bukti Tangkapan Layar**:
   - Perintah capture tangkapan layar otomatis ke direktori `development/tests/browser/artifacts/`.

