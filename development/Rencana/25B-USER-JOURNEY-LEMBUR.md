# 25B — User Journey: Lembur & Manajemen Lembur (CLI agent-browser)

Status: **DOCUMENTED & READY FOR CLI TEST**  
Menu Terkait:
- `HRD-Overtime` (Karyawan Mandiri)
- `HRD-Overtime-Management` / `HRD-Overtime-Recap` (Manajemen Lembur Admin, Atasan, & Bendahara)
- `HRD-Overtime-Pdf` (Cetak Rekap / Dokumen SPKL Lembur Resmi)

---

## 1. Kebijakan Retensi Data & Penandaan Uji
- **Data Diinput dan Dibiarkan**: Setiap pengajuan lembur, justifikasi yang dipilih, dan keputusan persetujuan **dibiarkan tersimpan utuh di database sebagai rekaman historis**.
- Jam lembur yang disetujui (*approved*) akan menjadi dasar perhitungan upah lembur pada periode payroll berikutnya (N+1).
- Penanda data pengujian: `UJ-25-LEMBUR-<TIMESTAMP>` (contoh: `UJ-25-LEMBUR-2026091801`).

---

## 2. Persiapan Sesi CLI `agent-browser`

```powershell
# Sesi Karyawan untuk pengajuan lembur mandiri
$sessionKaryawan = "kjppt-uj25-lembur-emp"
agent-browser --session $sessionKaryawan state load development/tests/browser/.auth/admin.json

# Sesi Admin / Manajemen untuk verifikasi dan persetujuan
$sessionAdmin = "kjppt-uj25-lembur-adm"
agent-browser --session $sessionAdmin state load development/tests/browser/.auth/admin.json
```

---

## 3. User Journey 1: Karyawan (`employee`) — Pengajuan Lembur Mandiri

### 3.1 Langkah 1: Masuk Sebagai Karyawan via `Login as`
```powershell
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Karyawan"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan click "@e<ref_login_as_karyawan>"
agent-browser --session $sessionKaryawan wait --load networkidle
```

### 3.2 Langkah 2: Membuka Menu Lembur & Memeriksa Kuota
```powershell
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Overtime"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-lembur-01-beranda-karyawan.png
```
- **Elemen yang Ditinjau**:
  - Kartu limit lembur bulanan (misal: Batas maksimal 60 jam/bulan, jam terpakai, sisa jam yang diperbolehkan).
  - Tabel riwayat pengajuan lembur sebelumnya.
  - Tombol *"Ajukan Lembur"*.

### 3.3 Langkah 3: Membuat Pengajuan Lembur Baru
> *Prasyarat Bisnis*: Karyawan harus memiliki riwayat absensi check-in dan check-out yang sah pada tanggal yang dipilih.

```powershell
# 1. Klik tombol 'Ajukan Lembur'
agent-browser --session $sessionKaryawan click "@e<ref_tombol_ajukan_lembur>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i

# 2. Pilih tanggal lembur (tanggal dengan absensi valid)
agent-browser --session $sessionKaryawan fill "@e<ref_input_tanggal_lembur>" "2026-09-18"

# 3. Masukkan jam mulai dan jam selesai lembur
agent-browser --session $sessionKaryawan fill "@e<ref_input_time_in>" "17:30"
agent-browser --session $sessionKaryawan fill "@e<ref_input_time_out>" "20:30"

# 4. Pilih minimal satu checkbox justifikasi pekerjaan
agent-browser --session $sessionKaryawan click "@e<ref_checkbox_justifikasi_1>"
agent-browser --session $sessionKaryawan click "@e<ref_checkbox_justifikasi_2>"

# 5. Masukkan catatan rincian tugas
agent-browser --session $sessionKaryawan fill "@e<ref_textarea_catatan>" "UJ-25-LEMBUR: Penyelesaian audit rekonsiliasi data operasional"

# 6. Kirim pengajuan
agent-browser --session $sessionKaryawan click "@e<ref_tombol_kirim_pengajuan>"
agent-browser --session $sessionKaryawan wait --load networkidle

# 7. Verifikasi feedback & snapshot
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-lembur-02-pengajuan-berhasil.png
```
- **Feedback yang Diharapkan**:
  - Tampil notifikasi sukses: *"Pengajuan lembur berhasil dikirim"*.
  - Total durasi terhitung otomatis: **3 jam (180 menit)**.
  - Baris baru muncul pada tabel riwayat dengan badge status: **Menunggu Persetujuan**.

### 3.4 Langkah 4: Pembatalan Pengajuan Lembur (*Cancel Action*)
```powershell
# Karyawan dapat membatalkan pengajuan yang berstatus pending jika terjadi perubahan rencana
agent-browser --session $sessionKaryawan click "@e<ref_tombol_batalkan_lembur>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i

# Konfirmasi pembatalan
agent-browser --session $sessionKaryawan click "@e<ref_konfirmasi_batal>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Hasil**: Status pengajuan berubah menjadi **Dibatalkan (Canceled)** tanpa menghapus baris dari histori.

### 3.5 Langkah 5: Uji Persistensi Data Pasca-Reload
```powershell
agent-browser --session $sessionKaryawan reload
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Hasil**: Seluruh pengajuan (baik yang berstatus menunggu maupun dibatalkan) tetap tampil utuh setelah halaman dimuat ulang.

