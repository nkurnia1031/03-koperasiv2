# Graph Report - panel.koperasi-ppt.com  (2026-08-08)

## Corpus Check
- 274 files · ~400,542 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1329 nodes · 1891 edges · 223 communities (137 shown, 86 thin omitted)
- Extraction: 95% EXTRACTED · 5% INFERRED · 0% AMBIGUOUS · INFERRED: 94 edges (avg confidence: 0.8)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `a3363306`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- DB.php
- TabunganUmrohAdminController
- Crud
- TabunganUmrohController
- require
- AnggotaNew
- Master
- ModelNew
- Fungsi
- Controller
- JsonResponder
- `umroh_tabungan`
- HrdController
- UAT, Rollout, dan Handoff Operasional
- AttendanceFakeConnection
- MasterDataController.php
- 2026_07_IMPORT_ORDER.md
- PengawasController
- PegawaiController
- SessionsController
- HighlightsController
- JadwalUmrohController
- LogController
- Identitas Bersama, Role, dan Akses HRD
- Settings
- NotulenRapatAnggotaController
- NotulenRapatPengawasController
- NotulenRapatPengurusController
- PaketUmrohController
- html.blade.php
- AnjuranPejabatKoperasiController
- AnjuranPenjabatPemerintahLainnyaController
- CatatanKejadianPentingController
- SaranAnggotaController
- AnjuranPejabatKoperasi
- Crud.php
- AnjuranPenjabatPemerintahLainnya
- app\HRD\Contracts\PermissionGate
- HrValidationException.php
- Log
- IdentityController
- ModuleRegistry
- Workflow Approval, Audit, dan Notifikasi
- Audit Super App Karyawan KJPPT — Karyawan dan Absensi
- Repository Agent Policy
- ProsesLoginCurlTest
- self
- Phinx\Migration\AbstractMigration
- drawSQL-mysql-export-2023-03-22.sql
- Form2.blade.php
- 2023_03_koperasi_hartas.sql
- 2026_07_10_create_audit_tiket_tabungan_umroh.sql
- HrdResponse
- PengurusController
- Absensi dan Jadwal Kerja
- Anggota
- AttendanceRepository
- CatatanPengawasController
- InventarisController
- Cuti dan Izin
- SHUController
- SuratKeluarController
- out2.blade.php
- out.blade.php
- Anggota/CetakAll.blade.php
- Anggota/Form.blade.php
- Formulir2.blade.php
- upAkun.blade.php
- Daftar.blade.php
- Dashboard/CetakAll.blade.php
- Dashboard/Form.blade.php
- NotulenRapatAnggota/Index.blade.php
- NotulenRapatPengawas/Index.blade.php
- NotulenRapatPengurus/Index.blade.php
- Pengaturan/Index.blade.php
- Pages/ResetPass.blade.php
- SuratKuasaOnline/Anggota.blade.php
- AnggotaSudah.blade.php
- SuratKuasaOnline/Cetak.blade.php
- SuratKuasaOnline/Index.blade.php
- SuratMasukController
- `umroh_tabungan_tiket`
- Lembur
- Perjalanan Dinas dan Settlement
- Payroll dan Slip Gaji
- Integrasi Seluruh Modul dan Regresi Koperasi
- Master Karyawan dan Organisasi
- Workspace Switch dan Navigasi HRD
- Dashboard, Laporan, dan Export HRD
- Employee Self-Service (ESS)
- Kontrak Bersama Seluruh Modul HRD
- Fondasi Modular Monolith HRD
- Orkestrasi Pengembangan Workspace HRD
- MasterDataRepository
- CatatanPengawas
- JadwalUmroh
- HrdRuntime
- Inventaris
- UserSession
- Cara Memulai dan Menguji Workspace HRD
- 04B — Pulihkan Demo Tambah Karyawan
- DB
- SuratKuasaOnline
- CatatanKejadianPenting
- PaketUmroh
- Sessions
- SaranAnggota
- 04A — Koreksi Fondasi Runtime HRD
- 04C — Lengkapi Master Organisasi
- AttendanceService
- RequestNormalizer
- AnjuranPenjabatKoperasi
- IdentityRepository
- NotulenRapatPengurus
- AttendanceController
- Highlights
- CsrfGuard
- MasterDataController
- EmployeeInputValidator
- MasterControllerTest
- KernelTest.php
- PHPUnit\Framework\TestCase
- Upload
- NotulenRapatAnggota
- shu.php
- BukuTamu

## God Nodes (most connected - your core abstractions)
1. `ModelNew` - 45 edges
2. `Controller` - 44 edges
3. `TabunganUmrohAdminController` - 44 edges
4. `DB` - 38 edges
5. `Fungsi` - 34 edges
6. `TabunganUmrohController` - 28 edges
7. `AttendanceService` - 25 edges
8. `Master` - 24 edges
9. `HrdController` - 20 edges
10. `HrdResponse` - 20 edges

