# Lembur

> Status: **vertical slice revisi client + controlled fixture UAT (13 Agustus 2026)**. Rule versioned, evidence dari absensi,
> pengajuan ESS, kalkulator immutable preview, workflow submission, pembatalan pending,
> endpoint, dan UI tersedia. Sinkronisasi keputusan approval ke amount final/payroll lock,
> admin rule UI, PDF, serta DTO Payroll masih menjadi pekerjaan lanjutan.
>
> Revisi client 10 Agustus 2026 terdokumentasi di `development/Rencana/Revisi-Dinas-Lembur.md`.
> Prioritas berikutnya: lembur hanya bisa diajukan jika ada perintah lembur resmi
> dari manajemen, workflow final mengikuti Manajemen/Manager -> Bendahara -> Ketua KJPPT,
> Rekap Lembur menghasilkan SPKL, Monitoring menampilkan posisi approval, dan limit
> 60 jam/bulan harus bisa diubah Admin. Smoke test Admin desktop/mobile juga sudah lulus;
> pengujian karyawan dan approval end-to-end dengan fixture kini lulus; payroll posting, PDF final,
> dan UAT operator masih pending.

`depends_on: [05-APPROVAL-AUDIT-DAN-NOTIFIKASI, 07-ABSENSI-DAN-JADWAL-KERJA]`

## Hasil akhir

Karyawan dapat mengajukan lembur berdasarkan rencana dan/atau bukti absensi. Lembur baru bernilai payroll setelah workflow Manager → Bendahara → Admin Payroll selesai.

## Graphify dan konteks

```powershell
graphify query "attendance candidate overtime approval payroll contracts upload PDF print patterns" --budget 3000
graphify path "Controller" ".exportXKSX()"
```

Baca contract kandidat lembur Attendance, Workflow API, employee assignment, pola cetak, dan `development/ref/lembur.pdf` sebagai referensi visual. Jangan mengarang teks/gambar yang tidak terbaca dari PDF.

## Ownership

`owned_paths`:

- `app/HRD/Modules/Overtime/**`
- `views/Pages/HRD/Overtime/**`
- `development/tests/HRD/Overtime/**`
- migration `20260810070000`–`20260810079999`

`forbidden_paths`: modul Attendance/Workflow/Payroll, PDF referensi, route/layout pusat.

## Schema dan status

- `hr_overtime_requests`: request_number unik, employee_id, work_date, planned_start/end, actual_minutes nullable, reason, project, attendance_id nullable, status, approval_request_id, calculation_rule_id nullable, submitted/approved/cancelled timestamps.
- `hr_overtime_rules`: code, name, base_component policy, divisor default 173, rounding_minutes, minimum/maximum minutes nullable, effective_from/until, active.
- `hr_overtime_calculations`: overtime_id, rule snapshot JSON aman, eligible_minutes, base_amount, multiplier detail, amount, calculated_at, calculation_version; immutable setelah approved.

Status: `draft`, `submitted`, `in_approval`, `approved`, `rejected`, `returned`, `cancelled`, `payroll_locked`. Semua transisi melalui `OvertimeTransitionService`.

## Aturan bisnis

- Kandidat dari Attendance adalah bukti, bukan persetujuan atau nilai final.
- Actual minutes dibatasi bukti check-in/out dan kebijakan; perbedaan dengan rencana ditampilkan ke approver.
- Formula dasar awal mengikuti brief: `(gaji pokok + tunjangan tetap) / 173`, tetapi divisor, komponen, multiplier, pembulatan, dan periode efektif wajib configurable.
- Jangan menduplikasi nilai salary component hidup. Saat approved, calculation menyimpan snapshot input/rule agar hasil historis tidak berubah.
- Perubahan setelah approved dilakukan dengan return/cancel/re-submit atau adjustment Payroll, bukan edit diam-diam.

## Endpoint, UI, dan dokumen

