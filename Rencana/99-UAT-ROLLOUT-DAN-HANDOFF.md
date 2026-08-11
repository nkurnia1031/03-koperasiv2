# UAT, Rollout, dan Handoff Operasional

`depends_on: [90-INTEGRASI-DAN-REGRESI, 14H-AKSESIBILITAS-REGRESI-DAN-HANDOFF]`

`status: belum dijalankan; blocked oleh 14G/14H dan keputusan blocker fungsional UAT`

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

- `Rencana/UAT/**`
- `Rencana/OPERASIONAL/**`
- `db/seeds/**` hanya seeder HRD idempotent yang belum dimiliki modul
- `tests/HRD/UAT/**` untuk fixture/checklist executable bila diperlukan

`forbidden_paths`: source bisnis, migration yang sudah terintegrasi, data/upload produksi, `.env`, dump database.

## Paket UAT

Buat checklist terpisah untuk Super Admin, Ketua, Bendahara, Manager, Karyawan, Payroll Admin, dan Auditor. Setiap skenario memiliki prasyarat, data fixture, langkah, hasil yang diharapkan, kolom pass/fail, bukti, dan penanggung jawab.

Skenario minimum:

- karyawan anggota dan nonanggota, role ganda, employee transfer/nonaktif;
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

- Buat template CSV/XLSX terdokumentasi dengan kolom wajib/opsional, contoh nonproduksi, dan stable external key.
- Import dijalankan dry-run dahulu: validasi duplicate/foreign key/format, tampilkan ringkasan create/update/link/skip/error, lalu minta konfirmasi.
- Commit import memakai transaction per batch dan dapat dilanjutkan secara idempotent. Jangan membuat anggota koperasi otomatis bila `noAnggota` kosong.
- Seeder role/permission/workflow/master dasar aman dijalankan ulang dan tidak mengaktifkan kembali record arsip.

## Langkah implementasi

1. Turunkan handoff `90` dan `14H` menjadi matrix UAT dan daftar keputusan konfigurasi.
2. Buat fixture anonim, template import, dry-run validator, dan seed idempotent.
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

Jalankan seluruh command verifikasi dari handoff `90`, validasi link/checklist dokumentasi, lalu `graphify update .`. Tugas selesai hanya setelah daftar blocker produksi dan keputusan go/no-go terdokumentasi; jangan menyatakan payroll siap jika kebijakan belum disetujui.
