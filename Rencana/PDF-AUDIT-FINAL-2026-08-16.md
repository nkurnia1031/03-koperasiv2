# Audit Akhir Brief Super App Karyawan KJPPT

Tanggal audit: 16 Agustus 2026

Sumber utama: `Super App Karywan KJPPT.pdf`

Metode: ekstraksi teks PDF, query Graphify, pemeriksaan manifest route, migration, service,
view, dan test yang tersedia. Dokumen ini menggantikan status kanonis pada
`PDF-CROSSCHECK-2026-08-11.md`; dokumen lama tetap disimpan sebagai riwayat.

## Kesimpulan

Struktur modul utama pada brief sudah tersedia, tetapi implementasi belum sepenuhnya setara
dengan proses production yang dijelaskan PDF. Master karyawan, organisasi, workspace, RBAC,
alur dasar ESS, dan sebagian besar vertical slice transaksi sudah dapat didemokan. Gap paling
penting berada pada kontrol operasional absensi, kelengkapan kebijakan cuti, payroll final,
laporan lintas domain, dan bukti pengesahan dokumen.

Status `tersedia` di bawah berarti kode dan route nyata ditemukan. Status `parsial` berarti
alur dasar ada, tetapi satu atau lebih hasil bisnis pada PDF belum tersedia. Integrasi yang
oleh PDF ditempatkan sebagai pengembangan lanjutan tidak diperlakukan sebagai blocker versi
web pertama.

## Matriks kesesuaian

| Area PDF | Status | Bukti yang tersedia | Kekurangan yang masih nyata |
|---|---|---|---|
| Identitas karyawan, status kerja, kontak darurat, organisasi, grade, NPWP, BPJS, rekening, gaji, foto | Tersedia | `Identity`, `MasterData`, migration `20260810010000`, `20260810020000`, dan `20260810060000` | Data dan kebijakan field sensitif tetap memerlukan UAT |
| ID Card karyawan dengan QR | Tersedia untuk cetak | `HRD-Karyawan-IDCard` dan `Identity/IdCard.blade.php` | QR belum menjadi kredensial identitas bertanda tangan; hasil cetak fisik perlu UAT |
| Role Super Admin, Ketua, Bendahara, Manager, Karyawan, Auditor | Tersedia | HR RBAC, akses dinamis lintas workspace, dan menu berbasis permission | Matriks role production dan pengganti approver belum ditandatangani |
| Check-in/out, webcam, GPS, metadata perangkat, geofence, waktu kerja, terlambat, pulang cepat | Parsial kuat | `AttendanceService`, halaman absensi, log foto/lokasi, kalender libur, dan test kalkulator | QR belum signed/expiry, belum ada koreksi+approval, monitor Admin, endpoint foto berizin, serta kebijakan retensi/penghapusan foto |
| Status hadir, izin, sakit, cuti, alfa, dinas, WFH, libur | Parsial | Absensi, Cuti/Izin, Dinas, dan kalender telah memiliki sumber data masing-masing | Belum ada rekonsiliasi satu status harian lintas modul; WFH/alfa belum menjadi alur operasional lengkap |
| Cuti tahunan 12 hari dan izin terlambat/pulang cepat/tidak masuk | Parsial | Saldo, reservasi, approval Manager, lampiran, dan kalkulasi hari kerja tersedia | Seed nyata hanya `annual`, `sick`, `unpaid`; cuti panjang, melahirkan, menikah, khitan anak, orang tua meninggal, dan alasan penting belum memiliki katalog/policy siap pakai. UI admin policy, koreksi, dan resubmit belum lengkap |
| Perintah dan pengajuan lembur, bukti absensi, formula `(gaji pokok+tunjangan tetap)/173`, batas bulanan, approval, SPKL | Tersedia untuk demo | Overtime order, rule versioned, limit 60 jam configurable, workflow Manager-Bendahara-Ketua, payroll adapter, dan cetak SPKL | Final eligibility/payroll production dan sign-off formula masih pending; keluaran saat ini HTML cetak, bukan arsip PDF final bertanda tangan |
| Perjalanan dinas, SPPD, biaya, settlement, payable/refundable, verifikasi Bendahara | Parsial kuat | Pengajuan, dokumen perintah, reimbursement manual, history settlement, payroll claim, SPPD dan settlement cetak tersedia | Laporan hasil perjalanan naratif belum menjadi artefak terpisah; dokumen belum memiliki pengesahan digital yang dapat diverifikasi; urutan approval Ketua masih kontradiktif di PDF |
| Workflow approval, audit, notifikasi | Parsial | Workflow configurable, keputusan immutable, audit log, notifikasi dalam aplikasi, dan outbox tersedia | Pengalihan approver/scope organisasi dan UI konfigurasi penuh belum selesai; pengiriman email/WhatsApp belum diimplementasikan |
| Payroll, BPJS, PPh21, potongan kurang jam, lembur, klaim dinas | Draft fungsional | Periode, policy versioned, kalkulator draft, TER Januari-November, BPJS configurable, snapshot, audit, lembur approved, dan settlement verified tersedia | Belum ada rekonsiliasi PPh21 Desember, review/finalize endpoint, immutable final payroll, slip PDF, akses slip ESS, pinjaman/kasbon, bukti potong, file transfer bank, dan parallel payroll sign-off |
| Dashboard Ketua/Manager/Bendahara/HR | Parsial | Ringkasan karyawan aktif, hadir, belum hadir, terlambat, cuti, dinas, dan menit lembur tersedia | Query belum dibatasi scope organisasi/role; biaya lembur, biaya payroll, izin/sakit/alfa/WFH, tren, dan approval KPI belum lengkap |
| Laporan PDF/Excel/CSV lintas HRD | Parsial rendah | Laporan absensi dan XLSX aman dari formula injection tersedia | Belum ada laporan cuti, lembur, dinas, payroll, audit, PDF, dan CSV beserta masking/scope per role |
| Employee Self-Service | Parsial kuat | Ringkasan pribadi, absensi, pengajuan domain, approval, notifikasi, dan status payroll tersedia | Slip final dan download attachment/foto terotorisasi belum lengkap; native mobile bukan bagian versi web pertama |
| Fingerprint, face recognition, WhatsApp, email, aplikasi native, transfer bank langsung | Extension point | Outbox dan kontrak integrasi dapat menjadi fondasi | Tidak diimplementasikan; bukan blocker demo, tetapi wajib menjadi proyek/vendor terpisah bila disetujui client |
| UAT dan rollout | Belum siap production | Fixture demo, checklist, panduan, browser smoke, dan runbook tersedia | UAT perangkat nyata, restore drill production, role-by-role sign-off, kebijakan payroll, dan parallel run belum selesai |

