# 25E — User Journey: Payroll, Review, Komponen, & Slip Gaji (CLI agent-browser)

Status: **DOCUMENTED & READY FOR CLI TEST**  
Menu Terkait:
- `HRD-Payroll` (Pembuatan Periode & Kalkulasi Otomatis Admin Payroll)
- `HRD-Payroll-Calendar` (Pengelolaan Kalender Kerja & Hari Libur)
- `HRD-Karyawan-Komponen-Gaji` & `HRD-Payroll-Components` (Master Komponen & Penugasan Gaji)
- `HRD-Payroll-Review` (Halaman Review & Ledger Penyesuaian Bendahara / Pimpinan)
- `HRD-Payroll-Slip` (Halaman Slip Gaji Resmi Karyawan)

---

## 1. Kebijakan Retensi Data & Penandaan Uji
- **Data Diinput dan Dibiarkan**: Seluruh periode payroll yang dibuat, kalkulasi jam berbayar, ledger penyesuaian (*adjustment ledger*), log audit review, persetujuan berjenjang, dan snapshot slip gaji final **dibiarkan tersimpan secara permanen di database**.
- Sistem mengunci data secara absolut pasca-finalisasi (*immutable snapshot*). Tidak ada koreksi langsung terhadap data yang sudah berstatus final; setiap penyesuaian susulan harus dicatat pada periode penggajian berikutnya (N+1).
- Penanda data pengujian: `UJ-25-PAYROLL-<TIMESTAMP>` (contoh: `UJ-25-PAYROLL-2026091801`).

---

## 2. Persiapan Sesi CLI `agent-browser`

```powershell
# Sesi Admin Payroll / HRD Preparer
$sessionAdmin = "kjppt-uj25-pay-adm"
agent-browser --session $sessionAdmin state load development/tests/browser/.auth/admin.json

# Sesi Bendahara (Reviewer Tahap 1)
$sessionBendahara = "kjppt-uj25-pay-fin"
agent-browser --session $sessionBendahara state load development/tests/browser/.auth/admin.json

# Sesi Ketua (Approver Akhir Pimpinan)
$sessionKetua = "kjppt-uj25-pay-lead"
agent-browser --session $sessionKetua state load development/tests/browser/.auth/admin.json

# Sesi Karyawan (Penerima Slip Gaji)
$sessionKaryawan = "kjppt-uj25-pay-emp"
agent-browser --session $sessionKaryawan state load development/tests/browser/.auth/admin.json
```

---

## 3. User Journey 1: Administrator HRD / Payroll Preparer (`payroll_admin`, `super_admin`)

Siklus hidup alur penggajian terkontrol secara ketat:
```text
draft → review → approved → finalized
```

### 3.1 Langkah 1: Pengelolaan Kalender Kerja & Override Libur Operasional
```powershell
# 1. Buka halaman kalender kerja payroll
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Payroll-Calendar"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-pay-01-admin-kalender.png

# 2. Lakukan sinkronisasi hari libur nasional dari API
agent-browser --session $sessionAdmin click "@e<ref_tombol_sinkron_libur>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i

# 3. Lakukan override manual hari libur operasional berbayar
agent-browser --session $sessionAdmin fill "@e<ref_input_tgl_override>" "2026-09-28"
agent-browser --session $sessionAdmin select "@e<ref_select_status_libur>" "paid_holiday"
agent-browser --session $sessionAdmin fill "@e<ref_keterangan_override>" "UJ-25: Libur Bersama Operasional Koperasi Berbayar"
agent-browser --session $sessionAdmin click "@e<ref_simpan_override>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
```
- **Hasil**: Kalender libur nasional terisi dan override libur lokal tersimpan secara persisten sebagai acuan resolver hari berbayar.

### 3.2 Langkah 2: Pengaturan Komponen Gaji & Penugasan Karyawan
```powershell
# 1. Buka halaman Komponen Gaji Karyawan
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Karyawan-Komponen-Gaji"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-pay-02-admin-komponen-gaji.png

# 2. Atur penugasan gaji pokok dan tunjangan pada salah satu karyawan UAT
agent-browser --session $sessionAdmin click "@e<ref_baris_karyawan_gaji>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin fill "@e<ref_input_gaji_pokok>" "5500000"
agent-browser --session $sessionAdmin fill "@e<ref_input_tunjangan_tetap>" "1200000"
agent-browser --session $sessionAdmin fill "@e<ref_input_tunjangan_kehadiran>" "500000"
agent-browser --session $sessionAdmin select "@e<ref_select_ptkp>" "TK/0"
agent-browser --session $sessionAdmin click "@e<ref_simpan_penugasan_gaji>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Verifikasi persistensi
agent-browser --session $sessionAdmin snapshot -i
```

