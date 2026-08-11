# Identitas Bersama, Role, dan Akses HRD

`depends_on: [02-FONDASI-MODUL-HRD]`

## Hasil akhir

Akun lama tetap dapat login, satu akun dapat mempunyai banyak role HRD, karyawan dapat berupa anggota atau nonanggota, dan semua modul memperoleh identitas/permission melalui service yang sama tanpa membaca `anggota.level` langsung.

## Status aktual: diteruskan dan dipenuhi oleh 04B/04C

Schema RBAC, permission gate, linking service, akun non-anggota, form tambah karyawan,
verifikasi/login HRD, dan isolasi akses koperasi sudah diteruskan melalui `04B`. Detail profil,
data ketenagakerjaan, dan assignment organisasi diteruskan melalui `04C`. Dokumen ini tetap
menjadi kontrak induk; status eksekusi terbaru mengikuti `04B`, `04C`, dan crosscheck PDF.

## Graphify dan konteks

```powershell
graphify query "login OTP session anggota level PegawaiController AnggotaController rekening identitas dan akses" --budget 4000
graphify path ".ProsesLogin()" "PegawaiController"
graphify explain "AnggotaNew"
```

Baca `app/Master.php`, `app/Model/AnggotaNew.php`, `app/PegawaiController.php`, `app/AnggotaController.php`, `app/Model/Rekening.php`, test login, dan kontrak kernel.

## Ownership

`owned_paths`:

- `app/HRD/Modules/Identity/**`
- `views/Pages/HRD/Identity/**`
- `tests/HRD/Identity/**`
- migration `20260810010000`–`20260810019999`

`forbidden_paths`: login lama, `Link.php`, `index.php`, sidebar/layout, controller/model anggota lama. Adaptasi login dan filter anggota dikerjakan `90` berdasarkan handoff.

## Schema dan data

Buat tabel:

- `hr_roles`: `id`, `code` unik, `name`, `workspace`, `is_system`, timestamps.
- `hr_permissions`: `id`, `code` unik, `name`, `description`.
- `hr_role_permissions`: pasangan unik role/permission, FK restrict.
- `hr_account_roles`: `idAnggota`, `role_id`, `effective_from`, `effective_until`, `assigned_by`, timestamps; pasangan aktif tidak boleh ganda.
- `hr_employees`: `id`, `idAnggota` unik/FK, `employee_number` unik, `employment_status`, `join_date`, `end_date`, `emergency_name`, `emergency_phone`, `tax_status`, `deleted_at`, timestamps.

`anggota` tetap menyimpan identitas/login. Untuk karyawan nonanggota, buat akun dengan `noAnggota = NULL`; jangan membuat nomor anggota atau saldo koperasi. `hr_employees` hanya menyimpan atribut hubungan kerja. Nama, kontak, KTP, NPWP, foto, rekening, dan tanda tangan dibaca dari account identity/rekening.

Seed role: `super_admin`, `ketua`, `bendahara`, `manager`, `employee`, `auditor`, `payroll_admin`. `LegacyLevelAdapter` harus menangani variasi data lama `Admin`, `Management`, dan `Manajemen` secara eksplisit. Seed permission hanya yang sudah didefinisikan manifest yang terpasang; seeder harus idempotent.

## Service dan permission

- `IdentityRepository`: membaca akun aman berdasarkan actor/employee, dengan DTO yang menyensor data sensitif.
- `EmployeeIdentityService`: membuat akun nonanggota + employee dalam satu transaction atau menghubungkan anggota yang sudah ada setelah pencocokan eksplisit.
- Pencocokan tidak boleh otomatis hanya berdasarkan nama. Gunakan `idAnggota` pilihan admin atau identifier terverifikasi seperti nomor pekerja/KTP dengan konfirmasi konflik.
- `RbacPermissionGate` mengimplementasikan contract kernel, memeriksa role aktif dan tanggal efektif.
- `LegacyLevelAdapter` hanya memetakan level lama ke role awal pada migrasi/seed; setelah itu authorization HRD membaca RBAC.
- Permission minimum: `hrd.workspace.access`, `hrd.employee.view`, `hrd.employee.manage`, `hrd.employee.sensitive`, `hrd.role.manage`, `hrd.audit.view`.
- Event: `hr.identity.employee.created`, `hr.identity.employee.linked`, `hr.rbac.role.assigned`, dan `hr.rbac.role.revoked`; payload hanya ID, role code, effective date, dan actor.

## Endpoint dan UI

- `GET HRD-Identity-Employees` dan detail berdasarkan permission.
- `POST HRD-Identity-Link` menghubungkan employee/account.
- `POST HRD-Identity-Roles` dan `DELETE HRD-Identity-Roles` hanya mengubah assignment, bukan menghapus role sistem.
- Form menandai jelas “anggota koperasi” atau “bukan anggota”, menampilkan konflik identifier, dan tidak mengekspos password.
- Seluruh route modul memakai prefix `HRD-Identity-*`.

## Langkah implementasi

1. Buat migration dan seed role dasar yang idempotent.
2. Implementasikan DTO/repository identity, employee service, lalu permission gate.
3. Tambahkan policy untuk link account, assignment role, expiry, dan self-escalation.
4. Buat manifest, endpoint, serta UI setelah service lulus unit test.
5. Siapkan adapter mapping level/filter anggota untuk handoff `90`; jangan pasang ke source lama sendiri.

## Kegagalan dan keamanan

- Tolak role berakhir, self-escalation, penghapusan role admin terakhir, dan assignment actor yang tidak punya `hrd.role.manage`.
- Jangan menyimpan password baru secara manual; gunakan alur akun/reset password yang ada melalui adapter integrasi.
- Employee yang sudah memiliki transaksi tidak dihapus; arsipkan dan pertahankan identity link.
- Unique/FK error diterjemahkan menjadi konflik yang dapat ditindaklanjuti.

## Acceptance criteria

- Anggota dapat menjadi employee tanpa duplikasi data pribadi.
- Employee nonanggota dapat login HRD tetapi tidak muncul sebagai anggota koperasi setelah adapter filter `90` dipasang.
- Satu akun dapat memiliki beberapa role aktif; role expired tidak memberi akses.
- Auditor read-only tidak dapat melakukan mutasi.
- Test meliputi duplicate employee number, linking conflict, role escalation, dan seed idempotent.

## Verifikasi dan handoff

Jalankan migration `up/down/up`, lint PHP, test Identity, dan `graphify update .`. Handoff harus menyertakan mapping level lama, daftar permission, serta perubahan filter anggota/login yang harus dilakukan hanya oleh `90`.
