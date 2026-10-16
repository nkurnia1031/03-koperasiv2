# Handoff #31 - Auth-5 Pusatkan Role dan Permission

```text
task: #31 - Auth-5-Pusatkan-Pemeriksaan-Role-dan-Level
status: DONE
scope: Audit pemeriksaan role/level dan pemusatan keputusan permission koperasi + HRD; baseline semantik dari handoff #30.
files_changed:
  - router/Authorization/PermissionEvaluator.php
  - app/HRD/Contracts/RoleAuthorizationGate.php
  - app/Access/AccessPermissionGate.php
  - app/HRD/Modules/Workflow/Services/WorkflowService.php
  - app/HRD/Modules/Workflow/Repositories/WorkflowRepository.php
  - app/HRD/Modules/Workflow/Services/WorkflowServiceFactory.php
  - app/HRD/Modules/Workflow/Services/WorkflowService.php
  - app/HRD/Modules/ESS/Services/EmployeeSelfServiceFacade.php
  - app/HRD/Modules/Attendance/Controllers/AttendanceController.php
  - app/HRD/Modules/Payroll/Services/PayrollAdjustmentService.php
  - app/HRD/Modules/Payroll/Services/PayrollFinalizationService.php
  - app/HRD/Modules/Payroll/Services/PayrollService.php
  - app/HRD/Modules/Payroll/Components/Controllers/SalaryComponentController.php
  - app/Cooperative/Data/CooperativeDataPolicy.php
  - app/Cooperative/SuratKuasa/SuratKuasaService.php
  - app/SuratKuasaOnlineController.php
  - app/HRD/Modules/Identity/Services/LegacyLevelAdapter.php (dihapus; tidak memiliki pemanggil runtime/migrasi)
  - development/tests/Router/PermissionEvaluatorTest.php
  - development/tests/HRD/Workflow/WorkflowServiceAuthorizationTest.php
  - development/tests/HRD/Identity/IdentityContractTest.php
  - development/Rencana/03-IDENTITAS-ROLE-DAN-AKSES.md
  - development/Rencana/16B-FONDASI-RBAC-LINTAS-WORKSPACE.md
  - development/Rencana/16H-SENTRALISASI-AUTHORIZATION-DI-ROUTER.md
  - development/Rencana/ACCESS/HANDOFF-31-AUTH-5-PUSATKAN-ROLE-PERMISSION.md
diff_stat: worktree masih menggabungkan perubahan #28-#31; stat gabungan tidak diatribusikan sebagai stat #31. Tidak ada staging atau commit.
tests:
  - PASS: PHPUnit penuh pada tree akhir - 514 tests, 19.368 assertions, 25 skipped, 1 deprecation.
  - PASS: regresi terarah workflow/evaluator/database contract - 20 tests, 72 assertions.
  - PASS: npm.cmd run browser:access-security:fixture - setup sesi Admin 1/1, browser:access-role 9/9, browser:access-security 24/24.
  - PASS: git diff --check; ada peringatan normal Git soal normalisasi LF/CRLF pada worktree.
  - Migration database aplikasi tidak dijalankan. Tidak ada UAT manual atau perubahan production.
graphify: query task #31, fixture, dan workflow dijalankan; `graphify update .` exit 0 pada 2026-10-17, graph 11.086 nodes / 19.869 edges / 841 communities. Warning syntax lama: `EmployeeDocumentService.php:313` diekstrak parsial; tidak terkait task.
browser:
  - precondition: schema lokal disposable `kjppt_auth_2_member_route_28_test_20261016`; marker issue 28 tervalidasi, 108 tabel struktur, tidak menyalin record sumber. Seeder menyiapkan ulang role terbatas dan akun HRD sintetis.
  - interaction: login Admin sintetis; buka Role & Akses dan tes grant; login HRD sintetis dengan hanya `hrd.workspace.access`, buka dashboard lalu akses route karyawan; ubah anggota sintetis.
  - response: dashboard HRD 200 HTML; route karyawan 403 HTML. Aksi anggota sintetis menghasilkan respons sesuai kontrak dan tes memeriksa route publik/CRUD, method, dan CSRF.
  - feedback: assertion halaman/heading dan denial tampil pada DOM; tidak ada error runtime pada kasus yang diharapkan.
  - state result: grant role tetap aktif setelah reload; HRD dengan grant terbatas tidak dapat membuka route karyawan; pembaruan anggota fixture teramati.
  - persistence: Playwright membuka ulang halaman/form setelah perubahan dan memverifikasi data setelah refresh.
  - negative path: route tanpa grant memberi 403; guest, method salah, dan CSRF tidak valid diuji suite terkait.
  - screenshot: tidak dipakai sebagai bukti; suite memeriksa status, content-type, DOM, state, dan persistence. Tidak ada tes manual.
risiko: satu deprecation PHPUnit belum diisolasi; 25 tes skipped. Migrasi belum dicoba pada database aplikasi. Run Playwright awal tanpa reseed menemukan kredensial HRD sintetis basi; runner fixture terdokumentasi mengulang seeder dan seluruh suite lulus.
keputusan:
  - Route aktif melewati AuthorizationMiddleware; permission dan pemeriksaan role workflow diteruskan ke PermissionEvaluator di `/router`. Adapter koperasi/HRD hanya mendelegasikan.
  - Superadmin whitelist tetap melewati pemeriksaan permission umum, termasuk actor ID 0 setelah sesi terautentikasi. Method, CSRF, blocked/unregistered route, status bisnis, ownership, audit, dan konfirmasi tetap berlaku.
  - Grant non-superadmin tetap berasal dari assignment role dan permission dinamis. Query role actor mengembalikan seluruh role aktif; ESS workflow inbox memakai hasil terpusat itu.
  - `default_role_codes` adalah metadata baseline registry, bukan sumber keputusan runtime. `LegacyLevelAdapter` yang tidak dipakai dihapus.
  - Level akun yang tersisa hanya menjadi batas cohort/data koperasi, kelayakan identitas karyawan, atau tujuan workspace login. Ini bukan pemeriksaan authorization.
  - Pengecualian di evaluator pusat tetap tercatat: akses `coop.system.migration` untuk Admin aktif hanya sebelum superadmin pertama tersedia; dan `hrd.ess.self` untuk karyawan HRIS aktif tanpa assignment role. Employee separation tetap dapat membatasi akses HRIS.
review:
  - Standards: tidak menemukan isu tersisa; fake query menghormati SQL LIMIT dan adapter mati tidak punya pemanggil.
  - Spec: temuan ID-0 workflow ditutup; pengajuan ID 0 hanya untuk superadmin pusat, request/audit tetap menyimpan actor 0, dan validasi bisnis dipertahankan.
next: #32 selesai; bukti akhir dan batas verifikasi ada di [HANDOFF-32](HANDOFF-32-AUTH-6-HAPUS-DISPATCHER-LEGACY.md). Parent #26 tetap terbuka sebagai umbrella.
agy: not used - temporary direct-execution policy.
```

