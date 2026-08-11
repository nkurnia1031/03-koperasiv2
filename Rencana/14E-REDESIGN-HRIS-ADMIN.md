# Redesign HRIS untuk Admin

`depends_on: [14D-REDESIGN-HRIS-KARYAWAN]`

## Status

`14E` masih parsial per 12 Agustus 2026. Dashboard admin sudah diperbaiki dengan hierarki
workspace/modul, status jumlah modul, affordance kartu, dan empty state berbasis design system.
Penyempurnaan detail tabel/form, regresi role lengkap, dan verifikasi browser ulang tetap pending.

## Hasil akhir

Dashboard, Karyawan, Organisasi, Workflow, Payroll draft, dan Reporting menjadi lebih ringkas,
terbaca, serta aman untuk data sensitif tanpa mengubah kontrak domain.

## Graphify dan konteks

```powershell
graphify query "HRD admin Dashboard Identity MasterData Workflow Payroll Reporting Blade tables forms permissions" --budget 4500
graphify path "IdentityController" "MasterDataController"
```

Baca handoff `14D`, view admin HRIS, manifest permission, dan endpoint contract terkait. Muat
skill redesign setelah Graphify.

## Ownership

`owned_paths`: view dan test UI Workspace Dashboard, Identity, MasterData, seluruh Workflow
Inbox/Notifications, Payroll, dan Reporting.

`forbidden_paths`: service/repository/calculator, schema, manifest route/permission, shell,
view karyawan tahap `14D`, dan workspace koperasi.

## Implementasi

- Dashboard memakai hierarchy berdasarkan keputusan/exception, bukan deretan kartu setara.
- Daftar Karyawan menampilkan nomor pekerja, organisasi, status, aksi utama, filter dan empty state.
- Pecah form panjang dengan section semantik; pertahankan field, payload, dan validasi backend.
- Tabel memiliki sticky action bila perlu, hierarchy mobile, loading/error/empty state, dan
  masking berdasarkan permission.
- Payroll tetap jelas sebagai draft; jangan menampilkan finalisasi/slip/transfer sebagai selesai.
- Hilangkan encoding rusak dan rapikan Blade satu-baris hanya pada file yang disentuh.

## Implementasi aktual tahap ini

- Halaman Dashboard, Karyawan, Master Data, Workflow, Payroll, dan Reporting memakai wrapper
  `kj-page hrd-admin-page` agar spacing dan shell konsisten.
- Dashboard memakai komponen `kj-panel`, `kj-eyebrow`, `kj-status`, dan `kj-state`; test render
  kini memverifikasi hero, daftar modul, dan empty-state contract.
- Tidak ada perubahan endpoint, payload, permission, tabel database, atau business logic.
- Browser smoke check berhasil pada Dashboard dan Karyawan desktop `1440x900` serta mobile
  `390x844`; tabel Karyawan tetap memakai horizontal scroll terkontrol.
- Bukti visual tersimpan di luar source sebagai `test-results/hrd-admin-dashboard-14e.png`,
  `test-results/hrd-admin-dashboard-14e-mobile.png`, dan `test-results/hrd-admin-karyawan-14e-mobile.png`.

## Verifikasi

Uji Super Admin/Manager/Payroll/Auditor, tambah-edit karyawan, master organisasi, workflow,
filter/export, permission denial, masking, dan empat viewport. Semua endpoint tetap sama.

Verifikasi terfokus yang sudah dijalankan:

- `vendor/bin/phpunit tests/HRD/Workspace/WorkspaceRenderTest.php tests/HRD/MasterData/MasterDataRenderTest.php tests/HRD/Workflow/WorkflowRenderTest.php tests/HRD/Reporting/ReportingContractTest.php tests/HRD/Payroll/PayrollContractTest.php` — lulus 5/5.
- `git diff --check` — lulus.
- Verifikasi browser ulang masih pending. Agent berikutnya wajib memakai `agent-browser` melalui
  `scripts/browser/Use-AdminSession.ps1` dan session `tests/browser/.auth/admin.json`; ketiadaan
  konektor browser in-app bukan alasan untuk melewati prosedur repository tersebut.

Handoff: tahap berikutnya dapat menutup 14E dengan verifikasi browser empat viewport dan role
matrix; setelah acceptance 14E lulus, lanjutkan 14F. Jangan mengubah endpoint atau business logic
sebagai bagian dari redesign.
