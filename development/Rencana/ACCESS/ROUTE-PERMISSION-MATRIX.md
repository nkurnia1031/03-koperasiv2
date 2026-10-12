# Matriks Route dan Permission (Audit 16A)

> Artefak read-only. File ini menggambarkan registry saat audit dan tidak mengubah authorization runtime.

## Ringkasan

- Route aktif: **376** (`183` legacy, `190` HRD migrated, `3` blocked).
- Route publik yang diakui: **10**.
- Route berisiko critical: **13**.
- Legacy tanpa `akses`/`akses=null`: **12**; legacy dengan `akses=[]`: **1**.
- Response manifest `file` ditampilkan sebagai `download` agar kontrak katalog konsisten.

## Temuan yang wajib ditangani 16B-16F

1. `akses=null` hanya boleh tersisa pada login, OTP, reset password, pendaftaran, logout, dan resource publik yang disetujui. `Master-Anggota-CRUD` dan `Layout` ditandai `blocked`.
2. Method legacy diinferensikan dari nama route karena registry lama tidak memiliki kontrak method/response eksplisit. Jangan gunakan inferensi ini sebagai authorization final.
3. Permission legacy pada matriks adalah kandidat `coop.<domain>.<action>`, bukan seed final. 16B harus memusatkan keputusan pada gate permission dan membership boundary.
4. Hard delete, migration web, export data sensitif, payroll final, impersonation, role management, dan audit log harus memakai permission khusus serta logging perubahan.
5. Menu yang tidak ditemukan dalam scan sidebar dicatat sebagai endpoint-only; endpoint tersebut tidak boleh dianggap aman hanya karena tidak terlihat di UI.
6. Batas keanggotaan: akun dengan `noAnggota IS NOT NULL` tidak boleh dibuat/diaktifkan sebagai karyawan HRIS.

## Matriks

