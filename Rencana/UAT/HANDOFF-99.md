# Handoff 99 — Paket UAT dan Rollout

## Status

Paket tahap 99 selesai disiapkan dan diverifikasi pada development. Keputusan production saat ini
**NO-GO**. Tidak ada data production, kredensial, atau migration down yang dijalankan.

## Artefak

- `README.md` — cara menjalankan paket UAT.
- `MATRIX-ROLE.md` — role, workspace, fixture, dan aturan batas akses.
- `CHECKLIST-ADMIN.md` — UAT admin/super admin.
- `CHECKLIST-ESS-DAN-ANGGOTA.md` — ESS, absensi, pengajuan, dan anggota.
- `CHECKLIST-FINANCE-AND-GOVERNANCE.md` — keuangan, Umroh, payroll, dan audit.
- `DEFECT-LOG.md` — format defect dan retest.
- `UAT-SIGNOFF.md` — gate go/no-go dan tanda tangan.
- `templates/karyawan-template.csv` — contoh anonim untuk dry-run import.
- `../OPERASIONAL/DECISIONS.md` — konfigurasi bertanggal efektif yang harus disetujui.
- `../OPERASIONAL/RUNBOOK-ROLLOUT-ROLLBACK.md` — rollout dan rollback aplikasi.
- `../OPERASIONAL/BACKUP-RESTORE-DRILL.md` — prosedur restore disposable.

## Verifikasi

- UAT artifact PHPUnit: **4/4**, 23 assertion.
- PHPUnit penuh: **138 test**, 2.855 assertion, 6 skipped.
- `agent-browser` session `kjppt-uat-99`: route inti pada empat viewport; HTML, bukan Login, dan
  overflow `0`. Route tambahan admin diuji pada desktop.
- Favicon 404 diretest setelah reload dan tidak muncul pada request log baru.

## Provisioning lokal

- Seeder `scripts/uat/ProvisionUatFixtures.php` lulus dry-run dan apply lokal.
- Enam akun sintetis non-anggota dibuat: `ketua`, `bendahara`, `manager`, `payroll_admin`,
  `auditor`, dan `employee`.
- Sanity query: 6 akun, 6 profil karyawan, 0 karyawan hilang, dan 0 assignment role hilang.
- Backup sebelum apply: `D:\Laragon\backups\panel.koperasi-ppt.com\99-uat-fixtures-before-20260812-151935.sql`.
- SHA-256 backup: `d23a684a28d5f6f4bf2f50de1518d121b2a5839a21db94ed7c51be97ac52680c`.
- File kredensial dibuat di luar repository; password tidak dimasukkan ke handoff.

## Retest visual navigasi koperasi

- Sebelum perbaikan, `Beranda` dan `Profil` memiliki class `active` tetapi computed style tetap
  transparan karena stylesheet navigasi koperasi belum dimuat oleh layout global.
- Perbaikan memuat `kjppt-cooperative-navigation.css` satu kali dari layout dan menyamakan active
  state sidebar admin/anggota serta bottom navigation.
- `agent-browser` retest desktop dan mobile: `Beranda` dan `Profil` masing-masing memiliki
  background active `rgba(255, 255, 255, 0.13)` dan indikator kiri krem; mobile tidak overflow.
- Artefak: `tests/browser/artifacts/99-coop-beranda-fixed-1440.png`,
  `99-coop-profil-fixed-1440.png`, `99-coop-beranda-fixed-390.png`, dan
  `99-coop-profil-fixed-390.png`.
- Pada mobile Admin di halaman `Profil`, tombol `Menu` sekarang diberi state aktif karena
  `Profil` tersedia di drawer/sidebar; halaman anggota tetap dapat menandai `Profil` langsung.

## UAT scope Karyawan non-anggota - 12 Agustus 2026

- Login fixture Karyawan berhasil dan diarahkan ke `HRD-Dashboard` tanpa OTP pada development.
- `HRD-Dashboard`, `HRD-ESS`, `HRD-Absensi`, `HRD-Leave`, `HRD-Overtime`,
  `HRD-BusinessTrip`, dan `HRD-Notifikasi` merespons sebagai HTML; smoke desktop tidak
  menemukan overflow horizontal.
- Sidebar dan bottom navigation hanya menampilkan menu HRIS. Switch/menu koperasi tidak
  tersedia untuk akun non-anggota.
- Sebelum perbaikan, membuka `/Beranda` menghapus sesi HRIS melalui guard legacy. Setelah
  perbaikan, route tersebut menghasilkan HTTP 403 dengan pesan ramah; tautan kembali ke
  `HRD-Dashboard` tetap mempertahankan sesi dan navigasi HRIS.