## Surprising Connections (you probably didn't know these)
- ``umroh_tabungan_perubahan`` --references--> ``umroh_tabungan``  [EXTRACTED]
  2026_07_10_create_tiket_tabungan_umroh.sql → 2026_07_05_create_paket_tabungan_umroh.sql
- ``umroh_tabungan_tiket`` --references--> ``umroh_tabungan``  [EXTRACTED]
  2026_07_10_create_tiket_tabungan_umroh.sql → 2026_07_05_create_paket_tabungan_umroh.sql
- `HrConflictException` --inherits--> `HrException`  [EXTRACTED]
  app/HRD/Contracts/HrConflictException.php → app/HRD/Contracts/HrException.php
- `HrdController` --references--> `RequestNormalizer`  [EXTRACTED]
  app/HRD/Http/HrdController.php → app/HRD/Http/RequestNormalizer.php
- `AttendanceController` --inherits--> `HrdController`  [EXTRACTED]
  app/HRD/Modules/Attendance/Controllers/AttendanceController.php → app/HRD/Http/HrdController.php

## Import Cycles
- None detected.

## Communities (223 total, 86 thin omitted)

### Community 2 - "Crud"
Cohesion: 0.09
Nodes (4): Crud, Anggota, Model, Verifikasi

### Community 4 - "require"
Cohesion: 0.07
Nodes (28): autoload, autoload-dev, psr-4, psr-4, description, homepage, name, app\\ (+20 more)

### Community 5 - "AnggotaNew"
Cohesion: 0.10
Nodes (3): AnggotaController, AnggotaNew, SuratKuasaOnlineController

### Community 7 - "ModelNew"
Cohesion: 0.10
Nodes (3): ModelNew, Rekening, SuratMasuk

### Community 10 - "JsonResponder"
Cohesion: 0.15
Nodes (5): HrConflictException, HrCsrfException, JsonResponder, HrException, Throwable

### Community 11 - "`umroh_tabungan`"
Cohesion: 0.27
Nodes (12): `anggota`, `umroh_jadwal_keberangkatan`, `umroh_paket`, `umroh_tabungan`, `umroh_tabungan_mutasi`, `umroh_tabungan_perubahan`, `umroh_tabungan_tiket`, `umroh_tabungan_tiket_pesan` (+4 more)

### Community 13 - "UAT, Rollout, dan Handoff Operasional"
Cohesion: 0.15
Nodes (12): Acceptance criteria, Data dan konfigurasi yang harus disetujui, Graphify dan konteks, Hasil akhir, Import dan seed, Kegagalan dan keamanan, Langkah implementasi, Ownership (+4 more)

### Community 15 - "MasterDataController.php"
Cohesion: 0.20
Nodes (3): AssignmentService, OrganizationService, TransactionManager

### Community 23 - "Identitas Bersama, Role, dan Akses HRD"
Cohesion: 0.15
Nodes (12): Acceptance criteria, Endpoint dan UI, Graphify dan konteks, Hasil akhir, Identitas Bersama, Role, dan Akses HRD, Kegagalan dan keamanan, Langkah implementasi, Ownership (+4 more)

### Community 29 - "html.blade.php"
Cohesion: 0.25
Nodes (7): Layout.head, Layout.js, Layout.sidebar.Admin, Layout.sidebar.Anggota, Layout.sidebar.HRD, Layout.sidebar.MobileCooperative, Layout.sidebar.tamu

### Community 35 - "Crud.php"
Cohesion: 0.12
Nodes (3): NotulenRapatPengawas, Simpanan, SuratKeluar

### Community 37 - "app\HRD\Contracts\PermissionGate"
Cohesion: 0.12
Nodes (5): app\HRD\Contracts\PermissionGate, NavigationRegistry, app\HRD\Modules\Identity\Services\RbacPermissionGate, RbacPermissionGate, WorkspaceContext

### Community 42 - "Workflow Approval, Audit, dan Notifikasi"
Cohesion: 0.17
Nodes (11): Acceptance criteria, Endpoint dan UI, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Langkah implementasi, Ownership, Schema dan kontrak (+3 more)

### Community 43 - "Audit Super App Karyawan KJPPT — Karyawan dan Absensi"
Cohesion: 0.40
Nodes (4): Audit Super App Karyawan KJPPT — Karyawan dan Absensi, Data yang harus diisi HRD, Ditunda ke modul terkait, Sudah tersedia

### Community 46 - "self"
Cohesion: 0.07
Nodes (9): ParagonIE\EasyDB\EasyDB, self, EmployeeInputValidatorTest, IdentityContractTest, EmployeeAttendanceDatabaseTest, KernelTest, HrdPageRenderTest, HrdRuntimeTest (+1 more)