### 3.3 Langkah 3: Pembuatan Periode Penggajian Baru (Cut-Off Tanggal 25)
```powershell
# 1. Buka halaman utama modul Payroll
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Payroll"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-pay-03-admin-beranda-payroll.png

# 2. Klik tombol 'Buat Periode Baru'
agent-browser --session $sessionAdmin click "@e<ref_tombol_buat_periode>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin fill "@e<ref_input_nama_periode>" "Gaji Periode September 2026 (UJ-25)"
agent-browser --session $sessionAdmin fill "@e<ref_input_tgl_awal_cutoff>" "2026-08-26"
agent-browser --session $sessionAdmin fill "@e<ref_input_tgl_akhir_cutoff>" "2026-09-25"
agent-browser --session $sessionAdmin fill "@e<ref_input_tgl_pembayaran>" "2026-09-28"
agent-browser --session $sessionAdmin click "@e<ref_simpan_periode_baru>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Verifikasi status periode
agent-browser --session $sessionAdmin snapshot -i
```
- **Hasil**: Periode baru terbentuk dengan status awal: **DRAFT**.

### 3.4 Langkah 4: Eksekusi Kalkulasi Otomatis (*Automated Calculation*)
```powershell
# 1. Klik tombol 'Jalankan Kalkulasi Otomatis'
agent-browser --session $sessionAdmin click "@e<ref_tombol_kalkulasi>"
agent-browser --session $sessionAdmin wait --load networkidle

# 2. Snapshot hasil kalkulasi
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-pay-04-admin-hasil-kalkulasi.png
```
- **Rincian yang Terhitung Otomatis**:
  - Upah pokok berdasarkan jam kerja & menit berbayar (*Paid Minutes Resolver*).
  - Pemotongan keterlambatan / pulang cepat / alpa (non-hadir).
  - Akumulasi lembur *approved* periode cut-off sebelumnya (N+1).
  - Selisih klaim settlement dinas *verified*.
  - Perhitungan otomatis PPh 21 TER sesuai golongan PTKP.
  - Perhitungan iuran BPJS Ketenagakerjaan (JKK, JKM, JHT, JP) & BPJS Kesehatan.

### 3.5 Langkah 5: Penambahan Usulan Penyesuaian pada Ledger Terpisah (*Create Adjustment*)
> *Prinsip Integritas*: Koreksi gaji tidak boleh mengedit transaksi sumber, melainkan dicatat melalui ledger penyesuaian terpisah.

```powershell
# 1. Buka halaman Review Payroll
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Payroll-Review"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i

# 2. Klik tombol 'Tambah Penyesuaian' (Create Adjustment)
agent-browser --session $sessionAdmin click "@e<ref_tombol_tambah_adj>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Masukkan data penyesuaian:
agent-browser --session $sessionAdmin select "@e<ref_select_karyawan_adj>" "karyawan_demo_1"
agent-browser --session $sessionAdmin select "@e<ref_select_tipe_adj>" "allowance"
agent-browser --session $sessionAdmin fill "@e<ref_input_nama_komponen_adj>" "Bonus Kinerja Khusus Proyek"
agent-browser --session $sessionAdmin fill "@e<ref_input_nominal_adj>" "750000"
agent-browser --session $sessionAdmin fill "@e<ref_input_alasan_adj>" "UJ-25-PAYROLL: Penghargaan atas penyelesaian implementasi tepat waktu"
agent-browser --session $sessionAdmin fill "@e<ref_input_dokumen_adj>" "d:\Laragon\www\2024\panel.koperasi-ppt.com\development\tests\fixtures\sk_bonus_demo.pdf"
agent-browser --session $sessionAdmin click "@e<ref_simpan_adjustment>"
agent-browser --session $sessionAdmin wait --load networkidle

# 4. Verifikasi baris ledger penyesuaian baru berstatus 'Pending Review'
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-pay-05-admin-adjustment-ledger.png
```

### 3.6 Langkah 6: Mengirimkan Draf Payroll ke Tahap Review
```powershell
# Klik tombol 'Kirim ke Review Bendahara'
agent-browser --session $sessionAdmin click "@e<ref_tombol_submit_review>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-pay-06-admin-submitted-review.png
```
- **Feedback**: Status periode berubah dari **DRAFT** menjadi **REVIEW**. Notifikasi terkirim ke peran Bendahara.

---

## 4. User Journey 2: Bendahara / Reviewer (`bendahara`) — Pemeriksaan & Persetujuan Tahap 1