| Route | Alias | Controller/handler | Method | Response | Workspace | Rollout group | Permission | Capability | Risiko | Menu | Status |
|---|---|---|---|---|---|---|---|---|---|---|---|
| Access-Account-Roles |  | app\HRD\Modules\Access\Controllers\AccessController@AccountRoles | POST, DELETE | json | hrd |  | access.assignment.manage | view (view) | low |  | migrated |
| Access-Audit-Api |  | app\HRD\Modules\Access\Controllers\AccessController@AuditApi | GET | json | hrd |  | access.audit.view | view (view) | low |  | migrated |
| Access-Permission-Api |  | app\HRD\Modules\Access\Controllers\AccessController@PermissionApi | GET | json | hrd |  | access.permission.view | view (view) | low |  | migrated |
| Access-Role |  | app\HRD\Modules\Access\Controllers\AccessController@Index | GET | html | hrd |  | access.role.view | view (view) | low | access: Role & Akses | migrated |
| Access-Role-Api |  | app\HRD\Modules\Access\Controllers\AccessController@RoleApi | GET | json | hrd |  | access.role.view | view (view) | low |  | migrated |
| Access-Role-Archive |  | app\HRD\Modules\Access\Controllers\AccessController@ArchiveRole | POST | json | hrd |  | access.role.manage | view (view) | low |  | migrated |
| Access-Role-CRUD |  | app\HRD\Modules\Access\Controllers\AccessController@RoleCrud | POST | json | hrd |  | access.role.manage | update (create, update, delete) | low |  | migrated |
| Access-Role-Permissions |  | app\HRD\Modules\Access\Controllers\AccessController@RolePermissions | POST | json | hrd |  | access.role.manage | view (view) | low |  | migrated |
| Access-Role-Restore |  | app\HRD\Modules\Access\Controllers\AccessController@RestoreRole | POST | json | hrd |  | access.role.manage | restore (restore) | low |  | migrated |
| AgendaSuratKeluar |  | app\SuratKeluarController@index | GET | html | cooperative | correspondence | coop.correspondence.view | view (view) | low | Admin.blade.php | legacy |
| AgendaSuratKeluar-CRUD |  | app\SuratKeluarController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | correspondence | coop.correspondence.manage | update (create, update, delete) | low |  | legacy |
| AgendaSuratKeluar-Cetak |  | app\SuratKeluarController@indexApi | GET | download | cooperative | correspondence | coop.correspondence.export | export (export) | medium |  | legacy |
| AgendaSuratKeluar-XLSX |  | app\SuratKeluarController@indexApi | GET | download | cooperative | correspondence | coop.correspondence.export | export (export) | medium |  | legacy |
| AgendaSuratKeluarApi |  | app\SuratKeluarController@indexApi | GET | json | cooperative | correspondence | coop.correspondence.view | view (view) | low |  | legacy |
| AgendaSuratMasuk |  | app\SuratMasukController@index | GET | html | cooperative | correspondence | coop.correspondence.view | view (view) | low | Admin.blade.php | legacy |
| AgendaSuratMasuk-CRUD |  | app\SuratMasukController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | correspondence | coop.correspondence.manage | update (create, update, delete) | low |  | legacy |
| AgendaSuratMasuk-Cetak |  | app\SuratMasukController@indexApi | GET | download | cooperative | correspondence | coop.correspondence.export | export (export) | medium |  | legacy |
| AgendaSuratMasuk-XLSX |  | app\SuratMasukController@indexApi | GET | download | cooperative | correspondence | coop.correspondence.export | export (export) | medium |  | legacy |
| AgendaSuratMasukApi |  | app\SuratMasukController@indexApi | GET | json | cooperative | correspondence | coop.correspondence.view | view (view) | low |  | legacy |
| Anggota |  | app\AnggotaController@index | GET | html | cooperative | members | coop.member.view | view (view) | medium | Admin.blade.php, Anggota.blade.php, MobileCooperative.blade.php | legacy |
| Anggota-Api |  | app\AnggotaController@indexApi | GET | json | cooperative | members | coop.member.view | view (view) | medium |  | legacy |
| Anggota-CRUD |  | app\AnggotaController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | members | coop.member.manage | update (create, update, delete) | medium |  | legacy |
| Anggota-Cetak |  | app\AnggotaController@indexApi | GET | download | cooperative | members | coop.member.export | export (export) | medium |  | legacy |
| Anggota-XLSX |  | app\AnggotaController@indexApi | GET | download | cooperative | members | coop.member.export | export (export) | medium |  | legacy |
| AnjuranPejabatKoperasi |  | app\AnjuranPejabatKoperasiController@index | GET | html | cooperative | governance | coop.governance.view | view (view) | low | Admin.blade.php | legacy |
| AnjuranPejabatKoperasi-Api |  | app\AnjuranPejabatKoperasiController@indexApi | GET | json | cooperative | governance | coop.governance.view | view (view) | low |  | legacy |
| AnjuranPejabatKoperasi-CRUD |  | app\AnjuranPejabatKoperasiController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | governance | coop.governance.manage | update (create, update, delete) | low |  | legacy |
| AnjuranPejabatKoperasi-Cetak |  | app\AnjuranPejabatKoperasiController@indexApi | GET | download | cooperative | governance | coop.governance.export | export (export) | medium |  | legacy |
| AnjuranPejabatKoperasi-XLSX |  | app\AnjuranPejabatKoperasiController@indexApi | GET | download | cooperative | governance | coop.governance.export | export (export) | medium |  | legacy |
| AnjuranPejabatLain |  | app\Master@Coming | GET | html | cooperative | governance | coop.governance.view | view (view) | low |  | legacy |
| AnjuranPenjabatPemerintahLainnya |  | app\AnjuranPenjabatPemerintahLainnyaController@index | GET | html | cooperative | governance | coop.governance.view | view (view) | low | Admin.blade.php | legacy |
| AnjuranPenjabatPemerintahLainnya-Api |  | app\AnjuranPenjabatPemerintahLainnyaController@indexApi | GET | json | cooperative | governance | coop.governance.view | view (view) | low |  | legacy |
| AnjuranPenjabatPemerintahLainnya-CRUD |  | app\AnjuranPenjabatPemerintahLainnyaController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | governance | coop.governance.manage | update (create, update, delete) | low |  | legacy |
| AnjuranPenjabatPemerintahLainnya-Cetak |  | app\AnjuranPenjabatPemerintahLainnyaController@indexApi | GET | download | cooperative | governance | coop.governance.export | export (export) | medium |  | legacy |
| AnjuranPenjabatPemerintahLainnya-XLSX |  | app\AnjuranPenjabatPemerintahLainnyaController@indexApi | GET | download | cooperative | governance | coop.governance.export | export (export) | medium |  | legacy |
| Beranda |  | app\Anggota@Beranda | GET | html | cooperative | profile | coop.member.view | view (view) | medium | Admin.blade.php, Anggota.blade.php, HRD.blade.php, MobileCooperative.blade.php | legacy |
| BerhasilDaftar |  | app\Master@BerhasilDaftar | GET | html | public | system | auth: public | view (view) | low |  | legacy |
| BukuTamu |  | app\BukuTamuController@index | GET | html | cooperative | guestbook | coop.guestbook.view | view (view) | low | Admin.blade.php | legacy |
| BukuTamu-Api |  | app\BukuTamuController@indexApi | GET | json | cooperative | guestbook | coop.guestbook.view | view (view) | low |  | legacy |
| BukuTamu-CRUD |  | app\BukuTamuController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | guestbook | coop.guestbook.manage | update (create, update, delete) | low |  | legacy |
| BukuTamu-Cetak |  | app\BukuTamuController@indexApi | GET | download | cooperative | guestbook | coop.guestbook.export | export (export) | medium |  | legacy |
| BukuTamu-XLSX |  | app\BukuTamuController@indexApi | GET | download | cooperative | guestbook | coop.guestbook.export | export (export) | medium |  | legacy |
| CatatanKejadianPenting |  | app\CatatanKejadianPentingController@index | GET | html | cooperative | governance | coop.governance.view | view (view) | low | Admin.blade.php | legacy |
| CatatanKejadianPenting-Api |  | app\CatatanKejadianPentingController@indexApi | GET | json | cooperative | governance | coop.governance.view | view (view) | low |  | legacy |
| CatatanKejadianPenting-CRUD |  | app\CatatanKejadianPentingController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | governance | coop.governance.manage | update (create, update, delete) | low |  | legacy |
| CatatanKejadianPenting-Cetak |  | app\CatatanKejadianPentingController@indexApi | GET | download | cooperative | governance | coop.governance.export | export (export) | medium |  | legacy |
| CatatanKejadianPenting-XLSX |  | app\CatatanKejadianPentingController@indexApi | GET | download | cooperative | governance | coop.governance.export | export (export) | medium |  | legacy |
| CatatanPengawas |  | app\CatatanPengawasController@index | GET | html | cooperative | governance | coop.governance.view | view (view) | low | Admin.blade.php | legacy |
| CatatanPengawas-Api |  | app\CatatanPengawasController@indexApi | GET | json | cooperative | governance | coop.governance.view | view (view) | low |  | legacy |
| CatatanPengawas-CRUD |  | app\CatatanPengawasController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | governance | coop.governance.manage | update (create, update, delete) | low |  | legacy |
| CatatanPengawas-Cetak |  | app\CatatanPengawasController@indexApi | GET | download | cooperative | governance | coop.governance.export | export (export) | medium |  | legacy |
| CatatanPengawas-XLSX |  | app\CatatanPengawasController@indexApi | GET | download | cooperative | governance | coop.governance.export | export (export) | medium |  | legacy |
| Cetak-Kartu |  | app\Anggota@CetakAll | GET | download | cooperative | members | coop.member.export | export (export) | medium |  | legacy |
| Daftar |  | app\Master@Daftar | GET | html | public | system | auth: public | view (view) | low | Admin.blade.php, MobileCooperative.blade.php, tamu.blade.php | legacy |
| Dashboard |  | app\Master@Dashboard | GET | html | cooperative | profile | coop.member_self.view | view (view) | low | Admin.blade.php, Anggota.blade.php, HRD.blade.php, tamu.blade.php | legacy |
| ExitManajemen |  | app\Master@Coming | GET | html | cooperative | system | coop.system.view | view (view) | low |  | legacy |
| HRD-Absensi |  | app\HRD\Modules\Attendance\Controllers\AttendanceController@Index | GET | html | hrd |  | hrd.attendance.self | view (view) | low | attendance: Absensi | migrated |
| HRD-Absensi-Api |  | app\HRD\Modules\Attendance\Controllers\AttendanceController@StatusApi | GET | json | hrd |  | hrd.attendance.self | view (view) | low |  | migrated |
| HRD-Absensi-CheckIn |  | app\HRD\Modules\Attendance\Controllers\AttendanceController@checkIn | POST | json | hrd |  | hrd.attendance.self | view (view) | low |  | migrated |
| HRD-Absensi-CheckOut |  | app\HRD\Modules\Attendance\Controllers\AttendanceController@checkOut | POST | json | hrd |  | hrd.attendance.self | view (view) | low |  | migrated |
| HRD-Absensi-Location-Check |  | app\HRD\Modules\Attendance\Controllers\AttendanceController@ValidateLocation | POST | json | hrd |  | hrd.attendance.self | view (view) | low |  | migrated |
| HRD-Absensi-Management |  | app\HRD\Modules\Attendance\Controllers\AttendanceController@Management | GET | html | hrd |  | hrd.attendance.view | view (view) | low | attendance: Manajemen Absensi | migrated |
| HRD-Absensi-Management-Api |  | app\HRD\Modules\Attendance\Controllers\AttendanceController@ManagementApi | GET | json | hrd |  | hrd.attendance.view | view (view) | low |  | migrated |
| HRD-Absensi-Management-Bulk-Validity |  | app\HRD\Modules\Attendance\Controllers\AttendanceController@BulkValidity | POST | json | hrd |  | hrd.attendance.manage | view (view) | low |  | migrated |
| HRD-Absensi-Management-Geofence |  | app\HRD\Modules\Attendance\Controllers\AttendanceController@SaveGeofenceSetting | POST | json | hrd |  | hrd.attendance.manage | view (view) | low |  | migrated |
| HRD-Absensi-Management-Invalidate |  | app\HRD\Modules\Attendance\Controllers\AttendanceController@Invalidate | POST | json | hrd |  | hrd.attendance.manage | view (view) | low |  | migrated |
| HRD-Absensi-Management-Location |  | app\HRD\Modules\Attendance\Controllers\AttendanceController@SaveLocation | POST | json | hrd |  | hrd.attendance.manage | view (view) | low |  | migrated |
| HRD-Absensi-Management-Photo |  | app\HRD\Modules\Attendance\Controllers\AttendanceController@Proof | GET | download | hrd |  | hrd.attendance.view | export (export) | medium |  | migrated |
| HRD-Absensi-Management-Restore |  | app\HRD\Modules\Attendance\Controllers\AttendanceController@Restore | POST | json | hrd |  | hrd.attendance.manage | restore (restore) | low |  | migrated |
| HRD-Absensi-QR |  | app\HRD\Modules\Attendance\Controllers\AttendanceController@QrPage | GET | html | hrd |  | hrd.attendance.manage | view (view) | low |  | migrated |
| HRD-Approval |  | app\HRD\Modules\Workflow\Controllers\WorkflowController@Index | GET | html | hrd |  | hrd.approval.inbox | approve (approve) | high | workflow: Approval | migrated |
| HRD-Approval-Api |  | app\HRD\Modules\Workflow\Controllers\WorkflowController@InboxApi | GET | json | hrd |  | hrd.approval.inbox | approve (approve) | high |  | migrated |
| HRD-Approval-Decide |  | app\HRD\Modules\Workflow\Controllers\WorkflowController@decide | POST | json | hrd |  | hrd.approval.decide | approve (approve) | high |  | migrated |
| HRD-Approval-Detail-Api |  | app\HRD\Modules\Workflow\Controllers\WorkflowController@DetailApi | GET | json | hrd |  | hrd.approval.inbox | approve (approve) | high |  | migrated |
| HRD-Approval-Submit |  | app\HRD\Modules\Workflow\Controllers\WorkflowController@submit | POST | json | hrd |  | hrd.approval.decide | approve (approve) | high |  | migrated |
| HRD-BusinessTrip |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripController@Index | GET | html | hrd |  | hrd.trip.self | view (view) | low | business-trip: Perjalanan Dinas | migrated |
| HRD-BusinessTrip-Api |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripController@StatusApi | GET | json | hrd |  | hrd.trip.self | view (view) | low |  | migrated |
| HRD-BusinessTrip-Bulk-Approval |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@BulkApproval | POST | json | hrd |  | hrd.trip.approve | approve (approve) | high |  | migrated |
| HRD-BusinessTrip-Cancel |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripController@Cancel | POST | json | hrd |  | hrd.trip.self | update (update) | low |  | migrated |
| HRD-BusinessTrip-ClaimCosts |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@SaveClaimCosts | POST | json | hrd |  | hrd.trip.expense.manage | view (view) | low |  | migrated |
| HRD-BusinessTrip-Comment |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@Comment | POST | json | hrd |  | hrd.trip.comment | view (view) | low |  | migrated |
| HRD-BusinessTrip-Default-Expense-Api |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@DefaultExpenseApi | GET | json | hrd |  | hrd.trip.review | view (view) | low |  | migrated |
| HRD-BusinessTrip-Default-Expense-Archive |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@ArchiveDefaultExpense | POST | json | hrd |  | hrd.trip.expense.manage | view (view) | low |  | migrated |
| HRD-BusinessTrip-Default-Expense-Save |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@SaveDefaultExpense | POST | json | hrd |  | hrd.trip.expense.manage | update (update) | low |  | migrated |
| HRD-BusinessTrip-Default-Expense-Toggle |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@ToggleDefaultExpense | POST | json | hrd |  | hrd.trip.expense.manage | view (view) | low |  | migrated |
| HRD-BusinessTrip-Detail |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripController@DetailPage | GET | html | hrd |  | hrd.trip.self | view (view) | low |  | migrated |
| HRD-BusinessTrip-Detail-Api |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@DetailApi | GET | json | hrd |  | hrd.trip.review | view (view) | low |  | migrated |
| HRD-BusinessTrip-Document-Download |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@DocumentDownload | GET | download | hrd |  | hrd.trip.self | export (export) | medium |  | migrated |
| HRD-BusinessTrip-Edit |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@EditTrip | POST | json | hrd |  | hrd.trip.review | view (view) | low |  | migrated |
| HRD-BusinessTrip-Expense-Edit |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@EditExpenses | POST | json | hrd |  | hrd.trip.review | view (view) | low |  | migrated |
| HRD-BusinessTrip-Itinerary-Save |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@SaveItinerary | POST | json | hrd |  | hrd.trip.review | update (update) | low |  | migrated |
| HRD-BusinessTrip-Management |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@Index | GET | html | hrd |  | hrd.trip.review | view (view) | low | business-trip: Management Dinas & Settlement | migrated |
| HRD-BusinessTrip-Management-Api |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@ManagementApi | GET | json | hrd |  | hrd.trip.review | view (view) | low |  | migrated |
| HRD-BusinessTrip-Management-Detail |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@DetailPage | GET | html | hrd |  | hrd.trip.review | view (view) | low |  | migrated |
| HRD-BusinessTrip-Management-Document-Download |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@ManagementDocumentDownload | GET | download | hrd |  | hrd.trip.review | export (export) | medium |  | migrated |
| HRD-BusinessTrip-Management-Settlement |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@SettlementPage | GET | html | hrd |  | hrd.trip.review | view (view) | low |  | migrated |
| HRD-BusinessTrip-PrintSettlement |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripController@PrintSettlement | GET | html | hrd |  | hrd.trip.self | export (export) | medium |  | migrated |
| HRD-BusinessTrip-PrintSppd |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripController@PrintSppd | GET | html | hrd |  | hrd.trip.self | export (export) | medium |  | migrated |
| HRD-BusinessTrip-Self-Comment |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@SelfComment | POST | json | hrd |  | hrd.trip.self | view (view) | low |  | migrated |
| HRD-BusinessTrip-Settlement |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripController@Settlement | POST | json | hrd |  | hrd.trip.self | view (view) | low |  | migrated |
| HRD-BusinessTrip-Settlement-Detail |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripController@SettlementPage | GET | html | hrd |  | hrd.trip.self | view (view) | low |  | migrated |
| HRD-BusinessTrip-Submit |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripController@Submit | POST | json | hrd |  | hrd.trip.self | update (update) | low |  | migrated |
| HRD-BusinessTrip-Verification |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@Index | GET | html | hrd |  | hrd.trip.review | view (view) | low |  | migrated |
| HRD-BusinessTrip-Verification-PrintSettlement |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripController@PrintSettlement | GET | html | hrd |  | hrd.trip.verify | export (export) | medium |  | migrated |
| HRD-BusinessTrip-Verification-PrintSppd |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripController@PrintSppd | GET | html | hrd |  | hrd.trip.verify | export (export) | medium |  | migrated |
| HRD-BusinessTrip-Verification-Verify |  | app\HRD\Modules\BusinessTrip\Controllers\BusinessTripVerificationController@Verify | POST | json | hrd |  | hrd.trip.approve | approve (approve) | high |  | migrated |
| HRD-Dashboard |  | app\HRD\Modules\Workspace\Controllers\WorkspaceController@Index | GET | html | hrd |  | hrd.workspace.access | view (view) | low | workspace: Dashboard HRD | migrated |
| HRD-ESS |  | app\HRD\Modules\ESS\Controllers\EssController@Index | GET | html | hrd |  | hrd.ess.self | view (view) | low | ess: Beranda Saya | migrated |
| HRD-ESS-Api |  | app\HRD\Modules\ESS\Controllers\EssController@StatusApi | GET | json | hrd |  | hrd.ess.self | view (view) | low |  | migrated |
| HRD-ESS-Document-Admin-Download |  | app\HRD\Modules\ESS\Controllers\EssController@ManagementDocumentDownload | GET | download | hrd |  | hrd.employee.manage | export (export) | medium |  | migrated |
| HRD-ESS-Document-Archive |  | app\HRD\Modules\ESS\Controllers\EssController@DocumentArchive | POST | json | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-ESS-Document-Download |  | app\HRD\Modules\ESS\Controllers\EssController@DocumentDownload | GET | download | hrd |  | hrd.ess.self | export (export) | medium |  | migrated |
| HRD-ESS-Document-Upload |  | app\HRD\Modules\ESS\Controllers\EssController@DocumentUpload | POST | json | hrd |  | hrd.employee.manage | create (create) | low |  | migrated |
| HRD-ESS-Documents-Admin |  | app\HRD\Modules\ESS\Controllers\EssController@DocumentsAdminPage | GET | html | hrd |  | hrd.employee.manage | view (view) | low | ess: Dokumen Karyawan | migrated |
| HRD-ESS-Downloads |  | app\HRD\Modules\ESS\Controllers\EssController@DownloadsPage | GET | html | hrd |  | hrd.ess.self | view (view) | low | ess: Unduhan Saya | migrated |
| HRD-ESS-Profile |  | app\HRD\Modules\ESS\Controllers\EssController@ProfilePage | GET | html | hrd |  | hrd.ess.self | view (view) | low | ess: Profil Saya | migrated |
| HRD-ESS-Profile-Update |  | app\HRD\Modules\ESS\Controllers\EssController@ProfileUpdate | POST | json | hrd |  | hrd.ess.self | update (update) | low |  | migrated |
| HRD-Guide |  | app\HRD\Modules\Guide\Controllers\GuideController@Index | GET | html | hrd |  | hrd.guide.view | view (view) | low | guide: Panduan | migrated |
| HRD-Guide-Detail |  | app\HRD\Modules\Guide\Controllers\GuideController@detail | GET | html | hrd |  | hrd.guide.view | view (view) | low |  | migrated |
| HRD-Identity-Employees |  | app\HRD\Modules\Identity\Controllers\IdentityController@Index | GET | html | hrd |  | hrd.employee.view | view (view) | low |  | migrated |
| HRD-Identity-Employees-Api |  | app\HRD\Modules\Identity\Controllers\IdentityController@IndexApi | GET | json | hrd |  | hrd.employee.view | view (view) | low |  | migrated |
| HRD-Identity-Link |  | app\HRD\Modules\Identity\Controllers\IdentityController@link | POST | json | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-Identity-Roles |  | app\HRD\Modules\Identity\Controllers\IdentityController@assignRole | POST | json | hrd |  | hrd.role.manage | view (view) | low |  | migrated |
| HRD-Identity-Roles-Revoke |  | app\HRD\Modules\Identity\Controllers\IdentityController@revokeRole | DELETE | json | hrd |  | hrd.role.manage | view (view) | low |  | migrated |
| HRD-Karyawan |  | app\HRD\Modules\Identity\Controllers\IdentityController@Index | GET | html | hrd |  | hrd.employee.view | view (view) | low | identity: Karyawan | migrated |
| HRD-Karyawan-Activate-Pending |  | app\HRD\Modules\Identity\Controllers\IdentityController@activatePending | POST | json | hrd |  | hrd.employee.manage | update (update) | low |  | migrated |
| HRD-Karyawan-Api |  | app\HRD\Modules\Identity\Controllers\IdentityController@IndexApi | GET | json | hrd |  | hrd.employee.view | view (view) | low |  | migrated |
| HRD-Karyawan-Archive |  | app\HRD\Modules\Identity\Controllers\IdentityController@archive | POST | json | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-Karyawan-Bulk-Status |  | app\HRD\Modules\Identity\Controllers\IdentityController@bulkStatus | POST | json | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-Karyawan-CRUD |  | app\HRD\Modules\Identity\Controllers\IdentityController@create | POST | json | hrd |  | hrd.employee.manage | update (create, update, delete) | low |  | migrated |
| HRD-Karyawan-Detail-Api |  | app\HRD\Modules\Identity\Controllers\IdentityController@DetailApi | GET | json | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-Karyawan-IDCard |  | app\HRD\Modules\Identity\Controllers\IdentityController@IdCard | GET | html | hrd |  | hrd.employee.view | view (view) | low |  | migrated |
| HRD-Karyawan-Komponen-Gaji |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@Index | GET | html | hrd |  | hrd.employee.manage | view (view) | low | payroll: Komponen Gaji | migrated |
| HRD-Karyawan-Komponen-Gaji-Api |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@IndexApi | GET | json | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-Karyawan-Komponen-Gaji-Options-Api |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@OptionsApi | GET | json | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-Karyawan-Login-As |  | app\HRD\Modules\Identity\Controllers\IdentityController@loginAs | POST | redirect | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-Karyawan-Options-Api |  | app\HRD\Modules\Identity\Controllers\IdentityController@OptionsApi | GET | json | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-Karyawan-Salary-Api |  | app\HRD\Modules\Payroll\Components\Assignment\Controllers\SalaryAssignmentController@EmployeeCompensationApi | GET | json | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-Karyawan-Salary-Archive |  | app\HRD\Modules\Payroll\Components\Assignment\Controllers\SalaryAssignmentController@ArchiveEmployeeCompensation | POST | json | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-Karyawan-Salary-CRUD |  | app\HRD\Modules\Payroll\Components\Assignment\Controllers\SalaryAssignmentController@SaveEmployeeCompensation | POST | json | hrd |  | hrd.employee.manage | update (create, update, delete) | low |  | migrated |
| HRD-Karyawan-Salary-Options-Api |  | app\HRD\Modules\Payroll\Components\Assignment\Controllers\SalaryAssignmentController@EmployeeOptionsApi | GET | json | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-Karyawan-Salary-Overview-Api |  | app\HRD\Modules\Payroll\Components\Assignment\Controllers\SalaryAssignmentController@EmployeeOverviewApi | GET | json | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-Karyawan-Separate |  | app\HRD\Modules\Identity\Controllers\IdentityController@separate | POST | json | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-Karyawan-Stop-Impersonation |  | app\HRD\Modules\Workspace\Controllers\WorkspaceController@stopImpersonation | POST | redirect | hrd |  | hrd.workspace.access | view (view) | low |  | migrated |
| HRD-Karyawan-Update |  | app\HRD\Modules\Identity\Controllers\IdentityController@update | POST | json | hrd |  | hrd.employee.manage | update (update) | low |  | migrated |
| HRD-Leave |  | app\HRD\Modules\Leave\Controllers\LeaveController@Index | GET | html | hrd |  | hrd.leave.self | view (view) | low | leave: Cuti & Izin | migrated |
| HRD-Leave-Api |  | app\HRD\Modules\Leave\Controllers\LeaveController@StatusApi | GET | json | hrd |  | hrd.leave.self | view (view) | low |  | migrated |
| HRD-Leave-Cancel |  | app\HRD\Modules\Leave\Controllers\LeaveController@Cancel | POST | json | hrd |  | hrd.leave.self | update (update) | low |  | migrated |
| HRD-Leave-Employee-Summary |  | app\HRD\Modules\Leave\Controllers\LeaveController@ManagementEmployeeSummary | GET | json | hrd |  | hrd.leave.manage | view (view) | low |  | migrated |
| HRD-Leave-Management |  | app\HRD\Modules\Leave\Controllers\LeaveController@Management | GET | html | hrd |  | hrd.leave.manage | view (view) | low | leave: Manajemen Cuti & Izin | migrated |
| HRD-Leave-Management-Api |  | app\HRD\Modules\Leave\Controllers\LeaveController@ManagementApi | GET | json | hrd |  | hrd.leave.manage | view (view) | low |  | migrated |
| HRD-Leave-Management-Bulk-Decide |  | app\HRD\Modules\Leave\Controllers\LeaveController@ManagementBulkDecide | POST | json | hrd |  | hrd.leave.manage | approve (approve) | high |  | migrated |
| HRD-Leave-Management-Decide |  | app\HRD\Modules\Leave\Controllers\LeaveController@ManagementDecide | POST | json | hrd |  | hrd.leave.manage | approve (approve) | high |  | migrated |
| HRD-Leave-Policy-Save |  | app\HRD\Modules\Leave\Controllers\LeaveController@PolicySave | POST | json | hrd |  | hrd.leave.manage | update (update) | low |  | migrated |
| HRD-Leave-Preview-Api |  | app\HRD\Modules\Leave\Controllers\LeaveController@PreviewApi | GET | json | hrd |  | hrd.leave.self | view (view) | low |  | migrated |
| HRD-Leave-Submit |  | app\HRD\Modules\Leave\Controllers\LeaveController@Submit | POST | json | hrd |  | hrd.leave.self | update (update) | low |  | migrated |
| HRD-Leave-Update |  | app\HRD\Modules\Leave\Controllers\LeaveController@Update | POST | json | hrd |  | hrd.leave.self | update (update) | low |  | migrated |
| HRD-MasterData-Archive |  | app\HRD\Modules\MasterData\Controllers\MasterDataController@archive | POST | json | hrd |  | hrd.master.manage | view (view) | low |  | migrated |
| HRD-MasterData-Assignment |  | app\HRD\Modules\MasterData\Controllers\MasterDataController@assignment | POST | json | hrd |  | hrd.assignment.manage | view (view) | low |  | migrated |
| HRD-MasterData-Department |  | app\HRD\Modules\MasterData\Controllers\MasterDataController@department | POST | json | hrd |  | hrd.master.manage | view (view) | low |  | migrated |
| HRD-MasterData-Index |  | app\HRD\Modules\MasterData\Controllers\MasterDataController@Index | GET | html | hrd |  | hrd.master.view | view (view) | low |  | migrated |
| HRD-MasterData-Index-Api |  | app\HRD\Modules\MasterData\Controllers\MasterDataController@IndexApi | GET | json | hrd |  | hrd.master.view | view (view) | low |  | migrated |
| HRD-Notifikasi |  | app\HRD\Modules\Workflow\Controllers\WorkflowController@NotificationsPage | GET | html | hrd |  | hrd.notification.view | view (view) | low | workflow: Notifikasi | migrated |
| HRD-Notifikasi-Api |  | app\HRD\Modules\Workflow\Controllers\WorkflowController@notificationsApi | GET | json | hrd |  | hrd.notification.view | view (view) | low |  | migrated |
| HRD-Notifikasi-Read |  | app\HRD\Modules\Workflow\Controllers\WorkflowController@readNotification | POST | json | hrd |  | hrd.notification.view | view (view) | low |  | migrated |
| HRD-Organisasi |  | app\HRD\Modules\MasterData\Controllers\MasterDataController@Index | GET | html | hrd |  | hrd.master.view | view (view) | low | master-data: Organisasi | migrated |
| HRD-Organisasi-Api |  | app\HRD\Modules\MasterData\Controllers\MasterDataController@IndexApi | GET | json | hrd |  | hrd.master.view | view (view) | low |  | migrated |
| HRD-Organisasi-Archive |  | app\HRD\Modules\MasterData\Controllers\MasterDataController@archive | POST | json | hrd |  | hrd.master.manage | view (view) | low |  | migrated |
| HRD-Organisasi-Assignment |  | app\HRD\Modules\MasterData\Controllers\MasterDataController@assignment | POST | json | hrd |  | hrd.assignment.manage | view (view) | low |  | migrated |
| HRD-Organisasi-Employee-Api |  | app\HRD\Modules\MasterData\Controllers\MasterDataController@employeeApi | GET | json | hrd |  | hrd.assignment.view | view (view) | low |  | migrated |
| HRD-Organisasi-Restore |  | app\HRD\Modules\MasterData\Controllers\MasterDataController@restore | POST | json | hrd |  | hrd.master.manage | restore (restore) | low |  | migrated |
| HRD-Organisasi-Save |  | app\HRD\Modules\MasterData\Controllers\MasterDataController@save | POST | json | hrd |  | hrd.master.manage | update (update) | low |  | migrated |
| HRD-Overtime |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@Index | GET | html | hrd |  | hrd.overtime.self | view (view) | low | overtime: Lembur | migrated |
| HRD-Overtime-Api |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@StatusApi | GET | json | hrd |  | hrd.overtime.self | view (view) | low |  | migrated |
| HRD-Overtime-Cancel |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@Cancel | POST | json | hrd |  | hrd.overtime.self | update (update) | low |  | migrated |
| HRD-Overtime-Employee-Summary |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@ManagementEmployeeSummary | GET | json | hrd |  | hrd.overtime.manage | view (view) | low |  | migrated |
| HRD-Overtime-Justification-Delete |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@JustificationDelete | POST | json | hrd |  | hrd.overtime.manage | delete (delete) | high |  | migrated |
| HRD-Overtime-Justification-Save |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@JustificationSave | POST | json | hrd |  | hrd.overtime.manage | update (update) | low |  | migrated |
| HRD-Overtime-Justification-Toggle |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@JustificationToggle | POST | json | hrd |  | hrd.overtime.manage | view (view) | low |  | migrated |
| HRD-Overtime-Limit |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@UpdateLimit | POST | json | hrd |  | hrd.overtime.rule.manage | update (update) | low |  | migrated |
| HRD-Overtime-Management |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@Recap | GET | html | hrd |  | hrd.overtime.manage | view (view) | low | overtime: Manajemen Lembur | migrated |
| HRD-Overtime-Management-Bulk-Decide |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@ManagementBulkDecide | POST | json | hrd |  | hrd.overtime.manage | approve (approve) | high |  | migrated |
| HRD-Overtime-Management-Data |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@ManagementData | GET | json | hrd |  | hrd.overtime.manage | view (view) | low |  | migrated |
| HRD-Overtime-Management-Decide |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@ManagementDecide | POST | json | hrd |  | hrd.overtime.manage | approve (approve) | high |  | migrated |
| HRD-Overtime-Management-Pdf |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@Pdf | GET | html | hrd |  | hrd.overtime.manage | export (export) | medium |  | migrated |
| HRD-Overtime-Order |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@OrderRemoved | POST | json | hrd |  | hrd.overtime.manage | update (update) | low |  | migrated |
| HRD-Overtime-Pdf |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@Pdf | GET | html | hrd |  | hrd.overtime.view | export (export) | medium |  | migrated |
| HRD-Overtime-Recap |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@Recap | GET | html | hrd |  | hrd.overtime.manage | view (view) | low |  | migrated |
| HRD-Overtime-Submit |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@Submit | POST | json | hrd |  | hrd.overtime.self | update (update) | low |  | migrated |
| HRD-Overtime-Update |  | app\HRD\Modules\Overtime\Controllers\OvertimeController@Update | POST | json | hrd |  | hrd.overtime.self | update (update) | low |  | migrated |
| HRD-Payroll |  | app\HRD\Modules\Payroll\Controllers\PayrollController@Index | GET | html | hrd |  | hrd.payroll.prepare | view (view) | low | payroll: Payroll | migrated |
| HRD-Payroll-Adjustment-Create |  | app\HRD\Modules\Payroll\Controllers\PayrollController@CreateAdjustment | POST | json | hrd |  | hrd.payroll.adjustment.create | create (create) | low |  | migrated |
| HRD-Payroll-Adjustment-Review |  | app\HRD\Modules\Payroll\Controllers\PayrollController@ReviewAdjustment | POST | json | hrd |  | hrd.payroll.adjustment.review | view (view) | low |  | migrated |
| HRD-Payroll-Approval-Decision |  | app\HRD\Modules\Payroll\Controllers\PayrollController@ApprovalDecision | POST | json | hrd |  | hrd.payroll.approve | approve (approve) | high |  | migrated |
| HRD-Payroll-Calculate |  | app\HRD\Modules\Payroll\Controllers\PayrollController@Calculate | POST | json | hrd |  | hrd.payroll.prepare | view (view) | low |  | migrated |
| HRD-Payroll-Calendar |  | app\HRD\Modules\Payroll\Controllers\PayrollController@CalendarIndex | GET | html | hrd |  | hrd.payroll.prepare | view (view) | low |  | migrated |
| HRD-Payroll-Calendar-Api |  | app\HRD\Modules\Payroll\Controllers\PayrollController@CalendarApi | GET | json | hrd |  | hrd.payroll.prepare | view (view) | low |  | migrated |
| HRD-Payroll-Calendar-Override |  | app\HRD\Modules\Payroll\Controllers\PayrollController@CalendarOverride | POST | json | hrd |  | hrd.payroll.policy.manage | view (view) | low |  | migrated |
| HRD-Payroll-Calendar-Sync |  | app\HRD\Modules\Payroll\Controllers\PayrollController@CalendarSync | POST | json | hrd |  | hrd.payroll.policy.manage | view (view) | low |  | migrated |
| HRD-Payroll-Component-Archive |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@ArchiveComponent | POST | json | hrd |  | hrd.payroll.component.manage | view (view) | low |  | migrated |
| HRD-Payroll-Component-CRUD |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@SaveComponent | POST | json | hrd |  | hrd.payroll.component.manage | update (create, update, delete) | low |  | migrated |
| HRD-Payroll-Component-Change-Submit |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@SubmitDraftComponentChange | POST | json | hrd |  | hrd.payroll.component.manage | update (update) | low |  | migrated |
| HRD-Payroll-Component-Options-Api |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@OptionsApi | GET | json | hrd |  | hrd.payroll.component.view | view (view) | low |  | migrated |
| HRD-Payroll-Component-Restore |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@RestoreComponent | POST | json | hrd |  | hrd.payroll.component.manage | restore (restore) | low |  | migrated |
| HRD-Payroll-Component-Toggle-System |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@ToggleSystemComponent | POST | json | hrd |  | hrd.payroll.component.manage | view (view) | low |  | migrated |
| HRD-Payroll-Components |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@Index | GET | html | hrd |  | hrd.payroll.component.view | view (view) | low |  | migrated |
| HRD-Payroll-Components-Api |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@IndexApi | GET | json | hrd |  | hrd.payroll.component.view | view (view) | low |  | migrated |
| HRD-Payroll-Employee-Compensation-Api |  | app\HRD\Modules\Payroll\Components\Assignment\Controllers\SalaryAssignmentController@EmployeeCompensationApi | GET | json | hrd |  | hrd.payroll.component.assign | view (view) | low |  | migrated |
| HRD-Payroll-Employee-Compensation-Archive |  | app\HRD\Modules\Payroll\Components\Assignment\Controllers\SalaryAssignmentController@ArchiveEmployeeCompensation | POST | json | hrd |  | hrd.payroll.component.assign | view (view) | low |  | migrated |
| HRD-Payroll-Employee-Compensation-CRUD |  | app\HRD\Modules\Payroll\Components\Assignment\Controllers\SalaryAssignmentController@SaveEmployeeCompensation | POST | json | hrd |  | hrd.payroll.component.assign | update (create, update, delete) | low |  | migrated |
| HRD-Payroll-Employee-Options-Api |  | app\HRD\Modules\Payroll\Components\Assignment\Controllers\SalaryAssignmentController@EmployeeOptionsApi | GET | json | hrd |  | hrd.payroll.component.assign | view (view) | low |  | migrated |
| HRD-Payroll-Employee-Overview-Api |  | app\HRD\Modules\Payroll\Components\Assignment\Controllers\SalaryAssignmentController@EmployeeOverviewApi | GET | json | hrd |  | hrd.payroll.component.assign | view (view) | low |  | migrated |
| HRD-Payroll-Finalize |  | app\HRD\Modules\Payroll\Controllers\PayrollController@Finalize | POST | json | hrd |  | hrd.payroll.finalize | view (view) | low |  | migrated |
| HRD-Payroll-Level-Archive |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@ArchiveLevel | POST | json | hrd |  | hrd.payroll.component.manage | view (view) | low |  | migrated |
| HRD-Payroll-Level-CRUD |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@SaveLevel | POST | json | hrd |  | hrd.payroll.component.manage | update (create, update, delete) | low |  | migrated |
| HRD-Payroll-Level-Restore |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@RestoreLevel | POST | json | hrd |  | hrd.payroll.component.manage | restore (restore) | low |  | migrated |
| HRD-Payroll-My-Slip |  | app\HRD\Modules\Payroll\Controllers\PayrollController@MySlipPage | GET | html | hrd |  | hrd.payroll.self | view (view) | low |  | migrated |
| HRD-Payroll-My-Slips |  | app\HRD\Modules\Payroll\Controllers\PayrollController@MySlipsPage | GET | html | hrd |  | hrd.payroll.self | view (view) | low | payroll: Slip Gaji Saya | migrated |
| HRD-Payroll-Period |  | app\HRD\Modules\Payroll\Controllers\PayrollController@CreatePeriod | POST | json | hrd |  | hrd.payroll.prepare | view (view) | low |  | migrated |
| HRD-Payroll-Policy |  | app\HRD\Modules\Payroll\Controllers\PayrollController@SavePolicy | POST | json | hrd |  | hrd.payroll.policy.manage | view (view) | low |  | migrated |
| HRD-Payroll-Preview |  | app\HRD\Modules\Payroll\Controllers\PayrollController@Preview | POST | json | hrd |  | hrd.payroll.review | view (view) | low |  | migrated |
| HRD-Payroll-Recalculate |  | app\HRD\Modules\Payroll\Controllers\PayrollController@Recalculate | POST | json | hrd |  | hrd.payroll.recalculate | update (update) | high |  | migrated |
| HRD-Payroll-Review |  | app\HRD\Modules\Payroll\Controllers\PayrollController@ReviewPage | GET | html | hrd |  | hrd.payroll.review | view (view) | low |  | migrated |
| HRD-Payroll-Review-Api |  | app\HRD\Modules\Payroll\Controllers\PayrollController@ReviewApi | GET | json | hrd |  | hrd.payroll.review | view (view) | low |  | migrated |
| HRD-Payroll-Review-Submit |  | app\HRD\Modules\Payroll\Controllers\PayrollController@SubmitApproval | POST | json | hrd |  | hrd.payroll.review | update (update) | low |  | migrated |
| HRD-Payroll-Slip |  | app\HRD\Modules\Payroll\Controllers\PayrollController@SlipPage | GET | html | hrd |  | hrd.payroll.review | view (view) | low |  | migrated |
| HRD-Payroll-Tax-Bracket-Archive |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@ArchiveTaxBracket | POST | json | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-Payroll-Tax-Bracket-CRUD |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@SaveTaxBracket | POST | json | hrd |  | hrd.employee.manage | update (create, update, delete) | low |  | migrated |
| HRD-Payroll-Tax-Brackets-Api |  | app\HRD\Modules\Payroll\Components\Controllers\SalaryComponentController@TaxBracketApi | GET | json | hrd |  | hrd.employee.manage | view (view) | low |  | migrated |
| HRD-Payroll-Zero-Confirm |  | app\HRD\Modules\Payroll\Controllers\PayrollController@ConfirmZeroQuantity | POST | json | hrd |  | hrd.payroll.zero.confirm | update (update) | high |  | migrated |
| HRD-Permission-Cancel |  | app\HRD\Modules\Leave\Controllers\LeaveController@PermissionCancel | POST | json | hrd |  | hrd.permission.self | update (update) | low |  | migrated |
| HRD-Permission-Submit |  | app\HRD\Modules\Leave\Controllers\LeaveController@PermissionSubmit | POST | json | hrd |  | hrd.permission.self | update (update) | low |  | migrated |
| HRD-Permission-Update |  | app\HRD\Modules\Leave\Controllers\LeaveController@PermissionUpdate | POST | json | hrd |  | hrd.permission.self | update (update) | low |  | migrated |
| HRD-Reporting |  | app\HRD\Modules\Reporting\Controllers\ReportingController@Index | GET | html | hrd |  | hrd.dashboard.view | view (view) | low | reporting: Dashboard & Laporan | migrated |
| HRD-Reporting-Attendance-Api |  | app\HRD\Modules\Reporting\Controllers\ReportingController@AttendanceApi | GET | json | hrd |  | hrd.report.attendance | view (view) | low |  | migrated |
| HRD-Reporting-Attendance-XLSX |  | app\HRD\Modules\Reporting\Controllers\ReportingController@AttendanceExport | GET | download | hrd |  | hrd.report.export | export (export) | medium |  | migrated |
| Highlights |  | app\HighlightsController@index | GET | html | cooperative | content | coop.content.view | view (view) | low |  | legacy |
| Highlights-Api |  | app\HighlightsController@indexApi | GET | json | cooperative | content | coop.content.view | view (view) | low |  | legacy |
| Highlights-CRUD |  | app\HighlightsController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | content | coop.content.manage | update (create, update, delete) | low |  | legacy |
| Highlights-Cetak |  | app\HighlightsController@indexApi | GET | download | cooperative | content | coop.content.export | export (export) | medium |  | legacy |
| Highlights-XLSX |  | app\HighlightsController@indexApi | GET | download | cooperative | content | coop.content.export | export (export) | medium |  | legacy |
| Inventaris |  | app\InventarisController@index | GET | html | cooperative | inventory | coop.inventory.view | view (view) | low | Admin.blade.php | legacy |
| Inventaris-Api |  | app\InventarisController@indexApi | GET | json | cooperative | inventory | coop.inventory.view | view (view) | low |  | legacy |
| Inventaris-CRUD |  | app\InventarisController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | inventory | coop.inventory.manage | update (create, update, delete) | low |  | legacy |
| Inventaris-Cetak |  | app\InventarisController@indexApi | GET | download | cooperative | inventory | coop.inventory.export | export (export) | medium |  | legacy |
| Inventaris-XLSX |  | app\InventarisController@indexApi | GET | download | cooperative | inventory | coop.inventory.export | export (export) | medium |  | legacy |
| JadwalUmroh |  | app\JadwalUmrohController@index | GET | html | cooperative | umroh | coop.umroh.view | view (view) | medium | Admin.blade.php | legacy |
| JadwalUmroh-Api |  | app\JadwalUmrohController@indexApi | GET | json | cooperative | umroh | coop.umroh.view | view (view) | medium |  | legacy |
| JadwalUmroh-CRUD |  | app\JadwalUmrohController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | umroh | coop.umroh.manage | update (create, update, delete) | medium |  | legacy |
| JadwalUmroh-Cetak |  | app\JadwalUmrohController@indexApi | GET | download | cooperative | umroh | coop.umroh.export | export (export) | medium |  | legacy |
| JadwalUmroh-ForceDelete |  | app\JadwalUmrohController@ForceDelete | POST | json | cooperative | umroh | coop.umroh.schedule.hard_delete | delete (delete, hard-delete) | critical |  | legacy |
| JadwalUmroh-Restore |  | app\JadwalUmrohController@Restore | POST | json | cooperative | umroh | coop.umroh.view | restore (restore) | medium |  | legacy |
| JadwalUmroh-XLSX |  | app\JadwalUmrohController@indexApi | GET | download | cooperative | umroh | coop.umroh.export | export (export) | medium |  | legacy |
| Laporan |  | app\Master@Laporan | GET | html | cooperative | system | coop.system.unclassified | view (view) | critical |  | blocked |
| Layout |  | app\Master@Layout | GET | html | cooperative | system | coop.system.unclassified | view (view) | critical |  | blocked |
| Log |  | app\LogController@index | GET | html | cooperative | audit | coop.audit.view | view (view) | medium | Admin.blade.php, Anggota.blade.php, HRD.blade.php, MobileCooperative.blade.php, tamu.blade.php | legacy |
| Log-Api |  | app\LogController@indexApi | GET | json | cooperative | audit | coop.audit.view | view (view) | medium |  | legacy |
| Log-CRUD |  | app\LogController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | audit | coop.audit.manage | update (create, update, delete) | medium |  | legacy |
| Log-Cetak |  | app\LogController@indexApi | GET | download | cooperative | audit | coop.audit.export | export (export) | medium |  | legacy |
| Log-XLSX |  | app\LogController@indexApi | GET | download | cooperative | audit | coop.audit.export | export (export) | medium |  | legacy |
| Login |  | app\Master@Login | GET | html | public | system | auth: public | view (view) | low | MobileCooperative.blade.php, tamu.blade.php | legacy |
| Logout |  | app\Master@Logout | GET | redirect | public | system | auth: public | view (view) | low | Admin.blade.php, Anggota.blade.php, HRD.blade.php | legacy |
| Master-Anggota |  | app\Anggota@Index | GET | html | cooperative | members | coop.member.view | view (view) | medium | Admin.blade.php, MobileCooperative.blade.php | legacy |
| Master-Anggota-CRUD |  | app\Anggota@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | members | coop.member.unclassified | update (create, update, delete) | critical |  | blocked |
| Master-Anggota-Cetak |  | app\Anggota@CetakAll | GET | download | cooperative | members | coop.member.export | export (export) | medium |  | legacy |
| Master-Anggota-Cetak-All |  | app\Anggota@CetakAll | GET | download | cooperative | members | coop.member.export | export (export) | medium |  | legacy |
| Master-Anggota-CetakPendaftaran |  | app\Anggota@CetakAll | GET | download | cooperative | members | coop.member.export | export (export) | medium |  | legacy |
| Master-Anggota-Form |  | app\Anggota@Form | GET | html | cooperative | members | coop.member.view | view (view) | medium |  | legacy |
| Master-Anggota-Kartu-All |  | app\Anggota@KartuAll | GET | download | cooperative | members | coop.member.export | export (export) | medium |  | legacy |
| Master-Anggota-Verifikasi |  | app\Anggota@Verifikasi | POST | json | cooperative | members | coop.member.approve | approve (approve) | high |  | legacy |
| Migration-Web |  | app\MigrationWebController@Index | GET | html | cooperative | system | coop.system.migration | view (view) | critical |  | legacy |
| Migration-Web-Backup |  | app\MigrationWebController@Backup | GET | html | cooperative | system | coop.system.migration | view (view) | critical |  | legacy |
| Migration-Web-Backup-Download |  | app\MigrationWebController@Download | GET | html | cooperative | system | coop.system.migration | view (view) | critical |  | legacy |
| Migration-Web-Debug |  | app\MigrationWebController@Debug | GET | html | cooperative | system | coop.system.migration | view (view) | critical |  | legacy |
| Migration-Web-Import-Preview |  | app\MigrationWebController@PreviewSalaryProposal | GET | html | cooperative | system | coop.system.migration | view (view) | critical |  | legacy |
| Migration-Web-Restore |  | app\MigrationWebController@Restore | POST | json | cooperative | system | coop.system.migration | restore (restore) | critical |  | legacy |
| Migration-Web-Rollback |  | app\MigrationWebController@Rollback | GET | html | cooperative | system | coop.system.migration | view (view) | critical |  | legacy |
| Migration-Web-Run |  | app\MigrationWebController@Run | POST | json | cooperative | system | coop.system.migration | update (update) | critical |  | legacy |
| NotulenRapatAnggota |  | app\NotulenRapatAnggotaController@index | GET | html | cooperative | meetings | coop.governance.view | view (view) | low | Admin.blade.php | legacy |
| NotulenRapatAnggota-Api |  | app\NotulenRapatAnggotaController@indexApi | GET | json | cooperative | meetings | coop.governance.view | view (view) | low |  | legacy |
| NotulenRapatAnggota-CRUD |  | app\NotulenRapatAnggotaController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | meetings | coop.governance.manage | update (create, update, delete) | low |  | legacy |
| NotulenRapatAnggota-Cetak |  | app\NotulenRapatAnggotaController@indexApi | GET | download | cooperative | meetings | coop.governance.export | export (export) | medium |  | legacy |
| NotulenRapatAnggota-XLSX |  | app\NotulenRapatAnggotaController@indexApi | GET | download | cooperative | meetings | coop.governance.export | export (export) | medium |  | legacy |
| NotulenRapatPengawas |  | app\NotulenRapatPengawasController@index | GET | html | cooperative | meetings | coop.governance.view | view (view) | low | Admin.blade.php | legacy |
| NotulenRapatPengawas-Api |  | app\NotulenRapatPengawasController@indexApi | GET | json | cooperative | meetings | coop.governance.view | view (view) | low |  | legacy |
| NotulenRapatPengawas-CRUD |  | app\NotulenRapatPengawasController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | meetings | coop.governance.manage | update (create, update, delete) | low |  | legacy |
| NotulenRapatPengawas-Cetak |  | app\NotulenRapatPengawasController@indexApi | GET | download | cooperative | meetings | coop.governance.export | export (export) | medium |  | legacy |
| NotulenRapatPengawas-XLSX |  | app\NotulenRapatPengawasController@indexApi | GET | download | cooperative | meetings | coop.governance.export | export (export) | medium |  | legacy |
| NotulenRapatPengurus |  | app\NotulenRapatPengurusController@index | GET | html | cooperative | meetings | coop.governance.view | view (view) | low | Admin.blade.php | legacy |
| NotulenRapatPengurus-Api |  | app\NotulenRapatPengurusController@indexApi | GET | json | cooperative | meetings | coop.governance.view | view (view) | low |  | legacy |
| NotulenRapatPengurus-CRUD |  | app\NotulenRapatPengurusController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | meetings | coop.governance.manage | update (create, update, delete) | low |  | legacy |
| NotulenRapatPengurus-Cetak |  | app\NotulenRapatPengurusController@indexApi | GET | download | cooperative | meetings | coop.governance.export | export (export) | medium |  | legacy |
| NotulenRapatPengurus-XLSX |  | app\NotulenRapatPengurusController@indexApi | GET | download | cooperative | meetings | coop.governance.export | export (export) | medium |  | legacy |
| OTPLogin |  | app\Master@OTPLogin | GET | html | public | system | auth: public | view (view) | low |  | legacy |
| PaketUmroh |  | app\PaketUmrohController@index | GET | html | cooperative | umroh | coop.umroh.view | view (view) | medium | Admin.blade.php | legacy |
| PaketUmroh-Api |  | app\PaketUmrohController@indexApi | GET | json | cooperative | umroh | coop.umroh.view | view (view) | medium |  | legacy |
| PaketUmroh-Brosur |  | app\PaketUmrohController@Brosur | GET | download | cooperative | umroh | coop.umroh.brochure.view | export (export) | medium |  | legacy |
| PaketUmroh-CRUD |  | app\PaketUmrohController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | umroh | coop.umroh.manage | update (create, update, delete) | medium |  | legacy |
| PaketUmroh-Cetak |  | app\PaketUmrohController@indexApi | GET | download | cooperative | umroh | coop.umroh.export | export (export) | medium |  | legacy |
| PaketUmroh-ForceDelete |  | app\PaketUmrohController@ForceDelete | POST | json | cooperative | umroh | coop.umroh.package.hard_delete | delete (delete, hard-delete) | critical |  | legacy |
| PaketUmroh-Restore |  | app\PaketUmrohController@Restore | POST | json | cooperative | umroh | coop.umroh.view | restore (restore) | medium |  | legacy |
| PaketUmroh-XLSX |  | app\PaketUmrohController@indexApi | GET | download | cooperative | umroh | coop.umroh.export | export (export) | medium |  | legacy |
| Pegawai |  | app\PegawaiController@index | GET | html | cooperative | people | coop.people.view | view (view) | low | Admin.blade.php | legacy |
| Pegawai-Api |  | app\PegawaiController@indexApi | GET | json | cooperative | people | coop.people.view | view (view) | low |  | legacy |
| Pegawai-CRUD |  | app\PegawaiController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | people | coop.people.manage | update (create, update, delete) | low |  | legacy |
| Pegawai-Cetak |  | app\PegawaiController@indexApi | GET | download | cooperative | people | coop.people.export | export (export) | medium |  | legacy |
| Pegawai-XLSX |  | app\PegawaiController@indexApi | GET | download | cooperative | people | coop.people.export | export (export) | medium |  | legacy |
| Pengaturan |  | app\Master@Pengaturan | GET | html | cooperative | settings | coop.settings.view | view (view) | low |  | legacy |
| Pengawas |  | app\PengawasController@index | GET | html | cooperative | governance | coop.governance.view | view (view) | low | Admin.blade.php | legacy |
| Pengawas-Api |  | app\PengawasController@indexApi | GET | json | cooperative | governance | coop.governance.view | view (view) | low |  | legacy |
| Pengawas-CRUD |  | app\PengawasController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | governance | coop.governance.manage | update (create, update, delete) | low |  | legacy |
| Pengawas-Cetak |  | app\PengawasController@indexApi | GET | download | cooperative | governance | coop.governance.export | export (export) | medium |  | legacy |
| Pengawas-XLSX |  | app\PengawasController@indexApi | GET | download | cooperative | governance | coop.governance.export | export (export) | medium |  | legacy |
| Pengurus |  | app\PengurusController@index | GET | html | cooperative | governance | coop.governance.view | view (view) | low | Admin.blade.php | legacy |
| Pengurus-Api |  | app\PengurusController@indexApi | GET | json | cooperative | governance | coop.governance.view | view (view) | low |  | legacy |
| Pengurus-CRUD |  | app\PengurusController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | governance | coop.governance.manage | update (create, update, delete) | low |  | legacy |
| Pengurus-Cetak |  | app\PengurusController@indexApi | GET | download | cooperative | governance | coop.governance.export | export (export) | medium |  | legacy |
| Pengurus-XLSX |  | app\PengurusController@indexApi | GET | download | cooperative | governance | coop.governance.export | export (export) | medium |  | legacy |
| Profil |  | app\Anggota@Profil | GET | html | cooperative | profile | coop.member.view | view (view) | medium | Admin.blade.php, Anggota.blade.php, MobileCooperative.blade.php | legacy |
| Profil-Update |  | app\Anggota@Profil | POST | json | cooperative | profile | coop.member.manage | update (update) | medium |  | legacy |
| Proses-Upload |  | app\Upload@ProsesUpload | POST | redirect | cooperative | upload | coop.data_import.manage | create (create) | low |  | legacy |
| ProsesLogin |  | app\Master@ProsesLogin | POST | json | public | system | auth: public | update (update) | low |  | legacy |
| Rapat |  | app\Master@Coming | GET | html | cooperative | meetings | coop.governance.view | view (view) | low | Admin.blade.php | legacy |
| RapatPengawas |  | app\Master@Coming | GET | html | cooperative | meetings | coop.governance.view | view (view) | low | Admin.blade.php | legacy |
| RapatPengurus |  | app\Master@Coming | GET | html | cooperative | meetings | coop.governance.view | view (view) | low | Admin.blade.php | legacy |
| ReSentOpt |  | app\Master@ReSentOpt | GET | html | public | system | auth: public | view (view) | low |  | legacy |
| ResetPass |  | app\Master@ResetPass | GET | html | public | system | auth: public | view (view) | low |  | legacy |
| SHU |  | app\SHUController@index | GET | html | cooperative | shu | coop.shu.view | view (view) | low |  | legacy |
| SHU-Api |  | app\SHUController@indexApi | GET | json | cooperative | shu | coop.shu.view | view (view) | low |  | legacy |
| SHU-CRUD |  | app\SHUController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | shu | coop.shu.manage | update (create, update, delete) | low |  | legacy |
| SHU-Cetak |  | app\SHUController@indexApi | GET | download | cooperative | shu | coop.shu.export | export (export) | medium |  | legacy |
| SHU-XLSX |  | app\SHUController@indexApi | GET | download | cooperative | shu | coop.shu.export | export (export) | medium |  | legacy |
| SaranAnggota |  | app\SaranAnggotaController@index | GET | html | cooperative | feedback | coop.feedback.view | view (view) | low | Admin.blade.php, Anggota.blade.php, MobileCooperative.blade.php | legacy |
| SaranAnggota-Api |  | app\SaranAnggotaController@indexApi | GET | json | cooperative | feedback | coop.feedback.view | view (view) | low |  | legacy |
| SaranAnggota-CRUD |  | app\SaranAnggotaController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | feedback | coop.feedback.manage | update (create, update, delete) | low |  | legacy |
| SaranAnggota-Cetak |  | app\SaranAnggotaController@indexApi | GET | download | cooperative | feedback | coop.feedback.export | export (export) | medium |  | legacy |
| SaranAnggota-XLSX |  | app\SaranAnggotaController@indexApi | GET | download | cooperative | feedback | coop.feedback.export | export (export) | medium |  | legacy |
| SearchBank |  | app\Master@SearchBank | GET | html | public | system | auth: public | view (view) | low |  | legacy |
| Sessions |  | app\SessionsController@index | GET | html | cooperative | session | coop.session.view | view (view) | low | Admin.blade.php | legacy |
| Sessions-Api |  | app\SessionsController@indexApi | GET | json | cooperative | session | coop.session.view | view (view) | low |  | legacy |
| Sessions-Delete |  | app\SessionsController@Delete | POST | json | cooperative | session | coop.session.delete | delete (delete) | high |  | legacy |
| Simpanan |  | app\SimpananController@index | GET | html | cooperative | savings | coop.savings.view | view (view) | medium | Admin.blade.php, Anggota.blade.php, MobileCooperative.blade.php | legacy |
| Simpanan-Api |  | app\SimpananController@indexApi | GET | json | cooperative | savings | coop.savings.view | view (view) | medium |  | legacy |
| Simpanan-CRUD |  | app\SimpananController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | savings | coop.savings.manage | update (create, update, delete) | medium |  | legacy |
| Simpanan-Cetak |  | app\SimpananController@indexApi | GET | download | cooperative | savings | coop.savings.export | export (export) | medium |  | legacy |
| Simpanan-HapusTahun |  | app\SimpananController@HapusTahun | POST | json | cooperative | savings | coop.savings.delete | delete (delete) | high |  | legacy |
| Simpanan-MassAdd |  | app\SimpananController@MassAdd | POST | json | cooperative | savings | coop.savings.manage | create (create) | medium |  | legacy |
| Simpanan-MassDelete |  | app\SimpananController@MassDelete | POST | json | cooperative | savings | coop.savings.delete | delete (delete) | high |  | legacy |
| Simpanan-XLSX |  | app\SimpananController@indexApi | GET | download | cooperative | savings | coop.savings.export | export (export) | medium |  | legacy |
| SuratKuasaOnline |  | app\SuratKuasaOnlineController@index | GET | html | cooperative | proxy | coop.proxy.view | view (view) | low | Admin.blade.php, Anggota.blade.php | legacy |
| SuratKuasaOnline-Api |  | app\SuratKuasaOnlineController@indexApi | GET | json | cooperative | proxy | coop.proxy.view | view (view) | low |  | legacy |
| SuratKuasaOnline-CRUD |  | app\SuratKuasaOnlineController@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | proxy | coop.proxy.manage | update (create, update, delete) | low |  | legacy |
| SuratKuasaOnline-Cetak |  | app\SuratKuasaOnlineController@indexApi | GET | download | cooperative | proxy | coop.proxy.export | export (export) | medium |  | legacy |
| SuratKuasaOnline-HapusAll |  | app\SuratKuasaOnlineController@HapusAll | POST | json | cooperative | proxy | coop.proxy.delete | delete (delete) | high |  | legacy |
| SuratKuasaOnline-XLSX |  | app\SuratKuasaOnlineController@indexApi | GET | download | cooperative | proxy | coop.proxy.export | export (export) | medium |  | legacy |
| TabunganUmroh |  | app\TabunganUmrohController@index | GET | html | cooperative | umroh | coop.umroh.view | view (view) | medium | Admin.blade.php, Anggota.blade.php, MobileCooperative.blade.php | legacy |
| TabunganUmroh-Api |  | app\TabunganUmrohController@indexApi | GET | json | cooperative | umroh | coop.umroh.view | view (view) | medium |  | legacy |
| TabunganUmroh-Komit |  | app\TabunganUmrohController@Komit | POST | json | cooperative | umroh | coop.umroh.member.manage | update (update) | medium |  | legacy |
| TabunganUmroh-Progres |  | app\TabunganUmrohController@Progress | GET | html | cooperative | umroh | coop.umroh.view | view (view) | medium |  | legacy |
| TabunganUmroh-Tiket |  | app\TabunganUmrohController@TiketStore | GET | json | cooperative | umroh | coop.umroh.member.manage | update (update) | medium |  | legacy |
| TabunganUmroh-Tiket-Approval |  | app\TabunganUmrohController@TiketApproval | POST | json | cooperative | umroh | coop.umroh.member.approve | approve (approve) | high |  | legacy |
| TabunganUmroh-Tiket-Detail |  | app\TabunganUmrohController@TiketDetail | GET | json | cooperative | umroh | coop.umroh.member.view | update (update) | medium |  | legacy |
| TabunganUmroh-Tiket-Pesan |  | app\TabunganUmrohController@TiketPesan | GET | json | cooperative | umroh | coop.umroh.member.view | update (update) | medium |  | legacy |
| TabunganUmrohAdmin |  | app\TabunganUmrohAdminController@index | GET | html | cooperative | umroh | coop.umroh.view | view (view) | medium | Admin.blade.php, MobileCooperative.blade.php | legacy |
| TabunganUmrohAdmin-Api |  | app\TabunganUmrohAdminController@indexApi | GET | json | cooperative | umroh | coop.umroh.view | view (view) | medium |  | legacy |
| TabunganUmrohAdmin-Mutasi |  | app\TabunganUmrohAdminController@MutasiApi | GET | html | cooperative | umroh | coop.umroh.view | view (view) | medium |  | legacy |
| TabunganUmrohAdmin-Setoran |  | app\TabunganUmrohAdminController@Setoran | POST | json | cooperative | umroh | coop.umroh.manage | view (view) | medium |  | legacy |
| TabunganUmrohAdmin-Status |  | app\TabunganUmrohAdminController@Status | POST | json | cooperative | umroh | coop.umroh.manage | view (view) | medium |  | legacy |
| TabunganUmrohAdmin-Tiket |  | app\TabunganUmrohAdminController@TiketList | GET | json | cooperative | umroh | coop.umroh.manage | update (update) | medium |  | legacy |
| TabunganUmrohAdmin-Tiket-Detail |  | app\TabunganUmrohAdminController@TiketDetail | GET | json | cooperative | umroh | coop.umroh.manage | update (update) | medium |  | legacy |
| TabunganUmrohAdmin-Tiket-Pesan |  | app\TabunganUmrohAdminController@TiketPesan | GET | json | cooperative | umroh | coop.umroh.manage | update (update) | medium |  | legacy |
| TabunganUmrohAdmin-Tiket-Proses |  | app\TabunganUmrohAdminController@TiketProses | POST | json | cooperative | umroh | coop.umroh.manage | update (update) | medium |  | legacy |
| TokenReset |  | app\Master@TokenReset | GET | html | public | system | auth: public | view (view) | low |  | legacy |
| Upload-data |  | app\Upload@Index | GET | html | cooperative | upload | coop.data_import.manage | view (view) | low | Admin.blade.php | legacy |
| User-CRUD |  | app\Anggota@CRUD | POST, PUT, PATCH, DELETE | json | cooperative | members | coop.member.manage | update (create, update, delete) | medium |  | legacy |
| Workspace-Switch |  | app\HRD\Modules\Workspace\Controllers\WorkspaceController@switchWorkspace | POST | redirect | hrd |  | hrd.workspace.access | view (view) | low |  | migrated |