### Community 47 - "Phinx\Migration\AbstractMigration"
Cohesion: 0.07
Nodes (10): AwalMule, AddDeletedAtToUmrohPaket, AddDeletedAtToUmrohJadwalKeberangkatan, AddBrosurToUmrohPaket, HrIdentityRbac, HrMasterData, HrWorkspaceBootstrap, HrAttendanceDemo (+2 more)

### Community 48 - "drawSQL-mysql-export-2023-03-22.sql"
Cohesion: 0.50
Nodes (3): `anggota`, `rekening`, `varifikasi`

### Community 49 - "Form2.blade.php"
Cohesion: 0.50
Nodes (3): Pages.Anggota.shu, Pages.Anggota.upAkun, Komponen.input

### Community 50 - "2023_03_koperasi_hartas.sql"
Cohesion: 0.20
Nodes (9): `anggota`, `anjuran_pejabat_koperasi`, `anjuran_pejabat_pemerintah_lainnya`, `buku_tamu`, `catatan_kejadian_penting`, `catatan_pengawas`, `highlights`, `inventaris` (+1 more)

### Community 54 - "Absensi dan Jadwal Kerja"
Cohesion: 0.15
Nodes (12): Absensi dan Jadwal Kerja, Acceptance criteria, Endpoint dan UI, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Langkah implementasi, Ownership (+4 more)

### Community 59 - "Cuti dan Izin"
Cohesion: 0.17
Nodes (11): Acceptance criteria, Aturan bisnis, Cuti dan Izin, Endpoint, UI, permission, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Langkah implementasi (+3 more)

### Community 170 - "Lembur"
Cohesion: 0.17
Nodes (11): Acceptance criteria, Aturan bisnis, Endpoint, UI, dan dokumen, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Langkah implementasi, Lembur (+3 more)

### Community 172 - "Perjalanan Dinas dan Settlement"
Cohesion: 0.17
Nodes (11): Acceptance criteria, Endpoint, UI, dokumen, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Langkah implementasi, Ownership, Perjalanan Dinas dan Settlement (+3 more)

### Community 173 - "Payroll dan Slip Gaji"
Cohesion: 0.17
Nodes (11): Acceptance criteria, Calculation pipeline, Endpoint, UI, permission, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Langkah implementasi, Ownership (+3 more)

### Community 174 - "Integrasi Seluruh Modul dan Regresi Koperasi"
Cohesion: 0.17
Nodes (11): Acceptance criteria, Audit kontrak, Graphify dan konteks, Hasil akhir, Integrasi Seluruh Modul dan Regresi Koperasi, Integrasi wajib, Kegagalan dan keamanan, Langkah implementasi (+3 more)

### Community 175 - "Master Karyawan dan Organisasi"
Cohesion: 0.17
Nodes (11): Acceptance criteria, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Langkah implementasi, Master Karyawan dan Organisasi, Ownership, Schema (+3 more)

### Community 176 - "Workspace Switch dan Navigasi HRD"
Cohesion: 0.17
Nodes (11): Acceptance criteria, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Kontrak workspace, Langkah implementasi, Ownership, Status aktual: partial demo (+3 more)

### Community 177 - "Dashboard, Laporan, dan Export HRD"
Cohesion: 0.18
Nodes (10): Acceptance criteria, Dashboard, Dashboard, Laporan, dan Export HRD, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Langkah implementasi, Laporan dan export (+2 more)

### Community 178 - "Employee Self-Service (ESS)"
Cohesion: 0.18
Nodes (10): Acceptance criteria, Employee Self-Service (ESS), Graphify dan konteks, Hasil akhir, Keamanan, Komposisi ESS, Langkah implementasi, Ownership (+2 more)

### Community 179 - "Kontrak Bersama Seluruh Modul HRD"
Cohesion: 0.20
Nodes (9): Batas versi pertama, HTTP, validasi, dan error, Identitas, waktu, dan uang, Kontrak Bersama Seluruh Modul HRD, Kontrak manifest, Pengujian minimum, Status, penghapusan, dan audit, Struktur dan ownership (+1 more)

### Community 180 - "Fondasi Modular Monolith HRD"
Cohesion: 0.18
Nodes (10): Acceptance criteria, Fondasi Modular Monolith HRD, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Kontrak yang dibuat, Langkah implementasi, Ownership (+2 more)

### Community 181 - "Orkestrasi Pengembangan Workspace HRD"
Cohesion: 0.20
Nodes (9): Aturan file pusat, Definition of done per agent, Format handoff wajib, Orkestrasi Pengembangan Workspace HRD, Protokol agent, Status implementasi aktual (8 Agustus 2026), Sumber brief, Tujuan akhir (+1 more)

