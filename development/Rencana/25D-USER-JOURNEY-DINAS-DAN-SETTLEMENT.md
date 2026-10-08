# 25D — User Journey: Perjalanan Dinas & Settlement (CLI agent-browser)

Status: **DOCUMENTED & READY FOR CLI TEST**  
Menu Terkait:
- `HRD-BusinessTrip` (Karyawan Mandiri - Daftar & Form SPPD)
- `HRD-BusinessTrip-Detail` (Detail Perjalanan Dinas Karyawan)
- `HRD-BusinessTrip-Settlement-Detail` (Form Pertanggungjawaban Biaya / Settlement Pasca-Dinas)
- `HRD-BusinessTrip-Management` (Manajemen Dinas & Settlement Verifikator Multi-Role)
- Cetak Dokumen: `HRD-BusinessTrip-PrintSppd` & `HRD-BusinessTrip-PrintSettlement`

---

## 1. Kebijakan Retensi Data & Penandaan Uji
- **Data Diinput dan Dibiarkan**: Seluruh data permohonan dinas (SPPD), multi-leg itinerary, uang muka, berkas surat tugas, rincian biaya settlement realisasi, kwitansi/nota, serta riwayat koreksi dan komentar verifikator **dibiarkan tersimpan permanen di database**.
- Setiap pengeluaran yang telah disahkan (*verified/posted*) akan menjadi arsip pertanggungjawaban keuangan dan dasar klaim penggantian pada modul Payroll jika relevan.
- Penanda data pengujian: `UJ-25-TRIP-<TIMESTAMP>` (contoh: `UJ-25-TRIP-2026091801`).

---

## 2. Persiapan Sesi CLI `agent-browser`

```powershell
# Sesi Karyawan (Pemohon Dinas & Klaim Settlement)
$sessionKaryawan = "kjppt-uj25-trip-emp"
agent-browser --session $sessionKaryawan state load development/tests/browser/.auth/admin.json

# Sesi Admin HRD (Verifikator Tahap 1 & Pengelola Master Tarif)
$sessionAdmin = "kjppt-uj25-trip-adm"
agent-browser --session $sessionAdmin state load development/tests/browser/.auth/admin.json

# Sesi Bendahara (Verifikator Keuangan & Settlement)
$sessionBendahara = "kjppt-uj25-trip-fin"
agent-browser --session $sessionBendahara state load development/tests/browser/.auth/admin.json

# Sesi Ketua (Persetujuan Akhir Pimpinan)
$sessionKetua = "kjppt-uj25-trip-lead"
agent-browser --session $sessionKetua state load development/tests/browser/.auth/admin.json
```

---

## 3. User Journey 1: Karyawan (`employee`) — Pengajuan Surat Perintah Perjalanan Dinas (SPPD)

### 3.1 Langkah 1: Masuk Sebagai Karyawan via `Login as`
```powershell
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Karyawan"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan click "@e<ref_login_as_karyawan>"
agent-browser --session $sessionKaryawan wait --load networkidle
```

### 3.2 Langkah 2: Membuka Menu Perjalanan Dinas
```powershell
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-BusinessTrip"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-trip-01-beranda-karyawan.png
```
- **Elemen yang Diverifikasi**:
  - Tombol *"Ajukan Perjalanan Dinas"*.
  - Tabel riwayat perjalanan dinas (Nomor SPPD, Nama Dinas, Tujuan, Tanggal, Uang Muka, Status Alur, Aksi).