- Tampilan `HRD-ESS` diuji pada `1440x900` dan `390x844`; tampilan `HRD-Absensi` diuji pada
  `390x844`. Tidak ada horizontal overflow. Bottom navigation memang fixed dan dapat
  melewati area preview kamera saat halaman berada pada posisi awal; kontrol tetap dapat
  dicapai dengan scroll dan dicatat sebagai catatan visual minor untuk regresi berikutnya.
- Kamera dan GPS otomatis diminta oleh halaman, tetapi check-in tidak dikirim karena sesi
  `agent-browser` bukan perangkat kamera/GPS nyata. ESS-02 dan ESS-04 sampai ESS-07 tetap
  memerlukan UAT perangkat/role bisnis.

Artefak scope:

- `tests/browser/artifacts/99-karyawan-ess-1440.png`
- `tests/browser/artifacts/99-karyawan-ess-390.png`
- `tests/browser/artifacts/99-karyawan-absensi-390.png`

## UAT scope Absensi Karyawan - 12 Agustus 2026

- Halaman `HRD-Absensi` berhasil dirender sebagai HTML pada desktop `1440x900` dan mobile
  `390x844`; tidak ada horizontal overflow dan tidak ada error console yang tercatat.
- Status hari ini, jadwal kerja, ringkasan, tombol kamera/lokasi, tombol Absen Masuk/Pulang,
  dan tabel riwayat terlihat. Saat kamera/GPS belum mendapat izin, tombol foto dan absensi
  tetap disabled serta pesan kegagalan berada dekat kontrol terkait.
- Retest visual menemukan lalu memperbaiki label jadwal yang sebelumnya tampil
  `JadwalJadwal Normal...`. Label sekarang `Nama jadwal`; tombol disabled juga dibuat lebih
  jelas secara visual melalui opacity dan saturasi.
- Kamera dan GPS memang diminta otomatis oleh halaman. Check-in/check-out tidak dikirim pada
  sesi ini karena belum ada persetujuan untuk mentransmisikan foto dan lokasi nyata; UAT
  perangkat nyata tetap menjadi blocker ESS-02/ESS-04.
- Catatan visual minor: bottom navigation fixed masih melewati area preview kamera pada posisi
  awal viewport mobile. Kontrol utama tetap dapat dicapai dengan scroll dan sidebar tetap
  tersedia melalui tombol menu; evaluasi perubahan pola navigasi dilakukan pada regresi visual,
  bukan diubah dalam scope fungsional Absensi ini.

Artefak Absensi:

- `tests/browser/artifacts/99-absensi-employee-1440.png`
- `tests/browser/artifacts/99-absensi-employee-390-fixed.png`
- `tests/browser/artifacts/99-absensi-employee-1440-fixed.png`

## UAT scope Cuti & Izin Karyawan - 13 Agustus 2026

- `HRD-Leave` berhasil dirender sebagai HTML pada desktop `1440x900` dan mobile `390x844`;
  state kosong, navigasi, modal pengajuan, dan footer terlihat tanpa horizontal overflow.
- Modal memiliki label input, native required validation, dialog yang scrollable, dan tombol
  submit dengan perlindungan double-submit.
- Validasi frontend baru diuji dengan tanggal selesai `19/08/2026` sebelum mulai `20/08/2026`;
  form tetap tertahan, `end_date` invalid, dan pesan `Isi tanggal selesai setelah tanggal
  mulai.` tampil dekat input. Tidak ada request dikirim.
- Controlled fixture lokal berhasil dipakai untuk submit cuti tahunan `17/08/2026`–`18/08/2026`
  dengan alasan bertanda UAT. Saldo yang ditampilkan turun dari 12,00 menjadi 10,00 hari
  setelah reservation, lalu status berubah menjadi `approved` setelah keputusan Manager.
- Controlled fixture lokal berhasil dipakai untuk submit izin terlambat `19/08/2026` pukul
  `09:00`, lalu status berubah menjadi `approved` setelah keputusan Manager. Tidak ada data
  production yang disentuh; record sintetis tetap berada di development untuk traceability.
- UAT-004 kini **controlled fixture pass**: flow Izin terlambat/pulang cepat/tidak masuk,
  upload lampiran dengan allowlist MIME dan batas 5 MB, preview jumlah hari/saldo, validasi
  tanggal, submit, dan workflow Manager sudah diverifikasi. Upload file nyata, koreksi/resubmit,
  dan konfirmasi operator masih pending.
- Login UI employee juga lulus pada subfolder aplikasi. Percobaan awal yang tampak gagal adalah
  kesalahan command PowerShell karena selector `@ref` tidak dikutip, bukan defect source.

Sesi dan bukti fungsional:

