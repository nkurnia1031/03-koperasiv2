# 25A — User Journey: Absensi & Manajemen Absensi (CLI agent-browser)

Status: **DOCUMENTED & READY FOR CLI TEST**  
Menu Terkait:
- `HRD-Absensi` (Karyawan Mandiri)
- `HRD-Absensi-Management` (Manajemen Absensi Admin & Atasan)
- `HRD-Absensi-QR` (Halaman QR Code Absensi)

---

## 1. Kebijakan Retensi Data & Penandaan Uji
- **Data Diinput dan Dibiarkan**: Setiap record absensi (check-in/check-out) yang diinput melalui peramban **dibiarkan tersimpan secara permanen di database**.
- Perubahan status validitas (*invalidation* / *restore*) tidak menghapus log mentah, melainkan mencatat riwayat audit pembatalan.
- Format penanda pengujian (*marker* catatan/alasan): `UJ-25-ABSENSI-<TIMESTAMP>`.

---

## 2. Persiapan Sesi CLI `agent-browser`

```powershell
# Scope sesi untuk pengujian Absensi Karyawan
$sessionKaryawan = "kjppt-uj25-absensi-emp"
agent-browser --session $sessionKaryawan state load development/tests/browser/.auth/admin.json

# Scope sesi untuk pengujian Manajemen Absensi Admin
$sessionAdmin = "kjppt-uj25-absensi-adm"
agent-browser --session $sessionAdmin state load development/tests/browser/.auth/admin.json
```

---

## 3. User Journey 1: Karyawan (`employee`) — Presensi Harian Mandiri

### 3.1 Langkah 1: Masuk Sebagai Karyawan via Impersonasi
```powershell
# 1. Buka master karyawan dengan sesi Karyawan
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Karyawan"
agent-browser --session $sessionKaryawan wait --load networkidle

# 2. Ambil snapshot untuk menemukan tombol 'Login as' pada akun Karyawan UAT
agent-browser --session $sessionKaryawan snapshot -i

# 3. Klik tombol Login as
agent-browser --session $sessionKaryawan click "@e<ref_login_as_karyawan>"
agent-browser --session $sessionKaryawan wait --load networkidle
```

### 3.2 Langkah 2: Membuka Menu Absensi & Memeriksa Kondisi Awal
```powershell
# Buka halaman absensi karyawan
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Absensi"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i

# Tangkap layar kondisi awal
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-absensi-01-beranda-karyawan.png
```
- **Verifikasi Tampilan**:
  - Jam server real-time berjalan aktif.
  - Kartu informasi lokasi kantor (nama kantor, titik koordinat, radius geofence).
  - Status presensi hari ini (Belum Absen / Sudah Absen Masuk).

### 3.3 Langkah 3: Eksekusi Check-In (Presensi Masuk)
```powershell
# 1. Klik tombol 'Ambil Foto & Check In'
agent-browser --session $sessionKaryawan click "@e<ref_tombol_checkin>"
agent-browser --session $sessionKaryawan wait --load networkidle

# 2. Snapshot untuk memeriksa konfirmasi dan respons
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-absensi-02-checkin-berhasil.png
```
- **Respon & Feedback yang Diharapkan**:
  - Tampil notifikasi/toast sukses: *"Check-in berhasil tercatat"*.
  - Badge status berubah menjadi: **Hadir** (atau **Terlambat** jika melewati jam masuk toleransi).
  - Jam masuk tercatat persis sesuai waktu server.

### 3.4 Langkah 4: Eksekusi Check-Out (Presensi Pulang)
```powershell
# 1. Pada akhir jam kerja, klik tombol 'Check Out'
agent-browser --session $sessionKaryawan click "@e<ref_tombol_checkout>"
agent-browser --session $sessionKaryawan wait --load networkidle

# 2. Verifikasi status
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-absensi-03-checkout-berhasil.png
```
- **Respon & Feedback yang Diharapkan**:
  - Tampil pesan sukses *"Check-out berhasil disimpan"*.
  - Jam pulang terisi lengkap, durasi menit kerja terhitung.

