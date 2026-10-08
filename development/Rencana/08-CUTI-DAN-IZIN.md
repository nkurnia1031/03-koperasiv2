# Cuti dan Izin

> Status: **vertical slice ESS diperluas + controlled fixture UAT (13 Agustus 2026)**. Jenis cuti, policy, saldo/reservasi,
> kalkulasi hari kerja, preview, pengajuan/pembatalan, izin terlambat/pulang cepat/tidak masuk,
> lampiran, endpoint, dan workflow Manager tersedia. Scope admin, koreksi/resubmit, event kalender,
> dan submit/approval pada fixture lokal sudah tersedia. Upload nyata, koreksi/resubmit,
> event kalender, serta UAT operator masih menjadi pekerjaan lanjutan.

`depends_on: [04-MASTER-KARYAWAN-DAN-ORGANISASI, 05-APPROVAL-AUDIT-DAN-NOTIFIKASI]`

## Hasil akhir

Karyawan dapat mengajukan cuti atau izin dengan saldo, lampiran, dan approval yang jelas. Kalender absensi memperoleh status yang benar tanpa menyalin data atau menghapus histori.

## Graphify dan konteks

```powershell
graphify query "views Pages Cuti form pegawai approval pola tanggal upload dan status" --budget 3000
graphify explain "Cuti/Form.blade.php"
```

Baca view Cuti lama hanya sebagai referensi, contract employee/assignment, workflow, upload, dan attendance status interface. Bila view lama tidak memiliki controller aktif, jangan menghidupkannya kembali.

## Ownership

`owned_paths`:

- `app/HRD/Modules/Leave/**`
- `views/Pages/HRD/Leave/**`
- `development/tests/HRD/Leave/**`
- `upload/hrd/leave/.gitignore` bila diperlukan
- migration `20260810060000`–`20260810069999`

`forbidden_paths`: `views/Pages/Cuti/**`, modul Attendance/Workflow, route/layout pusat.

## Schema

- `hr_leave_types`: code, name, category (`annual`,`maternity`,`marriage`,`sick`,`important`,`unpaid`), default_days, requires_attachment, deducts_balance, active/deleted_at.
- `hr_leave_policies`: leave_type_id, employment type/grade nullable, entitlement_days, carry_limit, effective_from/until.
- `hr_leave_balances`: employee_id, leave_type_id, year, opening, earned, used, adjusted, version; unik per kombinasi.
- `hr_leave_requests`: employee_id, type_id, start/end, requested_days, reason, attachment_path, status, approval_request_id, submitted/cancelled timestamps.
- `hr_leave_days`: request_id, date, portion (`full`,`half_am`,`half_pm`), minutes, unique request/date/portion.
- `hr_permission_requests`: employee_id, kind (`late`,`early_leave`,`absent`), date, start/end nullable, reason, attachment, status, approval_request_id.
- `hr_leave_adjustments`: balance_id, amount signed, reason, actor_id, created_at; immutable.

## Aturan bisnis

- Kalkulasi hari hanya menghitung hari kerja assignment dan mengecualikan holiday; gunakan service kalender MasterData.
- Saldo direservasi saat submit untuk mencegah overbooking, menjadi used setelah approved, dan dilepas jika rejected/cancelled.
- Jatah awal tahunan default 12 hari kerja hanya seed/config awal, bukan constant.
- Request overlap untuk employee yang sama ditolak.
- Approved leave/permission mempublikasikan event/query status untuk Attendance; jangan menulis tabel attendance langsung.

## Endpoint, UI, permission

- ESS list/detail/create/cancel; admin balance/type/policy/adjustment; calendar team sesuai scope.
- Permission: `hrd.leave.self`, `hrd.leave.view`, `hrd.leave.manage`, `hrd.leave.balance.adjust`, `hrd.permission.self`, `hrd.permission.manage`.
- Form langsung menampilkan jumlah hari terhitung, saldo sebelum/sesudah, syarat lampiran, approver, dan error dekat input.
- Route memakai prefix `HRD-Leave-*` dan `HRD-Permission-*`. Event: `hr.leave.submitted`, `hr.leave.approved`, `hr.leave.rejected`, `hr.leave.cancelled`, serta `hr.permission.approved`; payload hari/status dipakai Attendance dan Payroll.

## Langkah implementasi

1. Buat migration type/policy/balance lebih dahulu, kemudian request/day/adjustment.
2. Implementasikan workday calculator dan reservation ledger dengan optimistic lock.
3. Hubungkan submit/decision/cancel ke Workflow dan event status Attendance.
4. Buat policy scope/lampiran serta endpoint self/admin.
5. Tambahkan manifest, form/timeline/calendar, kemudian concurrency dan mobile test.

## Kegagalan dan keamanan

- Tolak saldo kurang, tanggal terbalik, overlap, employee nonaktif, type/policy expired, attachment invalid, cancel setelah payroll lock tanpa koreksi resmi.
- Gunakan optimistic lock/version saat reservasi saldo.
- Sakit/attachment medis hanya dapat dilihat employee, HR berizin, dan approver terkait.
- Jangan hard-delete request, balance adjustment, atau keputusan.

## Acceptance criteria

- Annual leave melewati weekend/holiday menghitung hari kerja benar.
- Dua submit bersamaan tidak membuat saldo negatif.
- Rejected/cancelled mengembalikan reservation tepat satu kali.
- Izin terlambat/pulang cepat/tidak masuk tersedia bagi Attendance.
- Test meliputi half-day, unpaid leave, attachment, overlap, policy effective date, dan permission scope.

## Verifikasi dan handoff

Jalankan migration `up/down/up`, calculator/concurrency/endpoint test, lint, dan `graphify update .`. Handoff mencantumkan status event untuk Attendance/Payroll serta data kebijakan yang harus dikonfirmasi pada UAT.

## Implementasi sinkronisasi approval

Sejak hardening 9 Agustus 2026, keputusan final workflow memperbarui status cuti dalam transaksi
yang sama. Approved memindahkan saldo dari `reserved` ke `used`; rejected/returned melepaskan
reservasi. Jenis yang tidak memotong saldo tidak lagi membuat reservasi. Pada 12 Agustus 2026
flow izin dan attachment sudah tersambung ke `LeaveService`, workflow `permission`, dan UI ESS;
koreksi/resubmit setelah returned serta integrasi kalender Attendance masih tersisa.
