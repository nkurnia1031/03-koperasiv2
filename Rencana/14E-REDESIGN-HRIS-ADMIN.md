# Redesign HRIS untuk Admin

`depends_on: [14D-REDESIGN-HRIS-KARYAWAN]`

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

## Verifikasi

Uji Super Admin/Manager/Payroll/Auditor, tambah-edit karyawan, master organisasi, workflow,
filter/export, permission denial, masking, dan empat viewport. Semua endpoint tetap sama.
