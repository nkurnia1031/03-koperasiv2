# 16B — Fondasi RBAC Lintas Workspace

`depends_on: [16A-AUDIT-KATALOG-PERMISSION]`

`status: selesai pada 12 Agustus 2026; runtime koperasi masih memakai compatibility flag sampai 16C-16E`

## Hasil akhir

Access kernel netral menyediakan role, permission, assignment bertanggal efektif, policy, audit,
dan adapter HRIS lama. Belum ada migrasi massal route koperasi.

## Graphify dan konteks

```powershell
graphify query "hr_roles hr_permissions account roles RbacPermissionGate LegacyLevelAdapter audit transaction" --budget 4500
graphify path "HrIdentityRbac" "RbacPermissionGate"
```

Baca matriks 16A, migration RBAC, Identity repository/service, permission gate, audit workflow,
DB/transaction helper, dan maksimal empat test terkait.

## Ownership

`owned_paths`:

- `app/Access/**`
- adapter yang eksplisit di `app/HRD/Modules/Identity/Services/**`
- migration rentang `20260812010000–20260812019999`
- `development/tests/Access/**`

`forbidden_paths`: `Link.php`, `index.php`, sidebar/view, controller bisnis, dan tabel transaksi.

## Schema minimum

Pertahankan tabel RBAC yang ada dan tambahkan hanya metadata yang diperlukan:

- `hr_permissions`: `workspace`, `module`, `group_label`, `risk_level`, `sort_order`,
  `is_system`, `is_active`;
- `hr_roles`: dukung `cooperative|hrd`, role system terlindungi, role custom dapat diarsipkan;
- `hr_role_permissions`: tambahkan `assigned_by`, timestamps bila dibutuhkan audit operasional;
- `hr_account_roles`: assignment bertanggal efektif tetap dipakai;
- tabel append-only `access_audit_logs`: actor, workspace, action, target, before/after tersensor,
  IP, user agent, correlation ID, timestamp.

Jangan rename tabel `hr_*` pada versi ini. Neutral naming berada pada service/domain supaya migrasi
fisik tidak memperbesar risiko tanpa manfaat pengguna.

## Service dan policy

- `PermissionCatalog`: sinkronisasi permission code dari manifest/matriks secara idempotent;
  kode yang hilang dari source dinonaktifkan, bukan dihapus.
- `AccessPermissionGate`: deny-by-default, role aktif, effective date, workspace, dan akun aktif.
- `RoleService`: create/update/archive role custom dan replace permission set dalam transaksi.
- `AccountRoleService`: assign/revoke role dengan effective dates.
- `AccessPolicy`: mencegah self-escalation, role lintas workspace ilegal, penghapusan super admin
  terakhir, serta assignment HRIS kepada anggota koperasi.
- `RbacPermissionGate` menjadi adapter ke `AccessPermissionGate`; API lama tetap hidup.

Permission administrasi minimum: `access.role.view`, `access.role.manage`,
`access.assignment.manage`, dan `access.audit.view`. Jangan memberi semuanya kepada role yang
hanya perlu membaca matriks akses.

## Seed dan kompatibilitas

- Seed permission idempotent dari katalog, bukan daftar acak di controller.
- Mapping role legacy koperasi hanya untuk bootstrap awal dan dapat dijalankan ulang tanpa
  menggandakan assignment.
- Akun Admin bootstrap memperoleh role system yang diperlukan melalui migration/seed eksplisit.
- Tambahkan feature flag `ACCESS_DYNAMIC_AUTHORIZATION=false` sebagai default tahap ini.
- Fallback legacy hanya berlaku ketika flag mati. Jangan memakai fallback jika permission dinamis
  secara eksplisit menolak akses.

## Acceptance criteria

- Permission untuk kedua workspace dapat disimpan dan dibaca melalui satu gate.
- Role custom dapat dibuat/diarsipkan; role system tidak dapat dihapus.
- Assignment expired tidak memberi akses.
- Anggota koperasi ditolak jika diberi role HRIS/employee.
- Admin terakhir dan actor tidak dapat menaikkan privilege dirinya sendiri.
- Seluruh mutasi menghasilkan audit tersensor.
- Migration `up/down/up` dan seed idempotent lulus.

## Verifikasi

Jalankan `php -l`, test service/policy/database, migration testing `up/down/up`, audit sample tanpa
data rahasia, dan `graphify update .`. Berhenti dan rekomendasikan `16C`.

## Implementasi aktual

- Kernel netral tersedia di `app/Access`: `AccessPermissionGate`, `AccessPolicy`, `RoleService`,
  `AccountRoleService`, `AccessAuditLogger`, `PermissionCatalog`, dan feature flag.
- `RbacPermissionGate` sekarang menjadi adapter kompatibilitas menuju `AccessPermissionGate`.
- Migration `20260812011000_access_dynamic_rbac_foundation` menambahkan metadata workspace,
  module, group, risk, active/archive, assignment actor, dan tabel append-only `access_audit_logs`.
- Katalog permission dari `app/Access/route-permission-matrix.php` disinkronkan idempoten;
  permission lama dinonaktifkan, bukan dihapus.
- Role `super_admin` diberi scope global agar Admin tetap dapat mengakses Koperasi dan HRIS;
  role sistem koperasi disediakan tanpa mengubah `Link.php`.
- Policy menolak role HRIS/global untuk akun anggota koperasi, self-escalation, role sistem,
  serta penghapusan Super Admin terakhir.

## Hasil verifikasi aktual

- Migration testing: status lama diselesaikan, `migrate`, `rollback -t 20260812010000`, lalu
  `migrate` ulang berhasil.
- Katalog menghasilkan 103 permission aktif: 54 cooperative dan 49 HRD.
- PHPUnit penuh: 100 test, 598 assertion, 5 skipped.
- Test fondasi Access + RBAC: 7 test, 14 assertion lulus.
- PHP lint dan `git diff --check` lulus.

## Handoff

Lanjutkan `16C-RUNTIME-ROUTE-DAN-NAVIGASI.md`. Jangan mengaktifkan feature flag dinamis atau
menghapus fallback legacy sebelum route dispatcher dan navigasi memiliki permission metadata.
