# Crosscheck Super App Karyawan KJPPT

Tanggal audit awal: 11 Agustus 2026

Sinkronisasi terakhir: 12 Agustus 2026

Sumber: `Super App Karywan KJPPT.pdf` pada root project.
Metode: ekstraksi teks PDF, Graphify, pencocokan dokumen Rencana, dan inspeksi struktur modul.

## Kesimpulan

Tidak ada modul utama dari brief PDF yang hilang dari roadmap. Sebagian sudah berupa vertical
slice, sebagian masih fondasi atau sengaja feature-flag off sampai kebijakan client dikonfirmasi.
Status “tersedia” pada dokumen tidak boleh dibaca sebagai “siap produksi”. Dokumen ini adalah
sumber status kanonis bila status pada dokumen modul lama berbeda.

## Ringkasan status kanonis 12 Agustus 2026

| Kelompok | Status | Batas yang masih berlaku |
|---|---|---|
| Fondasi, identitas, workspace, master organisasi | Selesai pada scope tahap | Tetap perlu UAT role, dual-access, dan data sensitif |
| Workflow, audit, notifikasi internal | Fungsional, konfigurasi parsial | UI workflow dan scope organisasi approver belum lengkap |
| Absensi | Vertical slice | QR signed, koreksi+approval, monitor admin, retention foto, status non-hadir lintas modul |
| Cuti dan izin | Vertical slice | Izin khusus, lampiran, admin scope, dan browser test penuh |
| Lembur | Vertical slice revisi client | Payroll lock/final eligibility dan UAT approval lengkap |
| Dinas dan settlement | Vertical slice fungsional | UAT upload receipt, approval, posting, dan keluaran cetak |
| Payroll | Draft terhitung | Desember tahunan, finalisasi, slip PDF, pinjaman/kasbon, transfer bank |
| Dashboard, laporan, ESS | Vertical slice | Scope organisasi, laporan domain lengkap, slip/attachment berizin |
| Redesign | 14A-14D tersedia; 14E/14F parsial | 14G dan 14H belum dijalankan |
| UAT/Rollout | Belum dimulai | Menunggu 14H dan blocker fungsional diputuskan |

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
| Slip gaji dan komponen pendapatan/potongan | Payroll draft; BPJS, TER Januari-November, dan potongan kurang jam configurable | Rekonsiliasi Desember, finalisasi, slip PDF, riwayat, pinjaman/kasbon, dan masking |
| Dashboard Ketua/Manager/Bendahara/HR | Dashboard vertical slice tersedia | Lengkapi widget per role, scope organisasi, dan laporan domain |
| Approval, notifikasi, audit | Fondasi dan sinkronisasi tersedia | Lengkapi UI/scope approver dan channel eksternal sebagai extension point |
| Role Super Admin, Ketua, Bendahara, Manager, Karyawan, Auditor | RBAC terpisah tersedia | Jalankan matriks UAT dan penolakan akun anggota sebagai karyawan |
| Transfer bank, fingerprint, face recognition, WhatsApp, mobile native | Extension point saja | Jangan aktifkan tanpa keputusan client dan kontrak vendor |

## Keputusan bisnis yang belum boleh diasumsikan agent

- PDF memuat dua variasi approval. Lembur menyebut Manager → Bendahara → Admin Payroll,
  sedangkan bagian approval umum juga menyebut Ketua KJPPT. Workflow produksi harus dipilih
  client melalui konfigurasi; agent tidak boleh mengganti approver terakhir secara hardcode.
- Dinas pada satu bagian menyebut Manager → Bendahara, dan bagian lain menambahkan Ketua.
  Seed saat ini adalah baseline demo, bukan keputusan final organisasi.
- Pembagi 173 jam berasal dari brief dan tersedia sebagai konfigurasi. Aktivasi potongan
  kekurangan jam tetap memerlukan persetujuan kebijakan perusahaan/PKB dan UAT nominal.
- BPJS dan PPh21 mengikuti policy bertanggal efektif. Nilai default adalah fixture regulasi,
  bukan pengganti verifikasi kepesertaan, status pajak, dan aturan yang berlaku saat payroll.

## Keputusan arsitektur yang berbeda dari PDF

- Waktu server Asia/Jakarta menjadi waktu resmi absensi. Waktu perangkat tetap disimpan sebagai
  metadata. Ini mencegah manipulasi jam perangkat.
- Foto digunakan sebagai bukti absensi; sistem tidak mengklaim face recognition.
- Lembur dari absensi hanya kandidat/bukti. Lembur belum approved tidak boleh masuk payroll.
- Payroll final dan transfer bank belum diaktifkan. BPJS, TER PPh21 Januari-November, dan
  potongan kekurangan jam tersedia pada draft melalui policy versioned dan audit; default
  produksi tetap harus diputuskan pada UAT. Desember wajib memakai rekonsiliasi tahunan.
- Stack tetap PHP MVC kustom + BladeOne + MySQL/Phinx; rekomendasi Laravel/Vue pada PDF tidak
  diterapkan karena bertentangan dengan aplikasi koperasi yang sudah berjalan.

## Urutan pekerjaan yang dipertahankan

1. Tutup acceptance tersisa `14E` dan `14F`.
2. Jalankan `14G` untuk koperasi Admin.
3. Jalankan `14H` beserta regresi visual/browser per scope rencana Markdown.
4. Hardening gap operasional Absensi, Cuti/Izin, Lembur, dan Dinas menjadi blocker UAT sesuai
   severity, tanpa menyisipkan perubahan bisnis ke tahap visual.
5. Jalankan `99`; payroll final hanya boleh dibuka setelah policy, rekonsiliasi, dan sumber
   approved ditandatangani HR, Bendahara, dan Ketua.

Browser test kembali menjadi bagian verifikasi visual. Gap di atas tetap acceptance criteria dan
tidak dianggap selesai hanya karena halaman dapat dibuka.