- Employee: `kjppt-uat-99-cuti-functional`.
- Manager: `kjppt-uat-99-cuti-manager`.
- `tests/browser/artifacts/99-cuti-functional-after-approval-1440.png`.
- `tests/browser/artifacts/99-cuti-izin-functional-after-approval-1440.png`.
- Backup sebelum provisioning fixture: `D:\Laragon\backups\panel.koperasi-ppt.com\99-uat-fixtures-before-20260812-165711.sql`.
- SHA-256 backup: `9ae9cb05e9d5716291efcae2cc41ab866c99f7138a74e535ffb15d24fe99b3f0`.

Artefak Cuti & Izin:

- `tests/browser/artifacts/99-leave-employee-1440-permission.png`
- `tests/browser/artifacts/99-leave-employee-cuti-modal-1440.png`
- `tests/browser/artifacts/99-leave-employee-preview-1440.png`
- `tests/browser/artifacts/99-leave-employee-invalid-date-1440-permission.png`
- `tests/browser/artifacts/99-permission-employee-modal-1440.png`
- `tests/browser/artifacts/99-permission-employee-modal-390.png`
- `tests/browser/artifacts/99-permission-employee-early-390.png`
- `tests/browser/artifacts/99-leave-employee-390-final.png`
- `tests/browser/artifacts/99-permission-employee-390-final.png`
- `tests/browser/artifacts/99-leave-employee-annual-preview-390.png`

## UAT scope Lembur Karyawan - 13 Agustus 2026

- Smoke `HRD-Overtime` lulus sebagai HTML pada desktop `1440x900` dan mobile `390x844`;
  state kosong, modal, tabel perintah, dan riwayat tidak menghasilkan horizontal overflow.
- Fixture lokal idempotent `UAT-OT-20260820` dibuat setelah backup development. Fixture memiliki
  perintah resmi manajemen dan attendance lengkap dengan bukti 120 menit.
- Karyawan berhasil mengisi form, submit, dan melihat status `in_approval`. Approval lulus sesuai
  urutan bisnis Manager → Bendahara → Ketua KJPPT. Setelah tahap Ketua, status berubah menjadi
  `approved`, `approved_at` terisi, dan perhitungan tetap 120 menit.
- Defect UAT-005 ditemukan pada approval final: handler meminta tabel `hr_salaries` yang tidak
  tersedia. Handler diperbaiki agar memakai `hr_employees.base_salary` dan `fixed_allowance`;
  retest final lulus. Nominal fixture `0.00` karena belum ada kompensasi payroll, bukan kegagalan
  approval.
- Payroll posting/lock dan validasi PDF SPKL belum diuji pada scope ini.

Artefak Lembur:

- `tests/browser/artifacts/99-lembur-employee-empty-1440.png`
- `tests/browser/artifacts/99-lembur-employee-order-1440.png`
- `tests/browser/artifacts/99-lembur-employee-filled-1440.png`
- `tests/browser/artifacts/99-lembur-employee-submitted-1440.png`
- `tests/browser/artifacts/99-lembur-employee-final-1440.png`
- `tests/browser/artifacts/99-lembur-employee-final-390.png`
- `tests/browser/artifacts/99-lembur-manager-approved-1440.png`
- `tests/browser/artifacts/99-lembur-bendahara-approved-1440.png`
- `tests/browser/artifacts/99-lembur-ketua-approved-1440.png`
- Backup sebelum provisioning fixture: `D:\Laragon\backups\panel.koperasi-ppt.com\99-uat-fixtures-before-20260812-172529.sql`.
- SHA-256 backup: `8b01510df6cf6048fe894302a2e3b5a5e5578838e0949b60e6a176a43b5552a8`.

## Handoff scope 12 - Dashboard, Laporan, dan Export

- Fixture demo lintas HRIS tersedia melalui migration `20260813010000_hr_demo_fixtures`.
- Migration sudah diuji `up/down/up` pada database development dan memiliki registry untuk
  rollback hanya row berprefix `DEMO-`.
- Rekonsiliasi dashboard: 7 karyawan aktif, 4 hadir, 2 belum hadir, 3 terlambat, 1 cuti
  berjalan, 1 dinas berjalan, dan 120 menit bukti lembur.
- `agent-browser` session `kjppt-uat-12-reporting-admin` lulus HTML desktop/mobile, filter
  absensi valid, periode >93 hari, dan visual tanpa overflow. Builder XLSX lulus PHPUnit;
  route download terdeteksi 200 sebagai respons dokumen.
- Backup reseed: `D:\Laragon\backups\panel.koperasi-ppt.com\before-demo-fixtures-reseed-20260813.sql`.
- Batasan: PDF dan report domain cuti/lembur/dinas/payroll/audit belum menjadi scope implementasi.

## Blocker go-live

1. Fixture lokal lulus secara terkontrol, tetapi operator tetap perlu melakukan verifikasi
   bisnis dan menyelesaikan checklist per role sebelum go-live.