### 3.5 Langkah 5: Uji Persistensi Data Pasca-Reload
```powershell
# Muat ulang halaman dan verifikasi data tidak hilang
agent-browser --session $sessionKaryawan reload
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Hasil**: Data check-in dan check-out hari ini tetap tampil utuh di tabel riwayat presensi pribadi.

---

## 4. User Journey 2: Administrator HRD (`super_admin`) — Manajemen & Audit Absensi

### 4.1 Langkah 1: Membuka Halaman Manajemen Absensi
```powershell
# Buka halaman manajemen absensi
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Absensi-Management"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-absensi-04-admin-tabel-log.png
```
- **Elemen yang Diverifikasi**:
  - Filter tanggal awal dan tanggal akhir terintegrasi dengan tabel DataTables.
  - Filter pilihan karyawan dan status validitas (*Semua*, *Valid*, *Dibatalkan/Invalid*).
  - Kolom tabel: Nama Karyawan, Tanggal, Jam Masuk, Jam Pulang, Foto Bukti, Jarak (meter), Status Keabsahan, dan Aksi.

### 4.2 Langkah 2: Pemeriksaan Bukti Foto & Jarak Geofence
```powershell
# 1. Klik ikon/tombol 'Lihat Bukti Foto' pada baris absensi terbaru
agent-browser --session $sessionAdmin click "@e<ref_tombol_lihat_bukti>"
agent-browser --session $sessionAdmin wait --load networkidle

# 2. Snapshot modal bukti foto
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-absensi-05-admin-bukti-foto-modal.png

# 3. Tutup modal bukti
agent-browser --session $sessionAdmin click "@e<ref_tutup_modal_bukti>"
```
- **Hasil**: Foto selfie karyawan dari webcam dan rincian jarak koordinat presensi terhadap titik pusat kantor tampil jelas.

### 4.3 Langkah 3: Aksi Invalidation (Pembatalan Keabsahan Absensi)
```powershell
# 1. Klik tombol 'Batalkan Keabsahan' (Invalidate) pada salah satu baris absensi
agent-browser --session $sessionAdmin click "@e<ref_tombol_invalidate>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i

# 2. Isi formulir alasan pembatalan
agent-browser --session $sessionAdmin fill "@e<ref_input_alasan_invalidate>" "UJ-25-ABSENSI: Foto tidak jelas / di luar radius kantor"
agent-browser --session $sessionAdmin click "@e<ref_konfirmasi_invalidate>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Verifikasi perubahan badge status
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-absensi-06-admin-invalidated.png
```
- **Feedback**: Status absensi berubah dari **Valid** menjadi **Dibatalkan (Invalid)**. Catatan alasan, nama administrator pengubah, dan stempel waktu terekam dalam audit.

### 4.4 Langkah 4: Aksi Restore (Pemulihan Keabsahan)
```powershell
# 1. Klik tombol 'Pulihkan Keabsahan' (Restore) pada baris yang telah dibatalkan
agent-browser --session $sessionAdmin click "@e<ref_tombol_restore>"
agent-browser --session $sessionAdmin wait --load networkidle

# 2. Konfirmasi pemulihan
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin click "@e<ref_konfirmasi_restore>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Verifikasi status kembali Valid
agent-browser --session $sessionAdmin snapshot -i
```
- **Hasil**: Status absensi kembali aktif menjadi **Valid**, siap diproses ke perhitungan payroll.

### 4.5 Langkah 5: Aksi Massal (*Bulk Validity Action*)
```powershell
# 1. Centang beberapa checkbox baris data absensi pada tabel
agent-browser --session $sessionAdmin click "@e<ref_checkbox_row_1>"
agent-browser --session $sessionAdmin click "@e<ref_checkbox_row_2>"

