# UAT, Rollout, dan Handoff Operasional

`depends_on: [90-INTEGRASI-DAN-REGRESI, 14H-AKSESIBILITAS-REGRESI-DAN-HANDOFF, 17F-INTEGRASI-SECURITY-UAT-HANDOFF, 19I-AKSESIBILITAS-REGRESI-UAT-DAN-HANDOFF]`

`status: paket UAT dan runbook selesai; retest Simpanan/19I selesai berbatasan; keputusan production: NO-GO`

## Catatan status eksekusi

Status aktual 12 Agustus 2026: paket UAT, matrix role, template anonim, defect log, runbook
operasional, dan provisioning fixture role lokal telah dibuat serta diverifikasi pada development.
Keputusan production tetap **NO-GO** karena restore drill, policy payroll, dan parallel run belum
lengkap; login dan UAT bisnis per role juga belum ditandatangani.

Status retest 19 Agustus 2026: perubahan tahap 19I sudah terintegrasi dan suite PHPUnit penuh
lulus. Session Admin demo kemudian berhasil dipulihkan pada scope `kjppt-uat-99-final`; halaman
Simpanan dapat diuji interaktif tanpa menyentuh data production.

Per 12 Agustus 2026, `14A`-`14H` dan `16A`-`16F` sudah selesai pada scope masing-masing. Tahap
99 dijalankan sebagai penyusunan paket UAT, provisioning fixture lokal, dan smoke read-only; UAT
bisnis role-by-role belum dianggap selesai sebelum checklist dan sign-off tersedia.

## Hasil akhir

Tersedia paket UAT dan rollout bertahap yang dapat dijalankan tanpa data produksi terhapus, termasuk template import, konfigurasi yang harus disetujui, backup/rollback, pelatihan per role, dan keputusan aktivasi payroll.

## Graphify dan konteks

```powershell
graphify query "upload import anggota migration seed backup audit konfigurasi production deployment existing project" --budget 3000
graphify path "Upload" "Anggota"
```

Baca handoff `90` dan `14H`, `phinx.php`, environment/config tanpa mencetak secret, pola Upload lama, dan scripts deployment yang benar-benar ada. Jangan mengarang CI/CD atau akses server.

## Ownership

`owned_paths`:

- `development/Rencana/UAT/**`
- `development/Rencana/OPERASIONAL/**`
- `db/seeds/**` hanya seeder HRD idempotent yang belum dimiliki modul
- `development/tests/HRD/UAT/**` untuk fixture/checklist executable bila diperlukan

`forbidden_paths`: source bisnis, migration yang sudah terintegrasi, data/upload produksi, `.env`, dump database.

## Paket UAT

Buat checklist terpisah untuk Super Admin, Ketua, Bendahara, Manager, Karyawan, Payroll Admin, dan Auditor. Setiap skenario memiliki prasyarat, data fixture, langkah, hasil yang diharapkan, kolom pass/fail, bukti, dan penanggung jawab.

Skenario minimum:

- karyawan nonanggota, penolakan akun anggota karena konflik kepentingan, employee transfer/nonaktif;
- check-in/out normal, GPS/kamera gagal, shift malam, koreksi;
- cuti 12 hari config awal, half-day, saldo kurang, izin;
- lembur planned/actual, tiga approval, reject/return;
- dinas multi-rute, advance, receipt, settlement payable/refundable;
- payroll draft/recalculate/review/final, koreksi, slip, masking;
- dashboard/export per role dan workspace switch;
- session/CSRF/IDOR/permission denial serta audit trail.

## Data dan konfigurasi yang harus disetujui

- daftar karyawan, link ke anggota, employee number, organisasi, atasan, grade, lokasi, shift;
- koordinat/radius geofence, toleransi terlambat, jam/break, holiday;
- jenis/jatah cuti dan aturan carry;
- workflow serta pengganti approver;
- aturan lembur, divisor/multiplier/pembulatan;
- rate perjalanan/allowance dan kebutuhan SPPD;
- salary component, BPJS, PPh21, potongan absensi, pinjaman/kasbon, cutoff, segregation finalizer;
- retention foto/dokumen, role auditor, dan masking.

Payroll produksi tetap feature-disabled sampai HR, Bendahara, dan Ketua menandatangani hasil parallel run minimal satu periode.

## Import dan seed

- Gunakan `development/scripts/uat/ProvisionUatFixtures.php` untuk fixture role lokal; template CSV/XLSX tetap
  menjadi contoh import anonim dengan kolom wajib/opsional dan stable external key.
- Import dijalankan dry-run dahulu: validasi duplicate/foreign key/format, tampilkan ringkasan create/update/link/skip/error, lalu minta konfirmasi.
- Commit import memakai transaction per batch dan dapat dilanjutkan secara idempotent. Jangan membuat anggota koperasi otomatis bila `noAnggota` kosong.
- Seeder role/permission/workflow/master dasar aman dijalankan ulang dan tidak mengaktifkan kembali record arsip.

## Langkah implementasi

1. Turunkan handoff `90` dan `14H` menjadi matrix UAT dan daftar keputusan konfigurasi.
2. Gunakan provisioning fixture lokal, template import, dry-run validator, dan seed idempotent.
3. Dokumentasikan backup/restore drill serta feature flag per tahap.
4. Jalankan UAT role-by-role, catat defect dan retest evidence.
5. Lakukan parallel payroll, rekonsiliasi, dan siapkan paket go/no-go serta runbook.

## Kegagalan dan keamanan

- Jangan memakai data produksi mentah untuk fixture, screenshot, atau file contoh.
- Jangan menyimpan backup, kredensial, token, atau dokumen personal di repository.
- Import dengan error tidak boleh melakukan partial commit yang tidak dapat diidentifikasi; laporan error harus menunjuk baris tanpa membocorkan data berlebihan.
- Rollback setelah transaksi nyata memakai feature flag/kode kompatibel, bukan menghapus tabel atau memaksa migration down.

