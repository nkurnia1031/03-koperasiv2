# Graph Report - panel.koperasi-ppt.com  (2026-08-07)

## Corpus Check
- 236 files · ~257,530 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1083 nodes · 1447 edges · 197 communities (121 shown, 76 thin omitted)
- Extraction: 94% EXTRACTED · 6% INFERRED · 0% AMBIGUOUS · INFERRED: 90 edges (avg confidence: 0.8)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `4ed20ced`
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
- HrException
- Controller
- ModuleRegistry
- `umroh_tabungan`
- NotulenRapatPengurus
- UAT, Rollout, dan Handoff Operasional
- Rekening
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
- CatatanKejadianPenting
- JadwalUmroh
- app/Anggota.php
- Fungsi
- EmployeeIdentityService
- Workflow Approval, Audit, dan Notifikasi
- PaketUmroh
- Repository Agent Policy
- KernelTest
- SimpananController
- Phinx\Migration\AbstractMigration
- drawSQL-mysql-export-2023-03-22.sql
- Form2.blade.php
- 2023_03_koperasi_hartas.sql
- 2026_07_10_create_audit_tiket_tabungan_umroh.sql
- JsonResponder
- IdentityRepository
- Absensi dan Jadwal Kerja
- CsrfGuard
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
- KernelTest.php
- CatatanPengawas
- Simpanan
- PengurusController
- PermissionGate.php
- Inventaris
- UserSession
- DB
- Cara Mulai Pengembangan HRD
- IdentityController
- Upload
- HrManifestException.php
- MasterDataRepository
- SaranAnggota
- Sessions

## God Nodes (most connected - your core abstractions)
1. `DB` - 53 edges
2. `ModelNew` - 45 edges
3. `Controller` - 44 edges
4. `TabunganUmrohAdminController` - 44 edges
5. `Fungsi` - 41 edges
6. `TabunganUmrohController` - 28 edges
7. `Master` - 24 edges
8. `Crud` - 23 edges
9. `JadwalUmrohController` - 20 edges
10. `PaketUmrohController` - 20 edges

## Surprising Connections (you probably didn't know these)
- ``umroh_tabungan_perubahan`` --references--> ``umroh_tabungan``  [EXTRACTED]
  2026_07_10_create_tiket_tabungan_umroh.sql → 2026_07_05_create_paket_tabungan_umroh.sql
- ``umroh_tabungan_tiket`` --references--> ``umroh_tabungan``  [EXTRACTED]
  2026_07_10_create_tiket_tabungan_umroh.sql → 2026_07_05_create_paket_tabungan_umroh.sql
- `HrManifestException` --inherits--> `HrException`  [EXTRACTED]
  app/HRD/Contracts/HrManifestException.php → app/HRD/Contracts/HrException.php
- `AnggotaController` --inherits--> `Controller`  [EXTRACTED]
  app/AnggotaController.php → app/Controller.php
- `AnjuranPejabatKoperasiController` --inherits--> `Controller`  [EXTRACTED]
  app/AnjuranPejabatKoperasiController.php → app/Controller.php

## Import Cycles
- None detected.

## Communities (197 total, 76 thin omitted)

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

### Community 8 - "HrException"
Cohesion: 0.29
Nodes (5): HrAuthorizationException, HrConflictException, HrException, HrValidationException, RuntimeException

### Community 10 - "ModuleRegistry"
Cohesion: 0.07
Nodes (8): ModuleRegistry, ModuleValidator, LegacyLevelAdapter, PHPUnit\Framework\TestCase, IdentityContractTest, MasterDataContractTest, MasterControllerTest, ProsesLoginCurlTest

### Community 11 - "`umroh_tabungan`"
Cohesion: 0.27
Nodes (12): `anggota`, `umroh_jadwal_keberangkatan`, `umroh_paket`, `umroh_tabungan`, `umroh_tabungan_mutasi`, `umroh_tabungan_perubahan`, `umroh_tabungan_tiket`, `umroh_tabungan_tiket_pesan` (+4 more)

### Community 13 - "UAT, Rollout, dan Handoff Operasional"
Cohesion: 0.15
Nodes (12): Acceptance criteria, Data dan konfigurasi yang harus disetujui, Graphify dan konteks, Hasil akhir, Import dan seed, Kegagalan dan keamanan, Langkah implementasi, Ownership (+4 more)

### Community 15 - "TransactionManager"
Cohesion: 0.22
Nodes (3): AssignmentService, OrganizationService, TransactionManager

### Community 23 - "Identitas Bersama, Role, dan Akses HRD"
Cohesion: 0.17
Nodes (11): Acceptance criteria, Endpoint dan UI, Graphify dan konteks, Hasil akhir, Identitas Bersama, Role, dan Akses HRD, Kegagalan dan keamanan, Langkah implementasi, Ownership (+3 more)

### Community 29 - "html.blade.php"
Cohesion: 0.33
Nodes (5): Layout.sidebar.Admin, Layout.sidebar.Anggota, Layout.sidebar.tamu, Layout.head, Layout.js

### Community 35 - "Crud.php"
Cohesion: 0.12
Nodes (3): AnjuranPenjabatKoperasi, NotulenRapatAnggota, NotulenRapatPengawas

### Community 39 - "app/Anggota.php"
Cohesion: 0.14
Nodes (3): Highlights, Log, shu