### 3.3 Langkah 3: Pengisian Formulir Pengajuan SPPD & Multi-leg Itinerary
```powershell
# 1. Klik tombol 'Ajukan Perjalanan Dinas'
agent-browser --session $sessionKaryawan click "@e<ref_tombol_ajukan_dinas>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i

# 2. Isi identitas penugasan dinas
agent-browser --session $sessionKaryawan fill "@e<ref_input_nama_dinas>" "UJ-25-TRIP: Koordinasi Kerjasama & Pelatihan Koperasi Mitra"
agent-browser --session $sessionKaryawan fill "@e<ref_input_tujuan_dinas>" "Jakarta Pusat"
agent-browser --session $sessionKaryawan fill "@e<ref_input_tgl_mulai_dinas>" "2026-10-05"
agent-browser --session $sessionKaryawan fill "@e<ref_input_tgl_selesai_dinas>" "2026-10-08"

# 3. Masukkan rincian multi-leg itinerary (Keberangkatan & Kepulangan)
agent-browser --session $sessionKaryawan fill "@e<ref_input_leg1_asal>" "Dumai / Pekanbaru"
agent-browser --session $sessionKaryawan fill "@e<ref_input_leg1_tujuan>" "Jakarta (CGK)"
agent-browser --session $sessionKaryawan fill "@e<ref_input_leg1_transport>" "Pesawat Udara"

# 4. Pilih moda transportasi & penginapan
agent-browser --session $sessionKaryawan click "@e<ref_check_kendaraan_udara>"
agent-browser --session $sessionKaryawan click "@e<ref_check_kendaraan_darat>"
agent-browser --session $sessionKaryawan fill "@e<ref_input_hotel>" "Hotel Santika Premier Hayam Wuruk"

# 5. Ajukan estimasi uang muka (Cash Advance)
agent-browser --session $sessionKaryawan fill "@e<ref_input_uang_muka>" "3500000"

# 6. Unggah dokumen surat tugas / memo dinas
agent-browser --session $sessionKaryawan fill "@e<ref_input_dokumen_sppd>" "d:\Laragon\www\2024\panel.koperasi-ppt.com\development\tests\fixtures\surat_tugas_demo.pdf"

# 7. Kirim pengajuan SPPD
agent-browser --session $sessionKaryawan click "@e<ref_tombol_kirim_sppd>"
agent-browser --session $sessionKaryawan wait --load networkidle

# 8. Verifikasi feedback & nomor referensi
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-trip-02-sppd-terkirim.png
```
- **Feedback yang Diharapkan**:
  - Tampil notifikasi sukses pengajuan.
  - Nomor referensi SPPD diterbitkan secara otomatis (contoh: `TRIP-20260918-001`).
  - Status alur berada pada: **Menunggu Verifikasi Admin**.

### 3.4 Langkah 4: Pembatalan Pengajuan SPPD (*Cancel Action*)
```powershell
# Karyawan dapat membatalkan pengajuan dinas yang belum disetujui admin
agent-browser --session $sessionKaryawan click "@e<ref_tombol_batalkan_sppd>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan click "@e<ref_konfirmasi_batal_sppd>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Hasil**: Status pengajuan tercatat sebagai **Dibatalkan (Canceled)** tanpa menghilangkan data dari database.

---

## 4. User Journey 2: Administrator HRD (`super_admin`) — Verifikasi SPPD & Master Tarif Standar

### 4.1 Langkah 1: Membuka Halaman Manajemen Dinas
```powershell
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-BusinessTrip-Management"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-trip-03-admin-manajemen.png
```

### 4.2 Langkah 2: Pengelolaan Master Tarif Standar (*Default Expenses & Rates*)
```powershell
# 1. Buka tab/modal 'Pengaturan Tarif Standar Dinas'
agent-browser --session $sessionAdmin click "@e<ref_tombol_tarif_standar>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i

