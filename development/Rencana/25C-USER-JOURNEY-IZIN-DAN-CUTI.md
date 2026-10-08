# 25C — User Journey: Cuti & Izin serta Manajemen Cuti (CLI agent-browser)

Status: **DOCUMENTED & READY FOR CLI TEST**  
Menu Terkait:
- `HRD-Leave` (Karyawan Mandiri)
- `HRD-Leave-Management` (Manajemen Cuti & Izin Admin & Atasan)
- `HRD-Approval` (Inbox Persetujuan Ketua / Pimpinan)

---

## 1. Kebijakan Retensi Data & Penandaan Uji
- **Data Diinput dan Dibiarkan**: Seluruh transaksi permohonan cuti tahunan, izin sakit, izin tanpa upah, berkas lampiran surat dokter, serta histori persetujuan **dibiarkan tersimpan permanen di database**.
- Status keputusan (*Approved*, *Returned*, *Rejected*, *Canceled*) menjadi rekaman audit yang mendasari perhitungan hari kerja dan upah berbayar (*paid minutes*) pada Payroll.
- Penanda data pengujian: `UJ-25-CUTI-<TIMESTAMP>` (contoh: `UJ-25-CUTI-2026091801`).

---

## 2. Persiapan Sesi CLI `agent-browser`

```powershell
# Sesi Karyawan untuk permohonan cuti & izin
$sessionKaryawan = "kjppt-uj25-leave-emp"
agent-browser --session $sessionKaryawan state load development/tests/browser/.auth/admin.json

# Sesi Admin & Atasan untuk manajemen kebijakan dan persetujuan
$sessionAdmin = "kjppt-uj25-leave-adm"
agent-browser --session $sessionAdmin state load development/tests/browser/.auth/admin.json
```

---

## 3. User Journey 1: Karyawan (`employee`) — Pengajuan Cuti & Izin Mandiri

### 3.1 Langkah 1: Masuk Sebagai Karyawan via `Login as`
```powershell
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Karyawan"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan click "@e<ref_login_as_karyawan>"
agent-browser --session $sessionKaryawan wait --load networkidle
```

### 3.2 Langkah 2: Membuka Menu Cuti & Izin serta Memeriksa Saldo
```powershell
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Leave"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-leave-01-beranda-saldo.png
```
- **Elemen yang Diverifikasi**:
  - Kartu Saldo Cuti Tahunan: Hak Cuti Tahunan (12 hari), Cuti Terpakai, Sisa Saldo Cuti Tersedia.
  - Kartu Rekap Izin: Jumlah Hari Sakit, Jumlah Izin Khusus, Jumlah Izin Tanpa Upah (*Unpaid*).
  - Tombol *"Ajukan Cuti"* dan *"Ajukan Izin"*.

### 3.3 Langkah 3: Pengajuan Cuti Tahunan (*Annual Leave*)
```powershell
# 1. Klik tombol 'Ajukan Cuti'
agent-browser --session $sessionKaryawan click "@e<ref_tombol_ajukan_cuti>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i

# 2. Pilih tanggal mulai dan tanggal selesai
agent-browser --session $sessionKaryawan fill "@e<ref_input_tgl_mulai_cuti>" "2026-09-21"
agent-browser --session $sessionKaryawan fill "@e<ref_input_tgl_selesai_cuti>" "2026-09-23"

# 3. Masukkan alasan keperluan cuti
agent-browser --session $sessionKaryawan fill "@e<ref_textarea_alasan_cuti>" "UJ-25-CUTI: Cuti tahunan keluarga dan keperluan pribadi"

# 4. Kirim pengajuan cuti
agent-browser --session $sessionKaryawan click "@e<ref_tombol_kirim_cuti>"
agent-browser --session $sessionKaryawan wait --load networkidle

# 5. Verifikasi respon sukses & baris tabel baru
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-leave-02-cuti-berhasil.png
```
- **Feedback yang Diharapkan**:
  - Durasi hari kerja aktif terhitung otomatis: **3 hari kerja** (mengabaikan akhir pekan dan hari libur nasional).
  - Baris pengajuan tercatat dengan status: **Menunggu Persetujuan**.