## Audit pemeriksaan role dan level

- `AuthorizationMiddleware` memeriksa sesi, status route, method, permission melalui `PermissionGate`, lalu CSRF sebelum dispatch. Evaluator permission runtime tunggal berada di `router/Authorization/PermissionEvaluator.php`; `AccessPermissionGate` dan `RbacPermissionGate` meneruskan keputusan ke evaluator itu.
- Keputusan role workflow juga memakai `RoleAuthorizationGate` yang diterapkan evaluator pusat. Query mengembalikan semua role aktif actor, bukan satu baris acak; inbox approval dan keputusan approval memakai sumber role yang sama.
- `SuperAdminResolver` menjadi sumber identitas superadmin berbasis whitelist. Actor ID `0` hanya dapat melewati gate bila sesi valid dan resolver mengenalinya sebagai superadmin. ID anggota untuk ownership anggota tetap harus positif.
- Pemeriksaan `level` yang tersisa pada query daftar anggota/pengurus adalah filter cohort dan eligibility data; `level_id` pada payroll adalah jenjang kompensasi. `LoginTargetResolver` hanya memilih halaman awal/workspace. Impersonation tetap membatasi target ke employee aktif.
- `LegacyLevelAdapter` tidak memiliki pemanggil aplikasi atau migration dan dihapus agar level akun tidak bisa dikira sebagai sumber grant. Pemetaan role default pada registry tetap sebagai metadata baseline; evaluator runtime tidak menggunakannya untuk mengizinkan request.
- Dua pengecualian sempit berada di dalam evaluator pusat dan dipertahankan: bootstrap Admin aktif untuk permission migrasi hanya saat belum ada superadmin aktif; serta self-service ESS untuk employee HRIS aktif tanpa seeded role. Keduanya harus tetap berada di gate pusat dan tidak boleh diperluas menjadi bypass umum.

## Keputusan untuk sesi berikutnya

#31 selesai. Issue #32 boleh mulai dengan handoff ini sebagai baseline; jangan mengulang audit #31. Tes manual tidak dibutuhkan karena Playwright tidak menyisakan pertanyaan kontekstual.
