# 04C — Lengkapi Master Organisasi

`depends_on: [04B-DEMO-TAMBAH-KARYAWAN]`

`status: selesai — 8 Agustus 2026`

## Hasil akhir dan acceptance criteria

Admin HRD dapat mengelola departemen, jabatan, grade, lokasi, jadwal, hari libur, detail karyawan, dan assignment bertanggal efektif. Archive/restore aman, histori tetap utuh, dan menu Organisasi sudah dipublikasikan.

Implementasi selesai pada modul MasterData. Migration `20260810021000_hr_master_data_hardening` menambahkan status archive/restore pada hari libur.

## Graphify dan konteks

```powershell
graphify query "HRD MasterData organisasi assignment effective archive restore detail karyawan" --budget 4000
```

Baca `00`, `01`, file ini, manifest/schema/repository/service MasterData, kontrak Identity, dan maksimal enam pola CRUD koperasi yang relevan.

## Ownership

`owned_paths`: MasterData module/view/test dan migration rentang MasterData. `forbidden_paths`: runtime 04A, login, sidebar pusat, modul 05+, transaksi koperasi.

## Kontrak dan langkah implementasi

- Pisahkan repository per aggregate; jangan generic CRUD.
- Sediakan list/detail/create/update/archive/restore dan assignment/transfer/promote dengan response contract 04A.
- Cegah cycle departemen/supervisor, overlap assignment, geofence invalid, dan hard delete data terpakai.
- Data identitas berasal dari Identity; data sensitif memerlukan permission khusus.
- Tambahkan UI mobile/desktop dengan state loading/empty/error dan publish satu menu Organisasi setelah siap.

Implementasikan service/validator dan test terlebih dahulu, lalu endpoint, UI, dan manifest menu. Verifikasi migration `up/down/up` pada testing, lint, seluruh test HRD, smoke browser, dan `graphify update .`. Handoff menerbitkan lookup/assignment contract untuk modul 05–11.
