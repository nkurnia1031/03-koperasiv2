# Graph Report - panel.koperasi-ppt.com  (2026-08-08)

## Corpus Check
- 274 files · ~400,549 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1327 nodes · 1938 edges · 221 communities (139 shown, 82 thin omitted)
- Extraction: 93% EXTRACTED · 7% INFERRED · 0% AMBIGUOUS · INFERRED: 129 edges (avg confidence: 0.8)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `9a8f7085`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- TabunganUmrohAdminController
- Crud
- TabunganUmrohController
- require
- Anggota
- Master
- ModelNew
- Fungsi
- Controller
- HrdRuntime
- `umroh_tabungan`
- HrdController
- UAT, Rollout, dan Handoff Operasional
- AttendanceFakeConnection
- TransactionManager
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
- PermissionGate.php
- RbacPermissionGate
- app/Anggota.php
- DB
- ModuleRegistry
- Workflow Approval, Audit, dan Notifikasi
- Audit Super App Karyawan KJPPT — Karyawan dan Absensi
- Repository Agent Policy
- PHPUnit\Framework\TestCase
- self
- Phinx\Migration\AbstractMigration
- drawSQL-mysql-export-2023-03-22.sql
- Form2.blade.php
- 2023_03_koperasi_hartas.sql
- 2026_07_10_create_audit_tiket_tabungan_umroh.sql
- HrdResponse
- PengurusController
- Absensi dan Jadwal Kerja
- HrdRuntime.php
- SuratKeluar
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
- EmployeeIdentityService
- Inventaris
- UserSession
- Cara Memulai dan Menguji Workspace HRD
- 04B — Pulihkan Demo Tambah Karyawan
- SimpananController
- Simpanan
- CatatanKejadianPenting
- PaketUmroh
- Sessions
- SaranAnggota
- 04A — Koreksi Fondasi Runtime HRD
- 04C — Lengkapi Master Organisasi
- AttendanceService
- HrdRuntimeTest
- KernelTest
- IdentityRepository
- NotulenRapatPengurus
- AttendanceController
- Rekening
- CsrfGuard
- MasterDataController
- EmployeeInputValidator
- MasterControllerTest
- KernelTest.php
- IdentityContractTest.php
- Upload
- HrdPageRenderTest

## God Nodes (most connected - your core abstractions)
1. `DB` - 63 edges
2. `Controller` - 46 edges
3. `ModelNew` - 45 edges
4. `TabunganUmrohAdminController` - 44 edges
5. `Fungsi` - 41 edges
6. `TabunganUmrohController` - 28 edges
7. `AttendanceService` - 25 edges
8. `Master` - 24 edges
9. `Crud` - 23 edges
10. `HrdController` - 20 edges

## Surprising Connections (you probably didn't know these)
- ``umroh_tabungan_perubahan`` --references--> ``umroh_tabungan``  [EXTRACTED]
  2026_07_10_create_tiket_tabungan_umroh.sql → 2026_07_05_create_paket_tabungan_umroh.sql
- ``umroh_tabungan_tiket`` --references--> ``umroh_tabungan``  [EXTRACTED]
  2026_07_10_create_tiket_tabungan_umroh.sql → 2026_07_05_create_paket_tabungan_umroh.sql
- `HrAuthorizationException` --inherits--> `HrException`  [EXTRACTED]
  app/HRD/Contracts/HrAuthorizationException.php → app/HRD/Contracts/HrException.php
- `AnggotaController` --inherits--> `Controller`  [EXTRACTED]
  app/AnggotaController.php → app/Controller.php
- `AnjuranPejabatKoperasiController` --inherits--> `Controller`  [EXTRACTED]
  app/AnjuranPejabatKoperasiController.php → app/Controller.php

## Import Cycles
- None detected.

## Communities (221 total, 82 thin omitted)

### Community 2 - "Crud"
Cohesion: 0.09
Nodes (4): Crud, Anggota, Model, Verifikasi

### Community 4 - "require"
Cohesion: 0.07
Nodes (28): autoload, autoload-dev, psr-4, psr-4, description, homepage, name, app\\ (+20 more)

### Community 5 - "Anggota"
Cohesion: 0.06
Nodes (5): Anggota, AnggotaController, AnggotaNew, SuratKuasaOnline, SuratKuasaOnlineController

### Community 7 - "ModelNew"
Cohesion: 0.10
Nodes (3): BukuTamu, ModelNew, SuratMasuk

### Community 10 - "HrdRuntime"
Cohesion: 0.16
Nodes (4): HrdRuntime, RequestNormalizer, JsonResponder, Throwable

### Community 11 - "`umroh_tabungan`"
Cohesion: 0.27
Nodes (12): `anggota`, `umroh_jadwal_keberangkatan`, `umroh_paket`, `umroh_tabungan`, `umroh_tabungan_mutasi`, `umroh_tabungan_perubahan`, `umroh_tabungan_tiket`, `umroh_tabungan_tiket_pesan` (+4 more)

### Community 13 - "UAT, Rollout, dan Handoff Operasional"
Cohesion: 0.15
Nodes (12): Acceptance criteria, Data dan konfigurasi yang harus disetujui, Graphify dan konteks, Hasil akhir, Import dan seed, Kegagalan dan keamanan, Langkah implementasi, Ownership (+4 more)

### Community 15 - "TransactionManager"
Cohesion: 0.18
Nodes (3): AssignmentService, OrganizationService, TransactionManager