2. Restore drill database disposable dengan checksum dan row-count sanity check.
3. Import dry-run, commit atomik, dan idempotency pada data anonim.
4. UAT webcam/GPS perangkat nyata.
5. Persetujuan formula payroll, BPJS, PPh21, potongan jam, cutoff, masking, dan retention.
6. Parallel payroll minimal satu periode dan rekonsiliasi formal.

## Rekomendasi

Lanjutkan dengan menutup blocker UAT di luar perubahan source bisnis. Setelah sign-off lengkap,
jalankan rollout bertahap sesuai runbook; jangan mengaktifkan payroll final atau transfer bank
berdasarkan smoke test ini saja.

## UAT scope Perjalanan Dinas dan Settlement - 13 Agustus 2026

- Session `kjppt-uat-99-dinas-functional` membuka `HRD-BusinessTrip` sebagai Karyawan pada
  desktop dan mobile. State kosong, form pengajuan, tabel histori, SPPD, dan status settled
  tampil sebagai HTML; viewport `390x844` tidak mengalami horizontal overflow.
- Controlled fixture `TRIP-20260813004600-592` dibuat di development dengan periode
  24-25 Agustus 2026, rute KJPPT -> Pekanbaru, dan tanpa uang muka. Karyawan berhasil submit;
  approval Manager lalu Bendahara berhasil; status trip menjadi `approved`.
- Settlement biaya transport Rp125.000 berhasil dikirim. Print settlement menunjukkan total
  biaya Rp125.000, advance Rp0, dan payable Rp125.000.
- Bendahara berhasil mengisi komponen klaim manual Rp125.000, membuka detail, dan memverifikasi
  settlement. Status trip menjadi `settled`, claim menjadi `verified`, dan print settlement
  menampilkan komponen manual serta status `VERIFIED`.
- Dua defect ditemukan dan diperbaiki: helper Laravel `route()` pada view dan pencampuran
  `idAnggota` dengan `hr_employees.id`; query verifikasi juga disesuaikan ke `anggota.nama`.
  Detail ada pada UAT-006 dan UAT-007.
- Upload receipt nyata, skenario returned/resubmit, refund advance, posting payroll, dan UAT
  operator masih pending. Cabang returned -> resubmit sudah lulus dan dicatat pada tabel histori.
  Jangan memulai Payroll berdasarkan smoke test ini saja.

Artefak Dinas:

- `tests/browser/artifacts/99-dinas-employee-page-1440.png`
- `tests/browser/artifacts/99-dinas-form-390.png`
- `tests/browser/artifacts/99-dinas-after-approval-1440.png`
- `tests/browser/artifacts/99-dinas-settlement-submitted-1440.png`
- `tests/browser/artifacts/99-dinas-verification-pending-1440.png`
- `tests/browser/artifacts/99-dinas-manual-claim-1440.png`
- `tests/browser/artifacts/99-dinas-final-1440.png`
- `tests/browser/artifacts/99-dinas-final-390.png`
- `tests/browser/artifacts/99-dinas-final-settlement-1440.png`

## UAT scope Payroll dan Slip Gaji - 13 Agustus 2026

- Admin membuka `HRD-Payroll` dengan session `kjppt-uat-99-payroll-admin`; HTML desktop/mobile
  dan visual shell lulus tanpa overflow atau error browser.
- Periode `PAY-2026-08-UAT` dibuat melalui UI dan dihitung. Database menunjukkan 7 payroll rows,
  status periode `review`, serta snapshot untuk kompensasi, lembur approved, dan trip verified.
- Recalculate kedua lulus idempotent: 7 payroll rows dan jumlah detail per sumber tetap sama.
- Overlap period ditolak dengan HTTP error bisnis yang ramah; `PAY-OVERLAP-UAT` tidak tersimpan.
- Perubahan source: `PayrollRepository` menyediakan pemeriksaan kode/overlap; `PayrollService`
  memvalidasi cutoff/payment, memeriksa overlap dalam transaction, dan melempar conflict terkontrol.
- Unit Payroll: 9 test, 34 assertions lulus. Backup development sebelum perubahan:
  `D:\Laragon\backups\panel.koperasi-ppt.com\99-uat-payroll-before-validation-20260813.sql`;
  SHA-256 `E9D541E69245A3360AD3C028ED9ED0815F51B66F7E0E3438B5E283C4DBCBC59F`.
- FIN-05 pass controlled UAT. Finalisasi, slip PDF, kebijakan produksi, dan parallel run belum
  boleh diaktifkan; tetap menjadi blocker sign-off HR/Bendahara/Ketua.

Artefak Payroll:

- `tests/browser/artifacts/99-payroll-admin-1440.png`
- `tests/browser/artifacts/99-payroll-admin-390.png`
- `tests/browser/artifacts/99-payroll-admin-calculated-1440.png`
- `tests/browser/artifacts/99-payroll-policy-modal-390-fixed.png`