# 2. Verifikasi dan atur rate standar perusahaan:
# - Transport Lokal: Rp250.000
# - Uang Saku Harian (Daily Allowance): Rp100.000
# - Laundry: Rp25.000
# - Plafon Hotel Staff: Rp500.000
agent-browser --session $sessionAdmin fill "@e<ref_rate_transport>" "250000"
agent-browser --session $sessionAdmin fill "@e<ref_rate_allowance>" "100000"
agent-browser --session $sessionAdmin fill "@e<ref_rate_laundry>" "25000"
agent-browser --session $sessionAdmin click "@e<ref_simpan_tarif_standar>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Verifikasi persistensi tarif
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-trip-04-admin-master-tarif.png
```

### 4.3 Langkah 3: Meninjau Detail Pengajuan SPPD pada Halaman Terpisah
```powershell
# Buka halaman detail SPPD (menggunakan halaman mandiri, bukan modal besar)
agent-browser --session $sessionAdmin click "@e<ref_tombol_detail_sppd>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-trip-05-admin-detail-page.png
```

### 4.4 Langkah 4: Koreksi Data & Persetujuan Admin (Tahap 1)
```powershell
# 1. Jika ada perubahan rute atau uang muka, lakukan koreksi dengan alasan wajib
agent-browser --session $sessionAdmin fill "@e<ref_input_koreksi_uang_muka>" "3000000"
agent-browser --session $sessionAdmin fill "@e<ref_textarea_alasan_koreksi>" "UJ-25-TRIP: Penyesuaian uang muka berdasarkan ketersediaan tiket hemat"
agent-browser --session $sessionAdmin click "@e<ref_tombol_simpan_koreksi>"
agent-browser --session $sessionAdmin wait --load networkidle

# 2. Eksekusi persetujuan tahap Admin
agent-browser --session $sessionAdmin click "@e<ref_tombol_approve_admin>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
```
- **Feedback**: Status beralih menjadi **Menunggu Verifikasi Bendahara**. Riwayat alasan koreksi terekam dalam *comment history*.

---

## 5. User Journey 3: Bendahara (`bendahara`) — Verifikasi Anggaran & Persetujuan Tahap 2
```powershell
# 1. Impersonasi sebagai Bendahara
# 2. Buka antrean manajemen dinas
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-BusinessTrip-Management"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i

# 3. Buka detail pengajuan, verifikasi kesiapan dana kas bon
agent-browser --session $sessionAdmin click "@e<ref_tombol_detail_sppd>"
agent-browser --session $sessionAdmin wait --load networkidle

# 4. Klik tombol 'Setujui Anggaran' (Approve Tahap 2)
agent-browser --session $sessionAdmin click "@e<ref_tombol_approve_bendahara>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-trip-06-bendahara-approved.png
```
- **Hasil**: Status pengajuan beralih menjadi **Menunggu Persetujuan Ketua**.

---

## 6. User Journey 4: Ketua / Pimpinan (`ketua`) — Final Approval & Cetak SPPD Resmi

### 6.1 Langkah 1: Persetujuan Akhir oleh Pimpinan
```powershell
# 1. Impersonasi sebagai Ketua
# 2. Buka menu Approval
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Approval"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i

# 3. Klik pengajuan dinas, tinjau audit trail, lalu berikan persetujuan akhir
agent-browser --session $sessionAdmin click "@e<ref_baris_dinas_ketua>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin click "@e<ref_tombol_final_approve_ketua>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-trip-07-ketua-final-approved.png
```
- **Feedback**: Status SPPD resmi menjadi **Disetujui (Approved)**. Uang muka siap dicairkan kasir.

### 6.2 Langkah 2: Karyawan Mencetak Surat Perintah Perjalanan Dinas Resmi
```powershell
# Karyawan membuka route cetak SPPD
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-BusinessTrip-PrintSppd"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-trip-08-print-sppd.png
```
- **Hasil**: Format dokumen cetak resmi Surat Perintah Perjalanan Dinas termuat lengkap dengan nomor surat, tanda tangan pengesahan, dan rincian penugasan.

---

## 7. User Journey 5: Pelaksanaan Settlement Biaya Pasca-Dinas

Setelah masa perjalanan dinas selesai, karyawan dan bagian keuangan melakukan rekonsiliasi pengeluaran riil (*Settlement*).

### 7.1 Langkah 1: Karyawan Mengisi Formulir Realisasi Pengeluaran & Bukti Struk
```powershell
# 1. Buka halaman detail settlement perjalanan dinas
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-BusinessTrip-Settlement-Detail"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-trip-09-karyawan-settlement-form.png