### Community 23 - "Identitas Bersama, Role, dan Akses HRD"
Cohesion: 0.15
Nodes (12): Acceptance criteria, Endpoint dan UI, Graphify dan konteks, Hasil akhir, Identitas Bersama, Role, dan Akses HRD, Kegagalan dan keamanan, Langkah implementasi, Ownership (+4 more)

### Community 29 - "html.blade.php"
Cohesion: 0.25
Nodes (7): Layout.sidebar.Admin, Layout.sidebar.Anggota, Layout.sidebar.HRD, Layout.sidebar.MobileCooperative, Layout.sidebar.tamu, Layout.head, Layout.js

### Community 35 - "Crud.php"
Cohesion: 0.12
Nodes (3): AnjuranPenjabatKoperasi, NotulenRapatAnggota, NotulenRapatPengawas

### Community 37 - "PermissionGate.php"
Cohesion: 0.17
Nodes (3): HrAuthorizationException, NavigationRegistry, WorkspaceContext

### Community 39 - "app/Anggota.php"
Cohesion: 0.14
Nodes (3): Highlights, Log, shu

### Community 41 - "ModuleRegistry"
Cohesion: 0.20
Nodes (3): HrdPageContext, ModuleRegistry, ModuleValidator

### Community 42 - "Workflow Approval, Audit, dan Notifikasi"
Cohesion: 0.17
Nodes (11): Acceptance criteria, Endpoint dan UI, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Langkah implementasi, Ownership, Schema dan kontrak (+3 more)

### Community 43 - "Audit Super App Karyawan KJPPT — Karyawan dan Absensi"
Cohesion: 0.40
Nodes (4): Audit Super App Karyawan KJPPT — Karyawan dan Absensi, Data yang harus diisi HRD, Ditunda ke modul terkait, Sudah tersedia

### Community 45 - "PHPUnit\Framework\TestCase"
Cohesion: 0.20
Nodes (4): PHPUnit\Framework\TestCase, AttendanceContractTest, MasterDataContractTest, ProsesLoginCurlTest

### Community 46 - "self"
Cohesion: 0.18
Nodes (3): self, EmployeeInputValidatorTest, WorkspaceContractTest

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

### Community 55 - "HrdRuntime.php"
Cohesion: 0.29
Nodes (5): HrConflictException, HrCsrfException, HrException, HrManifestException, RuntimeException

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
Cohesion: 0.08
Nodes (8): HrValidationException, AttendanceRepository, AttendanceService, LoginTargetResolver, DataUrlImageStorage, DateTimeImmutable, ParagonIE\EasyDB\EasyDB, EmployeeAttendanceDatabaseTest

## Knowledge Gaps
- **248 isolated node(s):** ``anggota``, ``anjuran_pejabat_koperasi``, ``anjuran_pejabat_pemerintah_lainnya``, ``buku_tamu``, ``catatan_kejadian_penting`` (+243 more)
  These have ≤1 connection - possible missing edges or undocumented components.
- **82 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `DB.php`, `Anggota`, `HrdRuntime`, `HrdController`, `PegawaiController`, `SessionsController`, `HighlightsController`, `JadwalUmrohController`, `LogController`, `NotulenRapatAnggotaController`, `NotulenRapatPengawasController`, `NotulenRapatPengurusController`, `PaketUmrohController`, `AnjuranPejabatKoperasiController`, `AnjuranPenjabatPemerintahLainnyaController`, `CatatanKejadianPentingController`, `SaranAnggotaController`, `CatatanPengawasController`, `InventarisController`, `SHUController`, `SuratKeluarController`, `SuratMasukController`?**
  _High betweenness centrality (0.113) - this node is a cross-community bridge._
- **Why does `DB` connect `DB` to `DB.php`, `SimpananController`, `TabunganUmrohAdminController`, `TabunganUmrohController`, `Anggota`, `Master`, `Fungsi`, `Controller`, `HrdController`, `AttendanceController`, `SessionsController`, `MasterDataController`, `HrdResponse`, `JadwalUmrohController`, `Upload`, `PaketUmrohController`?**
  _High betweenness centrality (0.110) - this node is a cross-community bridge._
- **Why does `ModelNew` connect `ModelNew` to `DB.php`, `Anggota`, `Settings`, `AnjuranPejabatKoperasi`, `Crud.php`, `AnjuranPenjabatPemerintahLainnya`, `app/Anggota.php`, `CatatanPengawas`, `JadwalUmroh`, `SuratKeluar`, `Inventaris`, `UserSession`, `Simpanan`, `CatatanKejadianPenting`, `PaketUmroh`, `Sessions`, `SaranAnggota`, `NotulenRapatPengurus`, `Rekening`?**
  _High betweenness centrality (0.060) - this node is a cross-community bridge._
- **Are the 60 inferred relationships involving `DB` (e.g. with `.CRUD()` and `.Profil()`) actually correct?**
  _`DB` has 60 INFERRED edges - model-reasoned connections that need verification._
- **Are the 20 inferred relationships involving `Fungsi` (e.g. with `.CRUD()` and `.Form()`) actually correct?**
  _`Fungsi` has 20 INFERRED edges - model-reasoned connections that need verification._
- **What connects ``anggota``, ``anjuran_pejabat_koperasi``, ``anjuran_pejabat_pemerintah_lainnya`` to the rest of the system?**
  _248 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `TabunganUmrohAdminController` be split into smaller, more focused modules?**
  _Cohesion score 0.13424947145877378 - nodes in this community are weakly interconnected._