## Rollout

1. Backup database dan upload; verifikasi restore pada lingkungan nonproduksi.
2. Deploy schema + kernel dengan workspace HRD feature flag mati.
3. Seed RBAC/master dan import dry-run, lalu import disetujui.
4. Aktifkan Master/Workspace untuk admin terbatas.
5. Pilot ESS/Absensi pada satu lokasi; pantau error, geofence, dan missing checkout.
6. Aktifkan Cuti/Izin/Lembur, lalu Dinas.
7. Jalankan Payroll parallel tanpa transfer bank; rekonsiliasi dan sign-off.
8. Aktifkan payroll final setelah approval formal.

Rollback aplikasi tidak boleh rollback migration yang sudah berisi transaksi. Matikan feature flag dan deploy kode kompatibel; migration down hanya sebelum data nyata dibuat. Dokumentasikan command aktual sesuai mekanisme server yang ditemukan.

## Acceptance criteria

- Backup restore drill berhasil dan bukti tersimpan di luar repo.
- Import dry-run/commit/idempotency diuji pada data anonim.
- Semua role menyelesaikan UAT dan temuan memiliki owner/severity.
- Parallel payroll direkonsiliasi sampai selisih dijelaskan dan ditandatangani.
- Runbook incident mencakup QR/GPS gagal, approver tidak tersedia, payroll salah, file hilang, dan rollback feature flag.
- Handoff berisi matrix permission, data dictionary, workflow, formula/policy version, jadwal backup, dan kontak operasional tanpa secret.

## Verifikasi akhir

Verifikasi tahap 99:

- Artefak UAT: `development/tests/HRD/UAT/UatArtifactTest.php` lulus 4 test/23 assertion.
- PHPUnit penuh: **138 test, 2.855 assertion, 6 skipped**.
- `agent-browser` session `kjppt-uat-99`: route inti HRIS/Koperasi pada `1440x900`, `1024x768`,
  `390x844`, dan `360x800`; seluruh response HTML, tidak diarahkan ke Login, overflow `0`.
- Route tambahan HRD/admin koperasi pada desktop: HTML dan overflow `0`.
- Favicon lokal terbaca setelah reload; tidak ada request 404 setelah request log dibersihkan.
- `php -l` test UAT dan `git diff --check` lulus; Graphify diperbarui setelah perubahan.

Handoff lengkap berada di `development/Rencana/UAT/README.md`, `development/Rencana/UAT/UAT-SIGNOFF.md`, dan
`development/Rencana/OPERASIONAL/RUNBOOK-ROLLOUT-ROLLBACK.md`. Tugas ini sengaja berhenti pada keputusan
**NO-GO**; jangan menyatakan payroll siap atau melakukan deploy sebelum blocker pada sign-off
ditutup.
## Dependency pre-production

## Retest gate 19I — 2026-08-19

- UAT artifact: 4 test, 23 assertion, lulus.
- PHPUnit penuh: 186 test, 4.227 assertion, 6 skipped, lulus.
- Lint PHP dan `git diff --check` lulus.
- `agent-browser` scope `kjppt-uat-99-final` memverifikasi Simpanan pada 390x844, 360x800,
  dan 1440x900 tanpa error console atau horizontal overflow; bukti tersimpan di
  `development/test-results/uat-99-final-simpanan-390-disabled.png`,
  `development/test-results/uat-99-final-simpanan-360-fixed.png`, dan
  `development/test-results/uat-99-final-simpanan-1024-settled.png`,
  `development/test-results/uat-99-final-simpanan-1440-settled.png`.
- Toast mobile sudah diperbaiki secara source contract: berada di atas Bottom Navigation,
  memakai safe-area offset, lebar responsif, reduced-motion, dan cache-busting.
- Defect UAT Simpanan ditutup: tombol `Tambah Data` tanpa anggota sekarang benar-benar disabled;
  tombol `Hapus Data` tanpa anggota juga disabled dan keduanya memiliki tampilan visual nonaktif;
  `MassAdd` menolak anggota kosong/periode atau nominal tidak valid sebelum query perubahan data,
  dan exception SQL tidak lagi dikirim ke Toast maupun response pengguna.
- Mutation Simpanan yang benar-benar mengubah data tetap belum dijalankan pada database disposable;
  backup/restore production juga masih menunggu verifikasi operator.

Mutation disposable kemudian dijalankan pada 19 Agustus 2026: jalur `MassDelete` Admin berhasil
menghapus 1 record pada database temporary, menambah 1 audit log, lalu dump sumber dipulihkan dan
record kembali. Database development tetap utuh. Artefak temporary belum dihapus karena cleanup
`DROP DATABASE` memerlukan konfirmasi eksplisit.

Keputusan tahap 99 tetap **NO-GO untuk production**. Tahap ini selesai sebagai paket UAT dan
review lokal berbatasan, bukan persetujuan rollout.

UAT/rollout production bergantung pada `17F-INTEGRASI-SECURITY-UAT-HANDOFF.md`, yang memastikan
17A dan 18A–18F telah diverifikasi. Jangan menyatakan GO bila backup restore drill, migration rollback,
upload manual, atau security matrix masih pending.

## Status eksekusi lokal 2026-08-16

UAT lokal diperbarui pada `development/Rencana/temp/handoff/TEMP-99-20260816.md`. Artefak UAT dan suite
PHPUnit lulus, serta smoke browser pada route HRIS dan koperasi menghasilkan HTML tanpa overflow.
Keputusan production tetap `NO-GO` sampai bukti operasional dan sign-off bisnis tersedia.