### Community 190 - "Cara Memulai dan Menguji Workspace HRD"
Cohesion: 0.22
Nodes (8): 1. Persiapan, 2. Admin melengkapi karyawan, 3. Login karyawan, 4. Absensi, 5. Endpoint utama, 6. Verifikasi, 7. Batas implementasi, Cara Memulai dan Menguji Workspace HRD

### Community 191 - "04B — Pulihkan Demo Tambah Karyawan"
Cohesion: 0.22
Nodes (8): 04B — Pulihkan Demo Tambah Karyawan, Endpoint dan kontrak, Graphify dan konteks, Hasil akhir dan acceptance criteria, Hasil implementasi aktual, Kegagalan, keamanan, verifikasi, Langkah implementasi, Ownership

### Community 200 - "04A — Koreksi Fondasi Runtime HRD"
Cohesion: 0.29
Nodes (6): 04A — Koreksi Fondasi Runtime HRD, Graphify dan konteks, Hasil akhir dan acceptance criteria, Kontrak, Ownership khusus, Verifikasi dan handoff

### Community 201 - "04C — Lengkapi Master Organisasi"
Cohesion: 0.33
Nodes (5): 04C — Lengkapi Master Organisasi, Graphify dan konteks, Hasil akhir dan acceptance criteria, Kontrak dan langkah implementasi, Ownership

### Community 202 - "AttendanceService"
Cohesion: 0.20
Nodes (4): AttendanceService, DataUrlImageStorage, app\HRD\Support\TransactionManager, DateTimeImmutable

### Community 205 - "IdentityRepository"
Cohesion: 0.14
Nodes (3): IdentityRepository, EmployeeIdentityService, RbacPermissionGate

### Community 215 - "KernelTest.php"
Cohesion: 0.19
Nodes (6): HrAuthorizationException, HrException, HrManifestException, HrValidationException, RouteRegistry, RuntimeException

### Community 216 - "PHPUnit\Framework\TestCase"
Cohesion: 0.21
Nodes (4): LegacyLevelAdapter, PHPUnit\Framework\TestCase, AttendanceContractTest, MasterDataContractTest

## Knowledge Gaps
- **248 isolated node(s):** ``anggota``, ``anjuran_pejabat_koperasi``, ``anjuran_pejabat_pemerintah_lainnya``, ``buku_tamu``, ``catatan_kejadian_penting`` (+243 more)
  These have ≤1 connection - possible missing edges or undocumented components.
- **86 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `DB.php`, `AnggotaNew`, `PegawaiController`, `SessionsController`, `HighlightsController`, `JadwalUmrohController`, `LogController`, `NotulenRapatAnggotaController`, `NotulenRapatPengawasController`, `NotulenRapatPengurusController`, `PaketUmrohController`, `AnjuranPejabatKoperasiController`, `AnjuranPenjabatPemerintahLainnyaController`, `CatatanKejadianPentingController`, `SaranAnggotaController`, `CatatanPengawasController`, `InventarisController`, `SHUController`, `SuratKeluarController`, `SuratMasukController`?**
  _High betweenness centrality (0.101) - this node is a cross-community bridge._
- **Why does `DB` connect `DB` to `DB.php`, `TabunganUmrohAdminController`, `TabunganUmrohController`, `AnggotaNew`, `Fungsi`, `Controller`, `SessionsController`, `JadwalUmrohController`, `Anggota`, `Upload`, `PaketUmrohController`?**
  _High betweenness centrality (0.062) - this node is a cross-community bridge._
- **Why does `ModelNew` connect `ModelNew` to `DB.php`, `AnggotaNew`, `Settings`, `AnjuranPejabatKoperasi`, `Crud.php`, `AnjuranPenjabatPemerintahLainnya`, `Log`, `CatatanPengawas`, `JadwalUmroh`, `Inventaris`, `UserSession`, `SuratKuasaOnline`, `CatatanKejadianPenting`, `PaketUmroh`, `Sessions`, `SaranAnggota`, `AnjuranPenjabatKoperasi`, `NotulenRapatPengurus`, `Highlights`, `NotulenRapatAnggota`, `shu.php`, `BukuTamu`?**
  _High betweenness centrality (0.055) - this node is a cross-community bridge._
- **Are the 35 inferred relationships involving `DB` (e.g. with `.CRUD()` and `.Profil()`) actually correct?**
  _`DB` has 35 INFERRED edges - model-reasoned connections that need verification._
- **Are the 13 inferred relationships involving `Fungsi` (e.g. with `.CRUD()` and `.Form()`) actually correct?**
  _`Fungsi` has 13 INFERRED edges - model-reasoned connections that need verification._
- **What connects ``anggota``, ``anjuran_pejabat_koperasi``, ``anjuran_pejabat_pemerintah_lainnya`` to the rest of the system?**
  _248 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `TabunganUmrohAdminController` be split into smaller, more focused modules?**
  _Cohesion score 0.13424947145877378 - nodes in this community are weakly interconnected._