# 2. Input pengeluaran riil:
# - Tiket Pesawat (Boarding pass & struk terlampir): Rp1.800.000
# - Transport Lokal & Taksi: Rp350.000
# - Hotel 3 Malam: Rp1.200.000
# - Uang Harian 4 Hari: Rp400.000
# - Laundry: Rp50.000
agent-browser --session $sessionKaryawan fill "@e<ref_input_biaya_tiket>" "1800000"
agent-browser --session $sessionKaryawan fill "@e<ref_input_biaya_transport>" "350000"
agent-browser --session $sessionKaryawan fill "@e<ref_input_biaya_hotel>" "1200000"
agent-browser --session $sessionKaryawan fill "@e<ref_input_biaya_allowance>" "400000"
agent-browser --session $sessionKaryawan fill "@e<ref_input_biaya_laundry>" "50000"

# 3. Unggah multi-file kwitansi & boarding pass
agent-browser --session $sessionKaryawan fill "@e<ref_upload_kwitansi>" "d:\Laragon\www\2024\panel.koperasi-ppt.com\development\tests\fixtures\kwitansi_dinas_demo.pdf"

# 4. Periksa kalkulasi otomatis sistem:
# - Total Realisasi Biaya: Rp3.800.000
# - Uang Muka yang Diterima: Rp3.000.000
# - Selisih: Rp800.000 (Status: PAYABLE - Perusahaan mengganti ke Karyawan)
agent-browser --session $sessionKaryawan snapshot -i

# 5. Kirim klaim settlement
agent-browser --session $sessionKaryawan click "@e<ref_tombol_kirim_settlement>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-trip-10-settlement-terkirim.png
```

### 7.2 Langkah 2: Karyawan Memberikan Catatan Klarifikasi / Pembelaan (*Self Comment*)
```powershell
# Tambahkan komentar penjelasan mengenai kelebihan biaya transport lokal
agent-browser --session $sessionKaryawan fill "@e<ref_textarea_self_comment>" "UJ-25-TRIP: Transport lokal melebihi plafon karena jadwal kunjungan bertambah ke dua kantor cabang mitra"
agent-browser --session $sessionKaryawan click "@e<ref_tombol_kirim_comment>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```

### 7.3 Langkah 3: Bendahara Memeriksa Bukti & Mengesahkan Settlement Biaya
```powershell
# 1. Buka halaman verifikasi settlement
agent-browser --session $sessionBendahara open "http://localhost/2024/panel.koperasi-ppt.com/HRD-BusinessTrip-Management-Settlement"
agent-browser --session $sessionBendahara wait --load networkidle
agent-browser --session $sessionBendahara snapshot -i
agent-browser --session $sessionBendahara screenshot development/tests/browser/artifacts/uj25-trip-11-bendahara-review-settlement.png

# 2. Tinjau kwitansi terlampir dan comment history
# 3. Jika disetujui, klik 'Sahkan Settlement & Klaim Biaya'
agent-browser --session $sessionBendahara click "@e<ref_tombol_sahkan_settlement>"
agent-browser --session $sessionBendahara wait --load networkidle

# 4. Verifikasi status final
agent-browser --session $sessionBendahara snapshot -i
agent-browser --session $sessionBendahara screenshot development/tests/browser/artifacts/uj25-trip-12-settlement-disahkan.png
```
- **Feedback**: Status settlement beralih menjadi **Terverifikasi (Verified / Posted)**. Nilai selisih payable Rp800.000 siap dicairkan atau diteruskan ke komponen penyesuaian payroll.

