# Matrix UAT per Role

Kolom status memakai `PASS`, `FAIL`, `BLOCKED`, atau `N/A`. Bukti berupa screenshot/trace
disimpan di luar repository dan hanya dirujuk dengan ID artefak.

| Role | Workspace | Fokus wajib | Fixture minimal | Status awal |
|---|---|---|---|---|
| Super Admin | HRIS + Koperasi | role/permission, workspace, audit, rollback flag | akun admin terkontrol | BLOCKED: sign-off dan restore drill |
| Ketua | Koperasi + HRIS terbatas | dashboard, approval, laporan sensitif | fixture `ketua` non-anggota | FIXTURE READY; UAT/policy pending |
| Bendahara | Koperasi + HRIS | simpanan, settlement, payroll review, audit | fixture `bendahara` non-anggota | FIXTURE READY; parallel payroll pending |
| Manager | HRIS | approval cuti/izin/lembur/dinas | fixture `manager` non-anggota | FIXTURE READY; UAT pending |
| Karyawan | HRIS | ESS, absensi foto/GPS, pengajuan, slip | fixture `employee` non-anggota | FIXTURE READY; webcam/GPS pending |
| Payroll Admin | HRIS | komponen gaji, level efektif, assignment, draft, recalculate, masking, final gate | fixture `payroll_admin` non-anggota | FIXTURE READY; policy pending |
| Auditor | HRIS/Koperasi read-only | audit, export terbatas, no mutation | fixture `auditor` non-anggota | FIXTURE READY; UAT pending |
| Anggota | Koperasi | profil, simpanan, Umroh, surat kuasa | akun anggota demo | PASS smoke visual; UAT bisnis penuh belum dilakukan |

## Aturan lintas role

- Anggota dengan `noAnggota` terisi tidak boleh dibuat/ditautkan menjadi karyawan HRIS.
- Karyawan nonanggota tidak boleh muncul pada daftar/saldo/transaksi koperasi.
- Permission menu dan direct URL harus menghasilkan keputusan yang sama.
- Mutasi wajib CSRF, permission, transaksi, audit, dan status HTTP nyata.
- Data finansial, audit, approval final, dan absensi tidak dihapus permanen.