## Catatan per route

- **Access-Account-Roles** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **Access-Audit-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **Access-Permission-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **Access-Role** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **Access-Role-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **Access-Role-Archive** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **Access-Role-CRUD** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **Access-Role-Permissions** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **Access-Role-Restore** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **AgendaSuratKeluar** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AgendaSuratKeluar-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AgendaSuratKeluar-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AgendaSuratKeluar-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AgendaSuratKeluarApi** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AgendaSuratMasuk** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AgendaSuratMasuk-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AgendaSuratMasuk-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AgendaSuratMasuk-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AgendaSuratMasukApi** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Anggota** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Anggota-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Anggota-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Anggota-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Anggota-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AnjuranPejabatKoperasi** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AnjuranPejabatKoperasi-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AnjuranPejabatKoperasi-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AnjuranPejabatKoperasi-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AnjuranPejabatKoperasi-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AnjuranPejabatLain** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AnjuranPenjabatPemerintahLainnya** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AnjuranPenjabatPemerintahLainnya-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AnjuranPenjabatPemerintahLainnya-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AnjuranPenjabatPemerintahLainnya-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **AnjuranPenjabatPemerintahLainnya-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Beranda** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **BerhasilDaftar** — Public route legacy; review rate-limit and CSRF policy. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller.
- **BukuTamu** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **BukuTamu-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **BukuTamu-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **BukuTamu-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **BukuTamu-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **CatatanKejadianPenting** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **CatatanKejadianPenting-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **CatatanKejadianPenting-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **CatatanKejadianPenting-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **CatatanKejadianPenting-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **CatatanPengawas** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **CatatanPengawas-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **CatatanPengawas-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **CatatanPengawas-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **CatatanPengawas-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Cetak-Kartu** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Daftar** — Public route legacy; review rate-limit and CSRF policy.
- **Dashboard** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **ExitManajemen** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **HRD-Absensi** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Absensi-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Absensi-CheckIn** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Absensi-CheckOut** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Absensi-Location-Check** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Absensi-Management** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Absensi-Management-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Absensi-Management-Bulk-Validity** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Absensi-Management-Geofence** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Absensi-Management-Invalidate** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Absensi-Management-Location** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Absensi-Management-Photo** — Manifest response=file dinormalisasi menjadi download untuk katalog.
- **HRD-Absensi-Management-Restore** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Absensi-QR** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Approval** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Approval-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Approval-Decide** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Approval-Detail-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Approval-Submit** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Bulk-Approval** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Cancel** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-ClaimCosts** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Comment** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Default-Expense-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Default-Expense-Archive** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Default-Expense-Save** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Default-Expense-Toggle** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Detail** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Detail-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Document-Download** — Manifest response=file dinormalisasi menjadi download untuk katalog.
- **HRD-BusinessTrip-Edit** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Expense-Edit** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Itinerary-Save** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Management** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Management-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Management-Detail** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Management-Document-Download** — Manifest response=file dinormalisasi menjadi download untuk katalog.
- **HRD-BusinessTrip-Management-Settlement** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-PrintSettlement** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-PrintSppd** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Self-Comment** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Settlement** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Settlement-Detail** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Submit** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Verification** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Verification-PrintSettlement** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Verification-PrintSppd** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-BusinessTrip-Verification-Verify** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Dashboard** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-ESS** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-ESS-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-ESS-Document-Admin-Download** — Manifest response=file dinormalisasi menjadi download untuk katalog.
- **HRD-ESS-Document-Archive** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-ESS-Document-Download** — Manifest response=file dinormalisasi menjadi download untuk katalog.
- **HRD-ESS-Document-Upload** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-ESS-Documents-Admin** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-ESS-Downloads** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-ESS-Profile** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-ESS-Profile-Update** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Guide** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Guide-Detail** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Identity-Employees** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Identity-Employees-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Identity-Link** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Identity-Roles** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Identity-Roles-Revoke** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Activate-Pending** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Archive** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Bulk-Status** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-CRUD** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Detail-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-IDCard** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Komponen-Gaji** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Komponen-Gaji-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Komponen-Gaji-Options-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Login-As** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Options-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Salary-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Salary-Archive** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Salary-CRUD** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Salary-Options-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Salary-Overview-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Separate** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Stop-Impersonation** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Karyawan-Update** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Leave** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Leave-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Leave-Cancel** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Leave-Employee-Summary** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Leave-Management** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Leave-Management-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Leave-Management-Bulk-Decide** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Leave-Management-Decide** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Leave-Policy-Save** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Leave-Preview-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Leave-Submit** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Leave-Update** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-MasterData-Archive** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-MasterData-Assignment** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-MasterData-Department** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-MasterData-Index** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-MasterData-Index-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Notifikasi** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Notifikasi-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Notifikasi-Read** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Organisasi** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Organisasi-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Organisasi-Archive** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Organisasi-Assignment** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Organisasi-Employee-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Organisasi-Restore** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Organisasi-Save** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Cancel** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Employee-Summary** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Justification-Delete** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Justification-Save** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Justification-Toggle** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Limit** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Management** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Management-Bulk-Decide** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Management-Data** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Management-Decide** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Management-Pdf** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Order** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Pdf** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Recap** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Submit** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Overtime-Update** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Adjustment-Create** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Adjustment-Review** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Approval-Decision** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Calculate** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Calendar** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Calendar-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Calendar-Override** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Calendar-Sync** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Component-Archive** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Component-CRUD** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Component-Change-Submit** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Component-Options-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Component-Restore** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Component-Toggle-System** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Components** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Components-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Employee-Compensation-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Employee-Compensation-Archive** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Employee-Compensation-CRUD** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Employee-Options-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Employee-Overview-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Finalize** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Level-Archive** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Level-CRUD** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Level-Restore** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-My-Slip** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-My-Slips** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Period** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Policy** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Preview** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Recalculate** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Review** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Review-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Review-Submit** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Slip** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Tax-Bracket-Archive** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Tax-Bracket-CRUD** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Tax-Brackets-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Payroll-Zero-Confirm** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Permission-Cancel** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Permission-Submit** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Permission-Update** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Reporting** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Reporting-Attendance-Api** — Manifest HRD tervalidasi oleh ModuleRegistry.
- **HRD-Reporting-Attendance-XLSX** — Manifest response=file dinormalisasi menjadi download untuk katalog.
- **Highlights** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Highlights-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Highlights-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Highlights-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Highlights-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Inventaris** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Inventaris-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Inventaris-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Inventaris-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Inventaris-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **JadwalUmroh** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **JadwalUmroh-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **JadwalUmroh-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **JadwalUmroh-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **JadwalUmroh-ForceDelete** — Hard delete jadwal harus khusus Admin, setelah hitung tabungan/tiket/mutasi dan tanpa cascade delete. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **JadwalUmroh-Restore** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **JadwalUmroh-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Laporan** — akses kosong; tidak ada role legacy yang dapat lolos. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller.
- **Layout** — akses=null tetapi bukan route publik yang diizinkan; blokir sampai 16B. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller.
- **Log** — Audit log read-only; migrasikan ke permission audit pada 16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Log-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Log-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Log-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Log-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Login** — Public route legacy; review rate-limit and CSRF policy.
- **Logout** — Public route legacy; review rate-limit and CSRF policy.
- **Master-Anggota** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Master-Anggota-CRUD** — akses=null tetapi bukan route publik yang diizinkan; blokir sampai 16B. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller.
- **Master-Anggota-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Master-Anggota-Cetak-All** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Master-Anggota-CetakPendaftaran** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Master-Anggota-Form** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Master-Anggota-Kartu-All** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Master-Anggota-Verifikasi** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Migration-Web** — Migration web adalah operasi kritis; wajib secret terpisah, CSRF, allowlist, dan audit actor. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Migration-Web-Backup** — Migration web adalah operasi kritis; wajib secret terpisah, CSRF, allowlist, dan audit actor. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Migration-Web-Backup-Download** — Migration web adalah operasi kritis; wajib secret terpisah, CSRF, allowlist, dan audit actor. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Migration-Web-Debug** — Migration web adalah operasi kritis; wajib secret terpisah, CSRF, allowlist, dan audit actor. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Migration-Web-Import-Preview** — Migration web adalah operasi kritis; wajib secret terpisah, CSRF, allowlist, dan audit actor. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Migration-Web-Restore** — Migration web adalah operasi kritis; wajib secret terpisah, CSRF, allowlist, dan audit actor. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Migration-Web-Rollback** — Migration web adalah operasi kritis; wajib secret terpisah, CSRF, allowlist, dan audit actor. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Migration-Web-Run** — Migration web adalah operasi kritis; wajib secret terpisah, CSRF, allowlist, dan audit actor. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **NotulenRapatAnggota** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **NotulenRapatAnggota-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **NotulenRapatAnggota-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **NotulenRapatAnggota-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **NotulenRapatAnggota-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **NotulenRapatPengawas** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **NotulenRapatPengawas-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **NotulenRapatPengawas-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **NotulenRapatPengawas-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **NotulenRapatPengawas-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **NotulenRapatPengurus** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **NotulenRapatPengurus-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **NotulenRapatPengurus-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **NotulenRapatPengurus-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **NotulenRapatPengurus-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **OTPLogin** — Public route legacy; review rate-limit and CSRF policy. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller.
- **PaketUmroh** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **PaketUmroh-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **PaketUmroh-Brosur** — Brosur paket Umroh adalah resource transaksi anggota. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **PaketUmroh-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **PaketUmroh-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **PaketUmroh-ForceDelete** — Hard delete paket harus khusus Admin, setelah hitung seluruh relasi dan tanpa menghapus data keuangan. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **PaketUmroh-Restore** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **PaketUmroh-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pegawai** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pegawai-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pegawai-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pegawai-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pegawai-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pengaturan** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pengawas** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pengawas-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pengawas-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pengawas-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pengawas-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pengurus** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pengurus-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pengurus-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pengurus-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Pengurus-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Profil** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Profil-Update** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Proses-Upload** — Import data adalah mutasi; wajib CSRF, validasi file, dan audit actor. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **ProsesLogin** — Public route legacy; review rate-limit and CSRF policy. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller.
- **Rapat** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **RapatPengawas** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **RapatPengurus** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **ReSentOpt** — Public route legacy; review rate-limit and CSRF policy. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller.
- **ResetPass** — Public route legacy; review rate-limit and CSRF policy. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller.
- **SHU** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SHU-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SHU-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SHU-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SHU-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SaranAnggota** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SaranAnggota-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SaranAnggota-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SaranAnggota-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SaranAnggota-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SearchBank** — Public route legacy; review rate-limit and CSRF policy. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller.
- **Sessions** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Sessions-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Sessions-Delete** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Simpanan** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Simpanan-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Simpanan-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Simpanan-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Simpanan-HapusTahun** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Simpanan-MassAdd** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Simpanan-MassDelete** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Simpanan-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SuratKuasaOnline** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SuratKuasaOnline-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SuratKuasaOnline-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SuratKuasaOnline-Cetak** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SuratKuasaOnline-HapusAll** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **SuratKuasaOnline-XLSX** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmroh** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmroh-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmroh-Komit** — Route self-service Umroh mengubah pengajuan akun sendiri. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmroh-Progres** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmroh-Tiket** — Route self-service Umroh mengubah pengajuan akun sendiri. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmroh-Tiket-Approval** — Persetujuan proposal Umroh akun sendiri memakai permission khusus. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmroh-Tiket-Detail** — Route self-service Umroh hanya membaca data akun sendiri. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmroh-Tiket-Pesan** — Route self-service Umroh hanya membaca data akun sendiri. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmrohAdmin** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmrohAdmin-Api** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmrohAdmin-Mutasi** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmrohAdmin-Setoran** — Operasi admin Tabungan Umroh mengubah status/setoran. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmrohAdmin-Status** — Operasi admin Tabungan Umroh mengubah status/setoran. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmrohAdmin-Tiket** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmrohAdmin-Tiket-Detail** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmrohAdmin-Tiket-Pesan** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TabunganUmrohAdmin-Tiket-Proses** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **TokenReset** — Public route legacy; review rate-limit and CSRF policy. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller.
- **Upload-data** — Halaman import data dibatasi ke permission pengelolaan import; file diproses melalui route POST terpisah. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **User-CRUD** — Legacy akses array; migrasikan ke permission code pada 16B-16E. Tidak ditemukan referensi nama route pada sidebar legacy; endpoint mungkin hanya dipanggil langsung/oleh controller. Method legacy diinferensikan dari nama route; verifikasi dispatcher sebelum migrasi.
- **Workspace-Switch** — Manifest HRD tervalidasi oleh ModuleRegistry.