### 4.1 Langkah 1: Membuka Halaman Review Payroll
```powershell
# 1. Impersonasi sebagai Bendahara
# 2. Buka menu Review Payroll
agent-browser --session $sessionBendahara open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Payroll-Review"
agent-browser --session $sessionBendahara wait --load networkidle
agent-browser --session $sessionBendahara snapshot -i
agent-browser --session $sessionBendahara screenshot development/tests/browser/artifacts/uj25-pay-07-bendahara-review.png
```

### 4.2 Langkah 2: Simulasi Preview Rekalkulasi (*Preview Recalculation*)
```powershell
# Klik tombol 'Simulasi Preview Rekalkulasi' untuk memastikan dampak adjustment terhadap pajak dan take-home pay
agent-browser --session $sessionBendahara click "@e<ref_tombol_preview_recalc>"
agent-browser --session $sessionBendahara wait --load networkidle
agent-browser --session $sessionBendahara snapshot -i
```

### 4.3 Langkah 3: Menilai Ledger Penyesuaian (Menerima / Menolak Item Adjustment)
```powershell
# 1. Tinjau dokumen SK bonus yang diunggah Admin
# 2. Klik tombol 'Terima Penyesuaian' (Accept Adjustment)
agent-browser --session $sessionBendahara click "@e<ref_tombol_terima_adj>"
agent-browser --session $sessionBendahara wait --load networkidle
agent-browser --session $sessionBendahara snapshot -i
```
- **Pemeriksaan Batas Kritis (Guard)**:
  - Sistem memeriksa take-home pay setiap karyawan: Jika terdapat nilai **net negatif (< 0)**, sistem otomatis memblokir langkah persetujuan selanjutnya.

### 4.4 Langkah 4: Keputusan Persetujuan Review Tahap 1 (*Approval Decision - Pass*)
```powershell
# 1. Klik tombol 'Setujui Tahap Review & Teruskan ke Pimpinan'
agent-browser --session $sessionBendahara click "@e<ref_tombol_approve_bendahara>"
agent-browser --session $sessionBendahara wait --load networkidle
agent-browser --session $sessionBendahara snapshot -i
agent-browser --session $sessionBendahara screenshot development/tests/browser/artifacts/uj25-pay-08-bendahara-pass.png
```
- **Feedback**: Status periode payroll beralih menjadi **APPROVED_REVIEW** (Menunggu Persetujuan Pimpinan).

---

## 5. User Journey 3: Ketua / Pimpinan KJPPT (`ketua`) — Final Approval Eksekutif

### 5.1 Langkah 1: Memeriksa Ringkasan Eksekutif Beban Payroll
```powershell
# 1. Impersonasi sebagai Ketua
# 2. Buka halaman Review Payroll
agent-browser --session $sessionKetua open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Payroll-Review"
agent-browser --session $sessionKetua wait --load networkidle
agent-browser --session $sessionKetua snapshot -i
agent-browser --session $sessionKetua screenshot development/tests/browser/artifacts/uj25-pay-09-ketua-eksekutif-summary.png
```
- **Informasi Eksekutif yang Ditinjau**:
  - Total Beban Gaji Bruto Organisasi.
  - Total Tunjangan, Total Lembur, dan Klaim Perjalanan Dinas.
  - Total Potongan Karyawan (PPh 21, Iuran BPJS Ketenagakerjaan & Kesehatan).
  - Total Net Take-Home Pay yang Harus Ditransfer.
  - Catatan rekomendasi dan stempel audit Bendahara.

### 5.2 Langkah 2: Eksekusi Persetujuan Akhir (*Final Approval Decision*)
> *Aturan Tata Kelola*: Pimpinan tidak dapat mengedit nominal secara langsung; hanya berhak menyetujui (*Approve*), mengembalikan (*Return*), atau menolak (*Reject*). Berlaku aturan *No Self-Approval*.

```powershell
# Klik tombol 'Setujui Payroll Final'
agent-browser --session $sessionKetua click "@e<ref_tombol_final_approve_ketua>"
agent-browser --session $sessionKetua wait --load networkidle
agent-browser --session $sessionKetua snapshot -i
agent-browser --session $sessionKetua screenshot development/tests/browser/artifacts/uj25-pay-10-ketua-approved.png
```
- **Feedback**: Status periode beralih menjadi **APPROVED**. Kunci persetujuan pimpinan tersimpan utuh di tabel riwayat keputusan workflow.

---

## 6. User Journey 4: Finalisasi Snapshot & Penerbitan Slip Gaji

### 6.1 Langkah 1: Admin Mengeksekusi Finalisasi Periode Penggajian
```powershell
# 1. Masuk kembali dengan sesi Admin
# 2. Buka halaman Payroll
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Payroll"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Klik tombol 'Finalisasi Periode' (Finalize)
agent-browser --session $sessionAdmin click "@e<ref_tombol_finalize>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i

# 4. Konfirmasi dialog penguncian permanen
agent-browser --session $sessionAdmin click "@e<ref_konfirmasi_finalize>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-pay-11-admin-finalized.png
```
- **Hasil Operasional**:
  - Status periode berubah permanen menjadi **FINALIZED** (*locked*).
  - Sistem membuat **snapshot data gaji yang tidak dapat diubah** (*immutable snapshot*).
  - Slip gaji resmi diterbitkan secara otomatis untuk seluruh karyawan aktif.