# 2. Pilih aksi massal 'Tandai Valid' pada dropdown aksi tabel
agent-browser --session $sessionAdmin click "@e<ref_dropdown_bulk_action>"
agent-browser --session $sessionAdmin click "@e<ref_opsi_bulk_valid>"
agent-browser --session $sessionAdmin click "@e<ref_tombol_terapkan_bulk>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Verifikasi pembaruan massal
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-absensi-07-admin-bulk-validity.png
```

### 4.6 Langkah 6: Konfigurasi Titik Lokasi Kantor & Radius Geofence (Map Picker)
```powershell
# 1. Klik tombol 'Atur Lokasi Kantor' untuk membuka modal peta interaktif
agent-browser --session $sessionAdmin click "@e<ref_tombol_atur_lokasi>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i

# 2. Ubah nilai radius toleransi (misal: dari 100 meter menjadi 150 meter)
agent-browser --session $sessionAdmin fill "@e<ref_input_radius_meter>" "150"
agent-browser --session $sessionAdmin click "@e<ref_tombol_simpan_lokasi>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Verifikasi pesan sukses
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-absensi-08-admin-simpan-lokasi.png
```
- **Hasil**: Pengaturan radius baru tersimpan dan hanya berlaku untuk pencatatan presensi berikutnya tanpa merusak snapshot historis yang sudah ada.

### 4.7 Langkah 7: Manajemen Halaman QR Code Absensi
```powershell
# Buka halaman QR Absensi
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Absensi-QR"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-absensi-09-admin-qr-page.png
```
- **Hasil**: Tampilan QR code absensi dinamis termuat dengan indikator masa kedaluwarsa token.

---

## 5. User Journey 3: Atasan / Manager (`manager`) — Pemantauan Kehadiran Tim
```powershell
# 1. Buka sesi manager (Login as Manager)
# 2. Buka halaman Manajemen Absensi
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Absensi-Management"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
```
- **Hak Akses**: Manager dapat melihat rekap dan foto bukti kehadiran staf divisinya untuk evaluasi kedisiplinan kerja tanpa mengubah konfigurasi titik kantor.

---

## 6. Jalur Negatif & Pengujian Keamanan Otorisasi (CLI)

### 6.1 Uji 1: Karyawan Biasa Mencoba Membuka Route Manajemen Absensi
```powershell
# Menggunakan sesi Karyawan, coba paksa akses URL Manajemen
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Absensi-Management"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-absensi-10-karyawan-denied.png
```
- **Ekspektasi Keamanan**:
  - Akses ditolak dengan kode HTTP **403 Forbidden** atau dialihkan (*redirect*) ke Beranda ESS dengan pesan *"Anda tidak memiliki izin mengakses halaman manajemen absensi"*.

### 6.2 Uji 2: Pembatalan Keabsahan Tanpa Mengisi Alasan Wajib
```powershell
# Menggunakan sesi Admin, buka modal invalidate lalu submit tanpa mengisi form alasan
agent-browser --session $sessionAdmin click "@e<ref_tombol_invalidate>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin fill "@e<ref_input_alasan_invalidate>" ""
agent-browser --session $sessionAdmin click "@e<ref_konfirmasi_invalidate>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
```
- **Ekspektasi Validasi**:
  - Sistem menolak penyimpanan dan menampilkan pesan validasi: *"Alasan pembatalan keabsahan absensi wajib diisi"*.

---

## 7. Checklist Bukti & Keberhasilan Uji CLI
- [ ] Record absensi tersimpan utuh di database (tidak ada data yang dihapus).
- [ ] Check-in dan check-out berhasil dengan data stempel waktu persisten.
- [ ] Modal bukti foto webcam dan jarak geofence dapat dibuka dan ditinjau.
- [ ] Invalidation dan Restore mencatat stempel waktu serta alasan audit.
- [ ] Aksi massal (*bulk action*) berjalan tanpa error.
- [ ] Konfigurasi lokasi dan radius kantor berhasil disimpan.
- [ ] Percobaan akses karyawan ke route manajemen berhasil ditolak (fail-closed).