---

## 4. User Journey 2: Atasan Langsung / Manager (`manager`) — Evaluasi & Keputusan Lembur

### 4.1 Langkah 1: Membuka Antrean Manajemen Lembur
```powershell
# 1. Impersonasi sebagai Manager
# 2. Buka halaman Manajemen Lembur
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Overtime-Management"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-lembur-03-manager-antrean.png
```

### 4.2 Langkah 2: Evaluasi & Keputusan Persetujuan (*Approve*)
```powershell
# 1. Klik baris pengajuan lembur untuk melihat detail jam kerja aktual vs jam lembur
agent-browser --session $sessionAdmin click "@e<ref_baris_pengajuan_lembur>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i

# 2. Klik tombol 'Setujui' (Approve)
agent-browser --session $sessionAdmin click "@e<ref_tombol_approve_lembur>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Verifikasi perubahan status
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-lembur-04-manager-disetujui.png
```
- **Feedback**: Status lembur berubah menjadi **Disetujui (Approved)**. Audit mencatat nama manager dan waktu persetujuan.

### 4.3 Langkah 3: Pengembalian dengan Catatan Revisi (*Return Action*)
```powershell
# 1. Pada pengajuan lain, klik tombol 'Kembalikan' (Return)
agent-browser --session $sessionAdmin click "@e<ref_tombol_return_lembur>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i

# 2. Isi catatan revisi yang wajib diisi
agent-browser --session $sessionAdmin fill "@e<ref_textarea_alasan_return>" "UJ-25-LEMBUR: Mohon perjelas output laporan pekerjaan yang diselesaikan"
agent-browser --session $sessionAdmin click "@e<ref_konfirmasi_return>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Verifikasi status
agent-browser --session $sessionAdmin snapshot -i
```
- **Hasil**: Status berubah menjadi **Dikembalikan (Returned)**. Karyawan dapat melihat catatan dan memperbaiki pengajuannya.

---

## 5. User Journey 3: Administrator HRD (`super_admin`) — Rekapitulasi & Tata Kelola Kebijakan

### 5.1 Langkah 1: Membuka Rekap Lembur Organisasi & Cetak Dokumen PDF
```powershell
# 1. Buka halaman rekapitulasi lembur
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Overtime-Recap"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-lembur-05-admin-rekap.png

# 2. Buka route cetak PDF resmi SPKL
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Overtime-Pdf"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-lembur-06-admin-pdf-view.png
```
- **Hasil**: Format dokumen cetak surat perintah kerja lembur (SPKL) dan rekap jam terakumulasi termuat rapi sesuai standar cetak.

### 5.2 Langkah 2: Konfigurasi Batas Limit Jam Lembur Bulanan
```powershell
# Buka kembali menu manajemen lembur
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Overtime-Management"
agent-browser --session $sessionAdmin wait --load networkidle

# 1. Klik tombol 'Atur Batas Lembur'
agent-browser --session $sessionAdmin click "@e<ref_tombol_atur_limit>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i

# 2. Ubah angka limit bulanan (misal: 60 jam menjadi 72 jam)
agent-browser --session $sessionAdmin fill "@e<ref_input_limit_jam>" "72"
agent-browser --session $sessionAdmin click "@e<ref_tombol_simpan_limit>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Verifikasi persistensi limit baru
agent-browser --session $sessionAdmin snapshot -i
```
- **Hasil**: Konfigurasi limit jam lembur tersimpan dan berlaku untuk seluruh pengajuan baru berikutnya.

### 5.3 Langkah 3: Pengelolaan Master Template Checkbox Justifikasi
```powershell
# 1. Klik tab/bagian 'Kelola Justifikasi Lembur'
agent-browser --session $sessionAdmin click "@e<ref_tab_kelola_justifikasi>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i

# 2. Tambah opsi justifikasi baru
agent-browser --session $sessionAdmin fill "@e<ref_input_teks_justifikasi>" "UJ-25: Pemeliharaan Server & Infrastruktur Koperasi"
agent-browser --session $sessionAdmin click "@e<ref_tombol_tambah_justifikasi>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Toggle aktif/nonaktif salah satu justifikasi
agent-browser --session $sessionAdmin click "@e<ref_toggle_status_justifikasi>"
agent-browser --session $sessionAdmin wait --load networkidle

# 4. Verifikasi perubahan pada tabel justifikasi
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-lembur-07-admin-master-justifikasi.png
```