- ESS draft/submit/history/cancel; approver melihat planned vs actual vs attendance evidence; admin mengelola rule.
- Permission: `hrd.overtime.self`, `hrd.overtime.view`, `hrd.overtime.manage`, `hrd.overtime.rule.manage`, `hrd.overtime.payroll`.
- Form berisi nomor, tanggal, jam mulai/selesai, total, alasan, project, dan status approval.
- Cetak/PDF menampilkan identitas, bukti waktu, timeline approval, serta tanda tangan/identitas approver yang tersedia. Visual mengikuti semangat referensi, bukan pixel-perfect tanpa spesifikasi terbaca.
- Route memakai prefix `HRD-Overtime-*`. Event: `hr.overtime.submitted`, `hr.overtime.approved`, `hr.overtime.rejected`, `hr.overtime.cancelled`, dan `hr.overtime.payroll_locked`.

## Langkah implementasi

1. Buat migration rule/request/calculation dan state transition test.
2. Implementasikan resolver bukti Attendance serta calculator rule versioned.
3. Hubungkan submit/decision ke Workflow tanpa mengubah tabel Workflow/Attendance.
4. Buat contract payroll eligible yang idempotent dan tidak mengekspos draft.
5. Tambahkan manifest, form, approval comparison, history, dan dokumen cetak.

## Kegagalan dan keamanan

- Tolak overlap, duration negatif/melebihi kebijakan, employee nonaktif, bukti attendance milik orang lain, dan submit ganda.
- Approver tidak boleh mengubah jam/alasan; return ke requester bila koreksi perlu.
- Nilai rupiah hanya terlihat oleh permission payroll/HR terkait.
- Approved overtime tidak dapat hard-delete dan tidak boleh masuk payroll dua kali.

## Acceptance criteria

- Bukti 20 menit setelah jam normal tampil sebagai kandidat tetapi bernilai nol sebelum approval.
- Workflow berurutan wajib selesai sebelum status approved/payroll eligible.
- Rule effective date dan snapshot menjaga hasil lama saat rule baru dibuat.
- Retry submit/decision tidak menggandakan request/calculation/notifikasi.
- Test meliputi tanpa attendance, actual berbeda, overlap, reject/return/cancel, dan payroll lock.

## Verifikasi dan handoff

Jalankan migration `up/down/up`, unit test calculation dengan fixture policy, transition/endpoint test, lint, dan `graphify update .`. Handoff memberikan DTO `ApprovedOvertimeForPayroll` dan daftar detail visual yang masih perlu konfirmasi UAT dari `lembur.pdf`.

Catatan verifikasi 11 Agustus 2026: migration development untuk workflow limit, perintah lembur,
dokumen perjalanan, dan reimbursement manual telah diterapkan. Smoke test browser Admin pada
`HRD-Overtime-Recap` menghasilkan HTML lengkap dengan navigasi; mobile 390px memiliki `scrollWidth`
390px. Test terfokus HRD lulus 20 test/269 assertion. Pengajuan karyawan, approval aktual, dan
payroll adapter tetap pending karena belum ada fixture transaksi yang aman untuk test.

## Implementasi sinkronisasi approval

Sejak hardening 9 Agustus 2026, langkah workflow terakhir mengubah lembur menjadi
`approved`, `rejected`, atau `returned` secara transaksional dan mengisi `approved_at` hanya
untuk approval final. Perhitungan nominal final, snapshot gaji, payroll lock, dan DTO payroll
belum selesai dan tidak boleh dianggap aktif hanya karena status sudah approved.

Catatan UAT terkontrol 13 Agustus 2026:

- Fixture lokal `UAT-OT-20260820` menyediakan perintah lembur resmi dan bukti absensi 120 menit.
- Pengajuan karyawan berhasil masuk `in_approval`, lalu disetujui berurutan oleh Manager,
  Bendahara, dan Ketua KJPPT hingga status lembur menjadi `approved`.
- Approval final awal menghasilkan HTTP 500 karena handler membaca tabel legacy `hr_salaries`.
  Perbaikan memakai `hr_employees.base_salary` dan `hr_employees.fixed_allowance`; jalur final
  kini lulus dan nominal tetap `0.00` karena fixture belum memiliki kompensasi payroll.
- Data fixture dipertahankan di development untuk traceability. Payroll posting/lock, PDF final,
  dan UAT operator masih menjadi pekerjaan lanjutan.