### 3.4 Langkah 4: Pengajuan Izin Sakit dengan Lampiran Surat Dokter
```powershell
# 1. Klik tombol 'Ajukan Izin'
agent-browser --session $sessionKaryawan click "@e<ref_tombol_ajukan_izin>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i

# 2. Pilih jenis izin: 'Izin Sakit'
agent-browser --session $sessionKaryawan select "@e<ref_select_jenis_izin>" "sakit"

# 3. Masukkan rentang tanggal sakit
agent-browser --session $sessionKaryawan fill "@e<ref_input_tgl_mulai_izin>" "2026-09-24"
agent-browser --session $sessionKaryawan fill "@e<ref_input_tgl_selesai_izin>" "2026-09-25"

# 4. Unggah file surat keterangan dokter
agent-browser --session $sessionKaryawan fill "@e<ref_input_file_lampiran>" "d:\Laragon\www\2024\panel.koperasi-ppt.com\development\tests\fixtures\surat_dokter_demo.pdf"

# 5. Isi keterangan medis singkat
agent-browser --session $sessionKaryawan fill "@e<ref_textarea_alasan_izin>" "UJ-25-CUTI: Rawat jalan demam, terlampir surat dokter resmi"

# 6. Kirim pengajuan izin sakit
agent-browser --session $sessionKaryawan click "@e<ref_tombol_kirim_izin>"
agent-browser --session $sessionKaryawan wait --load networkidle

# 7. Verifikasi feedback & bukti lampiran
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-leave-03-izin-sakit-berhasil.png
```
- **Hasil**: Pengajuan izin sakit terkirim lengkap dengan tautan berkas lampiran surat dokter.

### 3.5 Langkah 5: Pengajuan Izin Tanpa Upah (*Unpaid Leave*)
```powershell
agent-browser --session $sessionKaryawan click "@e<ref_tombol_ajukan_izin>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan select "@e<ref_select_jenis_izin>" "tanpa_upah"
agent-browser --session $sessionKaryawan fill "@e<ref_input_tgl_mulai_izin>" "2026-09-28"
agent-browser --session $sessionKaryawan fill "@e<ref_input_tgl_selesai_izin>" "2026-09-28"
agent-browser --session $sessionKaryawan fill "@e<ref_textarea_alasan_izin>" "UJ-25-CUTI: Keperluan mendesak di luar kuota cuti tahunan"
agent-browser --session $sessionKaryawan click "@e<ref_tombol_kirim_izin>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Hasil**: Tercatat sebagai pengajuan izin tanpa upah yang nantinya akan memotong menit kerja berbayar (*paid minutes*) pada draf payroll.

### 3.6 Langkah 6: Pembatalan Pengajuan Cuti Mandiri (*Cancel Action*)
```powershell
# Karyawan membatalkan salah satu pengajuan cuti yang masih pending
agent-browser --session $sessionKaryawan click "@e<ref_tombol_batalkan_cuti>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan click "@e<ref_konfirmasi_batal_cuti>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Hasil**: Status pengajuan berubah menjadi **Dibatalkan (Canceled)**, saldo cuti tidak terpotong.

### 3.7 Langkah 7: Verifikasi Persistensi Pasca-Reload
```powershell
agent-browser --session $sessionKaryawan reload
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Hasil**: Saldo cuti terbarukan dan riwayat pengajuan tetap tersimpan secara permanen.

---

## 4. User Journey 2: Administrator HRD (`super_admin`) — Manajemen & Kebijakan Cuti

### 4.1 Langkah 1: Membuka Halaman Manajemen Cuti & Izin
```powershell
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Leave-Management"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-leave-04-admin-manajemen.png
```

### 4.2 Langkah 2: Memeriksa Bukti Surat Dokter & Detail Pengajuan
```powershell
# 1. Klik ikon detail pada baris pengajuan izin sakit
agent-browser --session $sessionAdmin click "@e<ref_baris_izin_sakit>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i

