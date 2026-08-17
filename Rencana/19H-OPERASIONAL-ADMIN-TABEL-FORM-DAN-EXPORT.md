# 19H — Operasional Admin, Tabel, Form, dan Export

`status: direncanakan`

`depends_on: [19D-PENDAFTARAN-ONBOARDING-DAN-PROFIL-ANGGOTA, 19E-DASHBOARD-ANGGOTA-SIMPANAN-DAN-SHU, 19F-PAKET-DAN-TABUNGAN-UMROH, 19G-SURAT-KUASA-DAN-DOKUMEN-TATA-KELOLA]`

## Hasil akhir

Operator dapat menyelesaikan pekerjaan harian melalui pola daftar, filter, detail, form,
konfirmasi, export, dan feedback yang konsisten tanpa kehilangan kepadatan informasi.

## Graphify dan skill

```powershell
graphify query "Controller Index IndexApi CRUD exportXKSX Komponen input DataTables cooperative admin pages permission" --budget 4500
graphify path "Controller.IndexApi" "Komponen.input"
```

Muat skill redesign terpin. Gunakan hasil setiap handoff domain; jangan membuka refactor baru.

## Ownership

`owned_paths`:

- komponen tabel/form/modal Koperasi yang dipakai minimal tiga domain;
- `assets/mine/kjppt-cooperative-admin.css`;
- view daftar Anggota, Pegawai/Pengurus/Pengawas, Simpanan, Umroh, dan dokumen Admin;
- adapter presentasi pada `app/Controller.php` hanya bila benar-benar shared;
- test render/data-grid/export Admin.

`forbidden_paths`: formula, ledger, migration baru, HRIS, auth/session, hardcode permission di
`Link.php`, dan generic CRUD rewrite massal.

## Kontrak operasional

- Toolbar standar: judul/jumlah, search, filter aktif, reset, tindakan utama, export.
- Kolom aksi tetap terjangkau; aksi permission-sensitive tidak dirender jika tidak diizinkan.
- Filter memiliki default aman, URL/state yang dapat dipahami, dan batas query.
- Form create/edit menunjukkan konteks, required/optional, error dekat input, unsaved warning,
  loading, dan hasil sukses.
- Bulk action hanya untuk operasi reversible/idempotent; keuangan dan penghapusan tidak boleh
  menjadi bulk action tanpa rencana bisnis khusus.
- Export memakai filter yang sama, metadata periode, format data benar, dan aman dari formula
  injection; nilai sensitif dimasking sesuai permission.

## Acceptance criteria

- Pola tabel/form konsisten tanpa menghilangkan field/aksi domain.
- Tidak ada query tanpa limit pada daftar besar atau request berulang yang tidak perlu.
- HTML/API/file response dan error status tetap benar.
- Browser Admin pada desktop/tablet/mobile dapat mencari, filter, detail, edit, batal, dan export.
- Regression memastikan akun non-Admin tidak memperoleh tombol atau endpoint sensitif.

## Verifikasi dan handoff

Lint, render/endpoint/permission/export tests, browser Admin dan Management, full PHPUnit,
`git diff --check`, dan `graphify update .`.