### 5.4 Langkah 4: Aksi Keputusan Massal (*Bulk Decide Action*)
```powershell
# 1. Centang beberapa pengajuan lembur yang berstatus pending
agent-browser --session $sessionAdmin click "@e<ref_check_lembur_1>"
agent-browser --session $sessionAdmin click "@e<ref_check_lembur_2>"

# 2. Pilih aksi massal 'Setujui Semua yang Dipilih'
agent-browser --session $sessionAdmin click "@e<ref_dropdown_bulk_lembur>"
agent-browser --session $sessionAdmin click "@e<ref_opsi_bulk_approve>"
agent-browser --session $sessionAdmin click "@e<ref_tombol_eksekusi_bulk>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Verifikasi hasil persetujuan massal
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-lembur-08-admin-bulk-approved.png
```

---

## 6. User Journey 4: Bendahara / Payroll Admin (`bendahara`, `payroll_admin`)
```powershell
# Buka halaman manajemen lembur dengan sesi keuangan/payroll
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Overtime-Management"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
```
- **Tujuan Verifikasi**:
  - Bendahara memastikan seluruh lembur yang berstatus **Disetujui (Approved)** memiliki bukti absensi yang valid.
  - Memverifikasi total jam terakumulasi untuk siap ditarik secara otomatis oleh modul Payroll pada siklus cut-off tanggal 25 bulan berikutnya.

---

## 7. Jalur Negatif & Pengujian Keamanan Otorisasi (CLI)

### 7.1 Uji 1: Pengajuan Lembur pada Tanggal Tanpa Absensi Valid
```powershell
# Menggunakan sesi Karyawan, buat pengajuan pada tanggal di mana karyawan alpa / tidak check-in
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Overtime"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan click "@e<ref_tombol_ajukan_lembur>"
agent-browser --session $sessionKaryawan fill "@e<ref_input_tanggal_lembur>" "2026-09-01"
agent-browser --session $sessionKaryawan fill "@e<ref_input_time_in>" "17:00"
agent-browser --session $sessionKaryawan fill "@e<ref_input_time_out>" "19:00"
agent-browser --session $sessionKaryawan click "@e<ref_checkbox_justifikasi_1>"
agent-browser --session $sessionKaryawan click "@e<ref_tombol_kirim_pengajuan>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-lembur-09-error-tanpa-absensi.png
```
- **Ekspektasi Validasi**:
  - Sistem mengembalikan status HTTP **422 Unprocessable Entity** dengan pesan error bisnis: *"Tidak ditemukan data kehadiran yang valid pada tanggal yang dipilih"*.

### 7.2 Uji 2: Pengajuan Ganda pada Tanggal yang Sama (*Duplicate Submit*)
```powershell
# Mengajukan kembali lembur pada tanggal yang sudah memiliki pengajuan aktif
agent-browser --session $sessionKaryawan fill "@e<ref_input_tanggal_lembur>" "2026-09-18"
agent-browser --session $sessionKaryawan click "@e<ref_tombol_kirim_pengajuan>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Ekspektasi Validasi**:
  - Sistem mengembalikan status HTTP **409 Conflict** dengan pesan error: *"Pengajuan lembur pada tanggal tersebut sudah pernah dibuat"*.

### 7.3 Uji 3: Jam Selesai Mendahului Jam Mulai (*Time Logic*)
```powershell
agent-browser --session $sessionKaryawan fill "@e<ref_input_time_in>" "20:00"
agent-browser --session $sessionKaryawan fill "@e<ref_input_time_out>" "18:00"
agent-browser --session $sessionKaryawan click "@e<ref_tombol_kirim_pengajuan>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Ekspektasi Validasi**:
  - Form menampilkan peringatan: *"Jam selesai lembur tidak boleh lebih awal dari jam mulai"*.

### 7.4 Uji 4: Karyawan Memaksa Akses Route Manajemen Lembur
```powershell
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Overtime-Management"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Ekspektasi Keamanan**:
  - Akses ditolak dengan kode **403 Forbidden** atau pengalihan ke dashboard ESS.

---

## 8. Checklist Bukti & Keberhasilan Uji CLI
- [ ] Pengajuan lembur mandiri berhasil dengan perhitungan durasi otomatis.
- [ ] Data pengajuan dibiarkan tersimpan di database tanpa penghapusan.
- [ ] Pembatalan pengajuan pending oleh karyawan mencatat status pembatalan.
- [ ] Manager berhasil menyetujui (*approve*) dan mengembalikan (*return*) lembur dengan catatan alasan.
- [ ] Admin berhasil mengubah konfigurasi limit jam lembur bulanan.
- [ ] Master checkbox justifikasi lembur dapat ditambahkan dan di-toggle.
- [ ] Aksi massal (*bulk decide*) berjalan mulus.
- [ ] Dokumen PDF rekap lembur resmi termuat sempurna.
- [ ] Penolakan validasi pengajuan tanpa absensi (422) dan pengajuan ganda (409) terverifikasi.

