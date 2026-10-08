# Redesign HRIS untuk Admin

`depends_on: [14D-REDESIGN-HRIS-KARYAWAN]`

## Status

`14E` selesai pada 12 Agustus 2026 untuk scope redesign visual dan regresi route. Domain
mutation, role matrix mendalam, dan UAT bisnis tetap tidak diubah oleh tahap visual ini.

## Hasil akhir

Dashboard, Karyawan, Organisasi, Workflow, Payroll draft, dan Reporting lebih ringkas,
terbaca, responsif, dan aman untuk data sensitif tanpa mengubah kontrak domain.

## Graphify dan konteks

```powershell
graphify query "HRD admin Dashboard Identity MasterData Workflow Payroll Reporting Blade tables forms permissions" --budget 4500
graphify path "IdentityController" "MasterDataController"
```

Baca handoff `14D`, view admin HRIS, manifest permission, dan endpoint contract terkait.
Muat skill redesign setelah Graphify.

## Ownership

`owned_paths`: view dan test UI Workspace Dashboard, Identity, MasterData, Workflow Inbox/
Notifications, Payroll, dan Reporting.

`forbidden_paths`: service/repository/calculator, schema, manifest route/permission, shell,
view karyawan tahap `14D`, dan workspace koperasi.

## Implementasi aktual

- Halaman Dashboard, Karyawan, Master Data, Workflow, Payroll, dan Reporting memakai wrapper
  `kj-page hrd-admin-page` agar spacing dan shell konsisten.
- Dashboard memakai `kj-panel`, `kj-eyebrow`, `kj-status`, dan `kj-state`.
- Daftar karyawan tetap menampilkan nomor pekerja, organisasi, status, filter, dan aksi utama.
- Tabel mobile memiliki indikator geser dan tidak memaksa kolom sempit.
- Tidak ada perubahan endpoint, payload, permission, tabel database, atau business logic.

## Verifikasi

- `npm --prefix development run browser:hrd-admin -- --workers=1`: 3/3 lulus pada desktop, tablet, mobile.
- `npm --prefix development run browser:karyawan -- --workers=1`: 6/6 lulus pada desktop, tablet, mobile.
- `agent-browser` memeriksa Dashboard, Karyawan, Organisasi, Approval, Payroll, dan Reporting.
- PHPUnit dan lint penuh dijalankan kembali pada handoff `14H`.

## Batasan

Role matrix, mutation UAT, dan payroll final bukan bagian redesign. Fitur tersebut harus diuji
melalui acceptance domain pada tahap integrasi/UAT dan tidak boleh dinyatakan selesai dari
hasil visual saja.

## Handoff

Lanjutkan ke `14F-REDESIGN-KOPERASI-ANGGOTA.md`. Jangan mengubah endpoint atau business logic
sebagai bagian redesign.