## Gap prioritas

### P0 — sebelum proses production diaktifkan

1. Hardening absensi: QR signed dan kedaluwarsa, koreksi dengan approval, monitor Admin,
   download foto terotorisasi, retensi, dan rekonsiliasi status harian.
2. Lengkapi katalog/policy cuti dari PDF dan sediakan pengelolaan Admin bertanggal efektif.
3. Selesaikan payroll review/finalisasi, PPh21 Desember, slip PDF terotorisasi, bukti potong,
   immutable snapshot, serta parallel run dan sign-off.
4. Putuskan workflow final perjalanan dinas dan lembur melalui konfigurasi, bukan hardcode.
5. Jalankan UAT perangkat nyata, backup/restore drill, permission matrix, dan sign-off bisnis.

### P1 — sebelum dinyatakan setara brief operasional

1. Dashboard berbasis role dan scope organisasi, termasuk biaya lembur/payroll.
2. Laporan domain Cuti, Lembur, Dinas, Payroll, dan Audit dalam XLSX/PDF; CSV hanya bila
   benar-benar dibutuhkan operator.
3. Laporan hasil perjalanan dan dokumen yang memiliki jejak pengesahan dapat diverifikasi.
4. UI konfigurasi workflow, delegasi approver, dan koreksi/resubmit transaksi.

### P2 — proyek integrasi terpisah

- WhatsApp/email delivery, fingerprint, face recognition, aplikasi native, booking vendor,
  dan transfer bank otomatis. Setiap integrasi membutuhkan kontrak vendor, threat model,
  fallback, audit, dan persetujuan biaya sendiri.

## Kontradiksi dan keputusan yang harus dikonfirmasi

- PDF menyebut perjalanan dinas dengan dua variasi approval: `Manager -> Bendahara` dan
  `Manager -> Bendahara -> Ketua`. Seed demo dua langkah tidak boleh dianggap keputusan final.
- PDF awal dan revisi lembur berbeda pada approver terakhir. Migration terbaru memakai
  `Manager -> Bendahara -> Ketua`; client tetap harus mengesahkannya pada UAT.
- PDF menyebut waktu perangkat. Implementasi sengaja memakai waktu server Asia/Jakarta sebagai
  waktu resmi dan menyimpan waktu perangkat sebagai metadata untuk mengurangi manipulasi.
- Rekomendasi stack Laravel/React/PostgreSQL tidak diikuti. Stack PHP MVC kustom, BladeOne,
  MySQL, dan Phinx dipertahankan agar tidak memecah aplikasi koperasi yang sudah berjalan.
- Akun anggota koperasi tidak boleh menjadi karyawan HRIS karena keputusan konflik kepentingan.
  Ini adalah aturan bisnis proyek, walaupun PDF tidak menjabarkannya.

## Rekomendasi urutan lanjutan

1. Jangan membuka payroll production. Tutup P0 Absensi dan Cuti terlebih dahulu.
2. Setelah sumber waktu kerja/cuti stabil, tuntaskan Payroll dan slip.
3. Lengkapi Dashboard/Laporan setelah kontrak data domain stabil agar tidak menulis query ulang.
4. Jalankan UAT role-by-role dan perangkat nyata; baru ubah keputusan production dari NO-GO.
5. Rangkaian redesign Koperasi tahap 19 dapat dikerjakan terpisah, tetapi tidak boleh
   mengalihkan status gap HRIS di atas menjadi `selesai` hanya karena UI sudah lebih baik.

## Acceptance audit

- Setiap status memiliki bukti source atau route nyata, bukan klaim berdasarkan nama dokumen.
- Fitur draft/demo tidak disebut siap production.
- Integrasi masa depan dibedakan dari blocker versi web pertama.
- Kontradiksi brief dicatat dan tidak diselesaikan dengan hardcode sepihak.
- Audit berikutnya wajib memperbarui dokumen ini beserta tanggal dan bukti test terbaru.
