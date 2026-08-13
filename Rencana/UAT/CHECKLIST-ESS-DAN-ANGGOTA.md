# Checklist UAT ESS dan Anggota

| ID | Role | Skenario | Hasil yang diharapkan | Status | Bukti/owner |
|---|---|---|---|---|---|
| ESS-01 | Karyawan | buka Beranda Saya | HTML, navigasi, state kosong/isi jelas | PASS agent-browser desktop + mobile | `99-karyawan-ess-1440.png`, `99-karyawan-ess-390.png` |
| ESS-02 | Karyawan | check-in dengan webcam + lokasi | foto dan lokasi wajib; waktu server dipakai | TODO perangkat nyata; UI smoke PASS | `99-karyawan-absensi-390.png` |
| ESS-03 | Karyawan | kamera/lokasi ditolak | submit diblokir dan pesan dekat kontrol | PASS browser tanpa izin; retest perangkat nyata | `99-karyawan-absensi-390.png` |
| ESS-04 | Karyawan | check-out normal/missing checkout | kalkulasi dan status dapat dipahami | TODO perangkat nyata | |
| ESS-05 | Karyawan | ajukan cuti/izin | saldo, validasi tanggal, preview, attachment, approval jelas | controlled fixture PASS; submit cuti + approval Manager dan submit izin + approval Manager lulus; upload nyata/operator UAT TODO | `99-cuti-functional-after-approval-1440.png`, `99-cuti-izin-functional-after-approval-1440.png`, `99-leave-employee-preview-1440.png`, `99-permission-employee-390-final.png` |
| ESS-06 | Karyawan | ajukan lembur | bukti absensi tidak langsung masuk payroll | controlled fixture PASS; perintah resmi, bukti absensi 120 menit, submit, dan approval Manager → Bendahara → Ketua lulus; payroll posting belum diuji | `99-lembur-employee-final-1440.png`, `99-lembur-employee-final-390.png`, `99-lembur-ketua-approved-1440.png` |
| ESS-07 | Karyawan | ajukan perjalanan dan settlement | advance, receipt, payable/refundable konsisten | controlled fixture PASS; submit trip, approval Manager -> Bendahara, settlement Rp125.000, manual claim, Return -> Perbaiki -> Resubmit Rp150.000, verify Bendahara, dan print settlement lulus; upload receipt nyata/operator UAT TODO | `99-dinas-final-resubmitted-1440.png`, `99-dinas-final-resubmitted-390.png`, `99-dinas-final-settlement-1440.png`, `99-dinas-returned-390.png` |
| ESS-08 | Anggota | Profil, Simpanan, Umroh, Surat Kuasa | route HTML, mobile tidak overflow | PASS smoke visual | |
| ESS-09 | Anggota | simulasi paket | jadwal, jumlah orang, DP minimum, estimasi jelas | TODO bisnis | |
| ESS-10 | Karyawan non-anggota | akses route koperasi | ditolak tanpa logout atau kebocoran data | PASS HTTP 403; sesi HRIS tetap aktif | `/Beranda` -> 403 -> `HRD-Dashboard` |
