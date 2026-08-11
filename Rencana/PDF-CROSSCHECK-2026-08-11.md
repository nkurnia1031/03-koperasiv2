# Crosscheck Super App Karyawan KJPPT

Tanggal audit: 11 Agustus 2026  
Sumber: `Super App Karywan KJPPT.pdf` pada root project.  
Metode: ekstraksi teks PDF, Graphify, pencocokan dokumen Rencana, dan inspeksi struktur modul.

## Kesimpulan

Tidak ada modul utama dari brief PDF yang hilang dari roadmap. Sebagian sudah berupa vertical
slice, sebagian masih fondasi atau sengaja feature-flag off sampai kebijakan client dikonfirmasi.
Status “tersedia” pada dokumen tidak boleh dibaca sebagai “siap produksi”.

## Matriks kebutuhan

| Kebutuhan PDF | Status saat ini | Tindakan berikutnya |
|---|---|---|
| Master karyawan: NIK, kontak, status kerja, organisasi, grade, BPJS, NPWP, rekening, gaji, foto | Tersedia pada Identity/MasterData | Lengkapi data UAT dan validasi kebijakan field sensitif |
| ID Card otomatis | Tersedia sebagai halaman cetak | UAT hasil cetak dan QR identitas |
| Check-in/out QR, selfie webcam, GPS, device metadata | Vertical slice tersedia | QR signed/expiry, admin monitor, retention, endpoint foto berizin |
| Jam kerja, istirahat, terlambat, pulang cepat, shift lintas hari | Calculator dan service tersedia | Sinkronisasi kalender, koreksi, dan approval |
| Status hadir/izin/sakit/cuti/alfa/dinas/WFH/libur | Contract status tersedia | Hubungkan sumber status Cuti/Izin/Dinas dan kalender kerja |
| Dasar lembur 1/173 dan bukti lembur | Evidence dan rule tersedia | Jangan auto-payroll; final amount hanya setelah approval dan policy UAT |
| Lembur: Manager → Bendahara → Admin Payroll | Workflow/config tersedia | Kunci payroll eligibility dan DTO payroll secara end-to-end |
| Dinas, SPPD, biaya, settlement, klaim | Aggregate, UI, settlement tersedia | Finalisasi verifikasi finance, receipt, PDF, dan payroll claim pada UAT |
| Cuti dan saldo 12 hari kerja | Vertical slice tersedia | Konfirmasi jenis cuti client, izin khusus, lampiran, dan admin scope |
| Slip gaji dan komponen pendapatan/potongan | Payroll draft tersedia | Policy BPJS/PPh21, finalisasi, slip PDF, riwayat, dan masking |
| Dashboard Ketua/Manager/Bendahara/HR | Dashboard vertical slice tersedia | Lengkapi widget per role, scope organisasi, dan laporan domain |
| Approval, notifikasi, audit | Fondasi dan sinkronisasi tersedia | Lengkapi UI/scope approver dan channel eksternal sebagai extension point |
| Role Super Admin, Ketua, Bendahara, Manager, Karyawan, Auditor | RBAC terpisah tersedia | Jalankan matriks UAT dan dual-role anggota/karyawan |
| Transfer bank, fingerprint, face recognition, WhatsApp, mobile native | Extension point saja | Jangan aktifkan tanpa keputusan client dan kontrak vendor |

## Keputusan arsitektur yang berbeda dari PDF

- Waktu server Asia/Jakarta menjadi waktu resmi absensi. Waktu perangkat tetap disimpan sebagai
  metadata. Ini mencegah manipulasi jam perangkat.
- Foto digunakan sebagai bukti absensi; sistem tidak mengklaim face recognition.
- Lembur dari absensi hanya kandidat/bukti. Lembur belum approved tidak boleh masuk payroll.
- Payroll final, transfer bank, angka BPJS/PPh21, dan potongan kekurangan jam belum diaktifkan
  sebelum policy tertulis disetujui client.
- Stack tetap PHP MVC kustom + BladeOne + MySQL/Phinx; rekomendasi Laravel/Vue pada PDF tidak
  diterapkan karena bertentangan dengan aplikasi koperasi yang sudah berjalan.

## Urutan pekerjaan yang dipertahankan

1. Selesaikan rangkaian redesign shell HRIS `14C` → `14D` → `14E`.
2. Setelah shell stabil, hardening gap operasional Absensi, Cuti/Izin, Lembur, dan Dinas.
3. Aktifkan Payroll final hanya setelah policy dan sumber approved tersedia.
4. Tutup dengan `14H`, lalu `99` untuk UAT/rollout.

Browser test ditunda sementara sesuai instruksi pengguna. Gap di atas tetap menjadi acceptance
criteria dan tidak dianggap selesai hanya karena halaman dapat dibuka.