### 6.2 Langkah 2: Karyawan Mengakses & Mengunduh Slip Gaji Mandiri
```powershell
# 1. Impersonasi sebagai Karyawan
# 2. Buka menu Slip Gaji
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Payroll-Slip"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-pay-12-karyawan-slip-view.png
```
- **Verifikasi Rincian Slip Gaji Karyawan**:
  - Pendapatan: Upah Pokok Jam Kerja, Tunjangan Tetap, Tunjangan Kehadiran, Upah Lembur, Penggantian Dinas, Bonus Penyesuaian.
  - Potongan: Potongan Non-Hadir/Alpa, PPh 21 TER, Iuran BPJS Ketenagakerjaan (JHT, JP), Iuran BPJS Kesehatan.
  - Gaji Bersih Diterima (*Take-Home Pay*).
  - QR Code keabsahan dokumen dan tombol *"Cetak Slip Gaji (PDF)"*.

---

## 7. Jalur Negatif & Pengujian Keamanan Otorisasi (CLI)

### 7.1 Uji 1: Mencoba Finalisasi Sebelum Persetujuan Pimpinan Selesai
```powershell
# Menggunakan sesi Admin, coba panggil aksi finalize pada periode yang masih berstatus DRAFT atau REVIEW
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Payroll"
agent-browser --session $sessionAdmin wait --load networkidle
# Tombol finalize dinonaktifkan (disabled) secara visual
agent-browser --session $sessionAdmin snapshot -i
```
- **Ekspektasi Keamanan**:
  - Tombol disabled; jika dipaksa via endpoint CLI, sistem merespons fail-closed: *"Periode penggajian tidak dapat difinalisasi sebelum memperoleh persetujuan penuh dari Bendahara dan Ketua"*.

### 7.2 Uji 2: Penambahan Penyesuaian Baru Saat Approval Berjalan (Invalidasi Otomatis)
```powershell
# Saat periode berada pada tahap approval pimpinan, buat penyesuaian baru
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Payroll-Review"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin click "@e<ref_tombol_tambah_adj>"
agent-browser --session $sessionAdmin fill "@e<ref_input_nominal_adj>" "100000"
agent-browser --session $sessionAdmin fill "@e<ref_input_alasan_adj>" "UJ-25: Koreksi tambahan berjalan"
agent-browser --session $sessionAdmin click "@e<ref_simpan_adjustment>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
```
- **Ekspektasi Keamanan & Integritas**:
  - Penambahan penyesuaian baru secara otomatis **membatalkan approval berjalan**, mengembalikan status approval ke *returned*, dan membuka kembali periode ke status **REVIEW** agar Bendahara memeriksa ulang dampak fiskalnya.

### 7.3 Uji 3: Karyawan Biasa Mengakses Menu Review atau Konfigurasi Payroll
```powershell
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Payroll-Review"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Ekspektasi Keamanan**:
  - Akses ditolak dengan kode status HTTP **403 Forbidden**.

---

## 8. Checklist Bukti & Keberhasilan Uji CLI
- [ ] Kalender kerja berhasil disinkronkan dan override hari libur tersimpan.
- [ ] Penugasan komponen gaji karyawan dan status PTKP berhasil diperbarui.
- [ ] Pembuatan periode baru (cut-off tanggal 25) berhasil dibuat.
- [ ] Kalkulasi otomatis menit kerja berbayar, potongan absensi, lembur N+1, settlement dinas, TER PPh 21, dan BPJS berhasil dijalankan.
- [ ] Ledger penyesuaian (*adjustment ledger*) tersimpan pada tabel terpisah tanpa merusak data sumber asli.
- [ ] Seluruh data diinput dan dibiarkan tersimpan permanen di database.
- [ ] Bendahara berhasil mereview preview rekalkulasi dan menerima item penyesuaian.
- [ ] Guard net negatif berfungsi mencegah take-home pay minus.
- [ ] Pimpinan menyetujui payroll final tanpa hak ubah angka langsung (*No Self-Approval*).
- [ ] Finalisasi berhasil mengunci periode dan menerbitkan slip gaji karyawan yang persisten.
- [ ] Karyawan berhasil membuka rincian slip gaji resmi.
- [ ] Mekanisme pembatalan approval saat penyesuaian baru ditambahkan terbukti bekerja secara fail-closed.