# 2. Periksa berkas lampiran yang diunggah karyawan
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-leave-05-admin-tinjau-bukti.png
```

### 4.3 Langkah 3: Aksi Keputusan Validasi & Persetujuan (*Approve*)
```powershell
# 1. Klik tombol 'Validasi & Setujui'
agent-browser --session $sessionAdmin click "@e<ref_tombol_approve_cuti>"
agent-browser --session $sessionAdmin wait --load networkidle

# 2. Snapshot untuk verifikasi status
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-leave-06-admin-approved.png
```
- **Feedback**: Status permohonan berubah menjadi **Disetujui (Approved)** dan status justifikasi payroll tercatat sebagai **Valid**.

### 4.4 Langkah 4: Aksi Pengembalian dengan Catatan Revisi (*Return Action*)
```powershell
# 1. Klik tombol 'Kembalikan' (Return)
agent-browser --session $sessionAdmin click "@e<ref_tombol_return_cuti>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i

# 2. Masukkan alasan pengembalian
agent-browser --session $sessionAdmin fill "@e<ref_textarea_alasan_return_cuti>" "UJ-25-CUTI: Surat dokter buram, mohon unggah ulang dokumen yang terbaca jelas"
agent-browser --session $sessionAdmin click "@e<ref_konfirmasi_return_cuti>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Verifikasi perubahan status
agent-browser --session $sessionAdmin snapshot -i
```

### 4.5 Langkah 5: Konfigurasi Kebijakan Kuota Cuti Tahunan (*Policy Management*)
```powershell
# 1. Klik tombol 'Atur Kebijakan Cuti'
agent-browser --session $sessionAdmin click "@e<ref_tombol_kebijakan_cuti>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i

# 2. Perbarui kuota tahunan (misal: 12 hari per tahun)
agent-browser --session $sessionAdmin fill "@e<ref_input_kuota_tahunan>" "12"
agent-browser --session $sessionAdmin fill "@e<ref_input_maks_carry_forward>" "6"
agent-browser --session $sessionAdmin click "@e<ref_tombol_simpan_kebijakan_cuti>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Verifikasi persistensi kebijakan
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-leave-07-admin-kebijakan-cuti.png
```

### 4.6 Langkah 6: Aksi Persetujuan Massal (*Bulk Decide Action*)
```powershell
# 1. Centang beberapa baris pengajuan cuti berstatus pending
agent-browser --session $sessionAdmin click "@e<ref_check_cuti_1>"
agent-browser --session $sessionAdmin click "@e<ref_check_cuti_2>"

# 2. Pilih opsi 'Setujui Semua' pada dropdown bulk action
agent-browser --session $sessionAdmin click "@e<ref_dropdown_bulk_cuti>"
agent-browser --session $sessionAdmin click "@e<ref_opsi_bulk_approve_cuti>"
agent-browser --session $sessionAdmin click "@e<ref_tombol_eksekusi_bulk_cuti>"
agent-browser --session $sessionAdmin wait --load networkidle

# 3. Verifikasi pembaruan massal
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-leave-08-admin-bulk-cuti.png
```

---

## 5. User Journey 3: Ketua / Pimpinan KJPPT (`ketua`) — Persetujuan Eskalasi di Inbox
```powershell
# 1. Impersonasi sebagai Ketua
# 2. Buka menu Approval
agent-browser --session $sessionAdmin open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Approval"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
agent-browser --session $sessionAdmin screenshot development/tests/browser/artifacts/uj25-leave-09-ketua-inbox.png