### Community 42 - "Workflow Approval, Audit, dan Notifikasi"
Cohesion: 0.17
Nodes (11): Acceptance criteria, Endpoint dan UI, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Langkah implementasi, Ownership, Schema dan kontrak (+3 more)

### Community 47 - "Phinx\Migration\AbstractMigration"
Cohesion: 0.11
Nodes (7): AwalMule, AddDeletedAtToUmrohPaket, AddDeletedAtToUmrohJadwalKeberangkatan, AddBrosurToUmrohPaket, HrIdentityRbac, HrMasterData, Phinx\Migration\AbstractMigration

### Community 48 - "drawSQL-mysql-export-2023-03-22.sql"
Cohesion: 0.50
Nodes (3): `anggota`, `rekening`, `varifikasi`

### Community 49 - "Form2.blade.php"
Cohesion: 0.50
Nodes (3): Pages.Anggota.shu, Pages.Anggota.upAkun, Komponen.input

### Community 54 - "Absensi dan Jadwal Kerja"
Cohesion: 0.17
Nodes (11): Absensi dan Jadwal Kerja, Acceptance criteria, Endpoint dan UI, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Langkah implementasi, Ownership (+3 more)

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
Cohesion: 0.18
Nodes (10): Acceptance criteria, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Langkah implementasi, Master Karyawan dan Organisasi, Ownership, Schema (+2 more)

### Community 176 - "Workspace Switch dan Navigasi HRD"
Cohesion: 0.18
Nodes (10): Acceptance criteria, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Kontrak workspace, Langkah implementasi, Ownership, UI yang disiapkan (+2 more)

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
Cohesion: 0.20
Nodes (9): Acceptance criteria, Fondasi Modular Monolith HRD, Graphify dan konteks, Hasil akhir, Kegagalan dan keamanan, Kontrak yang dibuat, Langkah implementasi, Ownership (+1 more)

### Community 181 - "Orkestrasi Pengembangan Workspace HRD"
Cohesion: 0.22
Nodes (8): Aturan file pusat, Definition of done per agent, Format handoff wajib, Orkestrasi Pengembangan Workspace HRD, Protokol agent, Sumber brief, Tujuan akhir, Urutan dan paralelisasi

### Community 190 - "Cara Mulai Pengembangan HRD"
Cohesion: 0.18
Nodes (10): 1. Masuk ke folder proyek, 2. Siapkan environment, 3. Siapkan tabel dasar untuk testing, 4. Jalankan migration HRD, 5. Jalankan test dan lint, 6. Memahami hasil yang bisa dicoba, 7. Pemeriksaan Graphify, 8. Urutan pengembangan selanjutnya (+2 more)

## Knowledge Gaps
- **216 isolated node(s):** ``anggota``, ``rekening``, `name`, `description`, `homepage` (+211 more)
  These have ≤1 connection - possible missing edges or undocumented components.
- **76 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `Fungsi.php`, `Anggota`, `PegawaiController`, `SessionsController`, `HighlightsController`, `JadwalUmrohController`, `LogController`, `NotulenRapatAnggotaController`, `NotulenRapatPengawasController`, `NotulenRapatPengurusController`, `PaketUmrohController`, `AnjuranPejabatKoperasiController`, `AnjuranPenjabatPemerintahLainnyaController`, `CatatanKejadianPentingController`, `SaranAnggotaController`, `CatatanPengawasController`, `InventarisController`, `SHUController`, `DB`, `SuratKeluarController`, `SuratMasukController`?**
  _High betweenness centrality (0.116) - this node is a cross-community bridge._
- **Why does `DB` connect `DB` to `Fungsi.php`, `TabunganUmrohAdminController`, `Upload`, `TabunganUmrohController`, `Anggota`, `Master`, `Controller`, `SimpananController`, `SessionsController`, `JadwalUmrohController`, `PaketUmrohController`, `IdentityController`?**
  _High betweenness centrality (0.115) - this node is a cross-community bridge._
- **Why does `ModelNew` connect `ModelNew` to `Fungsi.php`, `Anggota`, `NotulenRapatPengurus`, `Rekening`, `Settings`, `AnjuranPejabatKoperasi`, `Crud.php`, `AnjuranPenjabatPemerintahLainnya`, `CatatanKejadianPenting`, `JadwalUmroh`, `app/Anggota.php`, `PaketUmroh`, `CatatanPengawas`, `SuratKeluar`, `Simpanan`, `Inventaris`, `UserSession`, `SaranAnggota`, `Sessions`?**
  _High betweenness centrality (0.087) - this node is a cross-community bridge._
- **Are the 50 inferred relationships involving `DB` (e.g. with `.CRUD()` and `.Profil()`) actually correct?**
  _`DB` has 50 INFERRED edges - model-reasoned connections that need verification._
- **Are the 20 inferred relationships involving `Fungsi` (e.g. with `.CRUD()` and `.Form()`) actually correct?**
  _`Fungsi` has 20 INFERRED edges - model-reasoned connections that need verification._
- **What connects ``anggota``, ``rekening``, `name` to the rest of the system?**
  _216 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `TabunganUmrohAdminController` be split into smaller, more focused modules?**
  _Cohesion score 0.13424947145877378 - nodes in this community are weakly interconnected._