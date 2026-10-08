# 22B — Ledger Adjustment dan Migration Payroll

## Hasil akhir dan acceptance

Payroll memiliki ledger penyesuaian yang terhubung ke payroll employee/period, immutable
event history, status, version, actor, alasan, bukti, dan referensi sumber. Migration
reversible dan memperluas `hr_payroll_adjustments` lama secara aman; tidak membuat tabel
duplikat atau menghapus data lama.

`depends_on`: `22A`, `20260810090000_hr_payroll`, komponen gaji, audit, dan workflow.

## Graphify dan konteks

```text
graphify query "hr_payroll_adjustments payroll details input snapshots audit migration"
graphify path "hr_payroll_adjustments" "hr_payrolls"
```

Baca migration payroll, migration komponen, repository payroll, audit logger, transaction
manager, dan test migration maksimal 8–12 file.

## Kontrak schema

Pertahankan kolom legacy yang masih dipakai, lalu tambahkan/normalisasi:

- `payroll_id`, `period_id`, `employee_id`;
- `adjustment_type`, `direction`, `component_id/component_code`;
- `amount`, `minutes_delta`, `reason`, `evidence_reference`, `source_reference`;
- `status`, `version`, `created_by/at`, `updated_by/at`, `reviewed_by/at`, `voided_at`;
- unique/idempotency key dan index period/employee/status.

Buat `hr_payroll_adjustment_events` untuk riwayat immutable: adjustment, action, actor,
  from/to status, before/after payload yang dimasking, reason, correlation id, timestamp.
Password, token, foto mentah, dan nominal sensitif tidak boleh masuk payload audit yang
tidak berhak melihatnya.

## Langkah implementasi

1. Audit kolom/index/FK aktual sebelum migration.
2. Tambahkan kolom dengan pengecekan idempotent dan backfill legacy tanpa menebak status.
3. Tambahkan constraint nominal/menit, FK restrict, dan index yang dibutuhkan query review.
4. Tambahkan event table dan permission adjustment secara idempotent.
5. Sediakan down hanya untuk struktur yang dibuat migration; jangan menghapus transaksi.

Jangan memakai ENUM bila status bisnis masih berkembang; gunakan VARCHAR tervalidasi service.
Semua write berada dalam transaksi dan memakai optimistic version. Evidence hanya berupa
referensi file/nomor dokumen berizin, bukan file bebas di web root.

## Implementasi 22B saat ini

Migration `20260907010000_hr_payroll_adjustment_ledger.php` memperluas tabel legacy secara
additive, melakukan backfill hanya pada referensi exact, menambah FK/index/idempotency,
event history immutable, dan permission adjustment. Rollback tidak menghapus tabel atau row
legacy dan berhenti jika ledger/event baru sudah berisi data.

`PayrollAdjustmentRepository` dan `PayrollAdjustmentService` menyediakan create/review,
validasi employee dan period, evidence/source reference, component aktif, nominal bertanda,
self-approval guard, status lock, duplicate guard, optimistic version, dan payload event
yang tidak menyimpan nominal mentah.

Status handoff: **PARTIAL**. Unit/service dan contract test lulus. Migration `up/down/up`
lulus pada `testing_db` disposable yang sudah memuat baseline legacy; row legacy tetap ada,
struktur adjustment/workflow/finalization terpasang, dan rollback hanya menghapus struktur
baru. Backup dibuat di luar repository sebelum pengujian. Baseline dari database kosong tetap
di luar scope karena aplikasi memakai schema legacy yang harus diprovisikan lebih dahulu;
jangan menjalankan migration ini langsung pada database aplikasi tanpa backup dan UAT.

Database disposable `testing_db` dipakai setelah backup di luar repository
`D:\Temp\kjppt-22-db-backups\testing_db-before-rencana22-20260909.sql`; putaran
`up/down/up` tidak menyentuh database aplikasi.

## Handoff 22B

- task: `22B`
- status: `PARTIAL` - implementasi ledger selesai; `testing_db` disposable `up/down/up` PASS dan CRUD/UAT core tiga role sudah terbukti; aplikasi/production dan business sign-off tetap pending.
- files_changed: `db/migrations/20260907010000_hr_payroll_adjustment_ledger.php`, `app/HRD/Modules/Payroll/Repositories/PayrollAdjustmentRepository.php`, `app/HRD/Modules/Payroll/Services/PayrollAdjustmentService.php`, `development/tests/HRD/Payroll/PayrollAdjustmentServiceTest.php`, `development/tests/Migration/PayrollAdjustmentMigrationContractTest.php`, `development/Rencana/22B-LEDGER-ADJUSTMENT-DAN-MIGRATION.md`
- schema/routes/permissions: kolom ledger dan event table additive; permission `hrd.payroll.adjustment.view/create/review` dan `hrd.payroll.approve`; tidak ada route/view.
- tests: non-database `239 tests, 5032 assertions, 8 skipped`, PASS; Access+Payroll+Workflow dengan `KJPPT_TEST_DB_NAME=testing_db` `90 tests, 2990 assertions, 1 skipped`, PASS; integration DB `9 tests, 336 assertions`, PASS; migration `up/down/up`, PHP lint, dan `git diff --check` PASS.
- graphify: query 22B, path check, dan `graphify update .` PASS.
- browser: tidak diperlukan pada migration/service scope; UI belum dimiliki tahap ini.
- risiko: database aplikasi belum menjadi target UAT; nominal/taxable/BPJS dan business sign-off tetap belum disahkan untuk production.
- next: lakukan business sign-off dan UAT target database melalui runbook backup/rollback; pertahankan finalization disabled.
- agy: not used - temporary direct-execution policy.

## Kegagalan dan verifikasi

Tolak payroll tidak ditemukan, employee tidak cocok, adjustment setelah locked, nominal
tidak valid, duplicate idempotency key, dan actor tanpa permission. Uji `up/down/up` pada
database disposable/local dengan backup, FK, rollback, dan data legacy.

`owned_paths`: migration baru `20260907*` atau prefix yang disetujui, repository/service
ledger, test migration/service, dan kontrak 22B. Forbidden: view, Link.php, source
attendance, `.env`, dan data production.

Handoff: nama migration, before/after schema, legacy mapping, test, risiko FK, dan query
Graphify/update. `agy: not used — temporary direct-execution policy`.