# 3. Tinjau permohonan cuti strategis/panjang, klik tombol 'Setujui'
agent-browser --session $sessionAdmin click "@e<ref_tombol_setujui_ketua>"
agent-browser --session $sessionAdmin wait --load networkidle
agent-browser --session $sessionAdmin snapshot -i
```
- **Aturan Tata Kelola**:
  - *No Self-Approval*: Ketua tidak dapat menyetujui permohonan cuti miliknya sendiri.

---

## 6. Jalur Negatif & Pengujian Keamanan Otorisasi (CLI)

### 6.1 Uji 1: Pengajuan Cuti Melebihi Sisa Saldo Tersedia
```powershell
# Karyawan mencoba mengajukan cuti 15 hari padahal sisa saldo hanya 9 hari
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Leave"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan click "@e<ref_tombol_ajukan_cuti>"
agent-browser --session $sessionKaryawan fill "@e<ref_input_tgl_mulai_cuti>" "2026-10-01"
agent-browser --session $sessionKaryawan fill "@e<ref_input_tgl_selesai_cuti>" "2026-10-22"
agent-browser --session $sessionKaryawan fill "@e<ref_textarea_alasan_cuti>" "UJ-25-CUTI: Cuti melebihi kuota"
agent-browser --session $sessionKaryawan click "@e<ref_tombol_kirim_cuti>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
agent-browser --session $sessionKaryawan screenshot development/tests/browser/artifacts/uj25-leave-10-error-kuota-kurang.png
```
- **Ekspektasi Validasi**:
  - Sistem menolak pengajuan dengan pesan: *"Sisa saldo cuti Anda tidak mencukupi untuk durasi yang diajukan (dibutuhkan 16 hari kerja, sisa 9 hari)"*.

### 6.2 Uji 2: Pengajuan Tanggal Bertabrakan (*Overlapping Date*)
```powershell
# Mengajukan izin pada rentang tanggal yang sudah memiliki permohonan cuti approved
agent-browser --session $sessionKaryawan click "@e<ref_tombol_ajukan_izin>"
agent-browser --session $sessionKaryawan fill "@e<ref_input_tgl_mulai_izin>" "2026-09-22"
agent-browser --session $sessionKaryawan fill "@e<ref_input_tgl_selesai_izin>" "2026-09-22"
agent-browser --session $sessionKaryawan click "@e<ref_tombol_kirim_izin>"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Ekspektasi Validasi**:
  - Sistem menolak dengan pesan: *"Anda sudah memiliki pengajuan cuti/izin aktif pada rentang tanggal tersebut"*.

### 6.3 Uji 3: Karyawan Mengakses Route Manajemen Cuti
```powershell
agent-browser --session $sessionKaryawan open "http://localhost/2024/panel.koperasi-ppt.com/HRD-Leave-Management"
agent-browser --session $sessionKaryawan wait --load networkidle
agent-browser --session $sessionKaryawan snapshot -i
```
- **Ekspektasi Keamanan**:
  - Sistem merespons **403 Forbidden** atau mengarahkan ke dashboard karyawan mandiri.

---

## 7. Checklist Bukti & Keberhasilan Uji CLI
- [ ] Kartu saldo cuti dan rekap hari izin termuat akurat.
- [ ] Pengajuan cuti tahunan dengan kalkulasi hari kerja non-libur berhasil disimpan.
- [ ] Pengajuan izin sakit dengan unggah berkas surat dokter berhasil.
- [ ] Pengajuan izin tanpa upah (*unpaid leave*) tersimpan sebagai pengurang jam payroll.
- [ ] Pembatalan mandiri pengajuan pending berhasil dan saldo dikembalikan.
- [ ] Seluruh data pengujian tetap ada di database (data diinput dan dibiarkan).
- [ ] Admin berhasil memvalidasi bukti surat dokter dan menyetujui pengajuan.
- [ ] Pengembalian pengajuan (*return*) dengan catatan alasan wajib berhasil dicatat.
- [ ] Konfigurasi kuota kebijakan cuti tahunan persisten setelah disimpan.
- [ ] Aksi massal (*bulk decide*) berhasil mengeksekusi multiple records.
- [ ] Penolakan validasi saldo tidak cukup dan tanggal bertabrakan terverifikasi secara CLI.