### 7.4 Langkah 4: Cetak Bukti Pertanggungjawaban Settlement
```powershell
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-BusinessTrip-PrintSettlement"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-trip-13-print-settlement.png
```
- **Hasil**: Lembar rekap settlement biaya perjalanan dinas termuat dengan perincian item, perbandingan uang muka vs realisasi, dan tanda tangan verifikator.

---

## 8. Jalur Negatif & Pengujian Keamanan Otorisasi (CLI)

### 8.1 Uji 1: Tanggal Itinerary di Luar Rentang Tanggal Dinas
```powershell
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-BusinessTrip"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan click "@e<ref_tombol_ajukan_dinas>"
agent-browser --session $sessionKaryawan fill "@e<ref_input_tgl_mulai_dinas>" "2026-10-05"
agent-browser --session $sessionKaryawan fill "@e<ref_input_tgl_selesai_dinas>" "2026-10-08"
agent-browser --session $sessionKaryawan fill "@e<ref_input_leg_tanggal>" "2026-10-15"
agent-browser --session $sessionKaryawan click "@e<ref_tombol_kirim_sppd>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Ekspektasi Validasi**:
  - Sistem menolak dengan pesan: *"Tanggal rute perjalanan (itinerary) harus berada dalam rentang tanggal dinas"*.

### 8.2 Uji 2: Input Nominal Pengeluaran Negatif pada Settlement
```powershell
agent-browser --session $sessionKaryawan fill "@e<ref_input_biaya_laundry>" "-50000"
agent-browser --session $sessionKaryawan click "@e<ref_tombol_kirim_settlement>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Ekspektasi Validasi**:
  - Sistem menolak input nominal negatif dengan validasi: *"Nilai pengeluaran tidak boleh kurang dari 0"*.

### 8.3 Uji 3: Verifikator Mengubah Angka Biaya Tanpa Alasan Wajib
```powershell
# Verifikator mengedit biaya tanpa mengisi kolom defense reason
agent-browser --session $sessionAdmin fill "@e<ref_input_koreksi_biaya>" "200000"
agent-browser --session $sessionAdmin fill "@e<ref_textarea_alasan_koreksi>" ""
agent-browser --session $sessionAdmin click "@e<ref_tombol_simpan_koreksi>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
```
- **Ekspektasi Validasi**:
  - Sistem menolak perubahan: *"Alasan koreksi biaya wajib dicatat untuk audit trail"*.

### 8.4 Uji 4: Karyawan Mengakses Route Manajemen Dinas
```powershell
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-BusinessTrip-Management"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Ekspektasi Keamanan**:
  - Akses ditolak dengan status HTTP **403 Forbidden**.

---

## 9. Checklist Bukti & Keberhasilan Uji CLI
- [ ] Pengajuan SPPD dengan multi-leg itinerary dan estimasi uang muka berhasil disimpan.
- [ ] Dokumen surat tugas berhasil diunggah.
- [ ] Pembatalan mandiri pengajuan dinas mencatat status pembatalan tanpa menghapus data.
- [ ] Seluruh data diinput dan dibiarkan tersimpan di database.
- [ ] Admin berhasil mengatur master tarif standar (*default expense rates*).
- [ ] Detail dinas ditampilkan pada halaman terpisah (bukan modal besar).
- [ ] Alur persetujuan bertingkat (Admin -> Bendahara -> Ketua) terekam lengkap di audit trail.
- [ ] Cetak SPPD resmi (`PrintSppd`) berhasil dimuat.
- [ ] Formulir settlement pasca-dinas menghitung otomatis selisih Payable/Refundable.
- [ ] Fitur komentar klarifikasi pemohon (*self comment*) tercatat di riwayat.
- [ ] Bendahara berhasil memvalidasi dan mengesahkan klaim settlement biaya.
- [ ] Cetak dokumen settlement (`PrintSettlement`) berhasil dimuat.
- [ ] Penolakan tanggal itinerary di luar rentang dinas dan nominal negatif terverifikasi.

