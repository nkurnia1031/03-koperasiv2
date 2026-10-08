# 20B — Master komponen dan level gaji

## Hasil akhir

Admin berpermission dapat mengelola katalog komponen dan level untuk gaji pokok,
tunjangan jabatan, serta tunjangan transport. Admin dapat menambah BPJS, Jamsostek,
dan komponen `lainnya`; untuk dua komponen default tersedia nominal awal yang tetap
boleh diubah pada assignment karyawan.

## Prerequisite dan depends_on

- `20A-AUDIT-DAN-KONTRAK-SCHEMA-KOMPONEN-GAJI.md` selesai;
- `hr_salary_components`, `hr_employee_compensations`, `hr_permissions`, dan role HRD tersedia;
- `depends_on: [20A, 03-IDENTITAS-ROLE-DAN-AKSES, 11-PAYROLL-DAN-SLIP-GAJI]`.

## Graphify dan konteks

```powershell
graphify query "PayrollController module manifest hr_salary_components permissions migration service repository" --budget 2600
graphify explain "hr_salary_components"
```

Baca controller/module payroll, repository terkait, migration payroll, permission
registry, dan test authorization. Jangan membaca file view `20E`.

## Ownership

`owned_paths`:

- `app/HRD/Modules/Payroll/Components/**` untuk master service/repository/controller;
- `app/HRD/Modules/Payroll/module.php` hanya untuk route/permission/navigation komponen;
- `db/migrations/202609*_hr_salary_component_*` yang dibuat tahap ini;
- `development/tests/HRD/Payroll/Components/Master*`;
- kontrak endpoint di `development/Rencana/20B-API.md` bila diperlukan.

`forbidden_paths`: `PayrollCalculator.php`, `PayrollService.php`, file assignment
`20C`, semua view/CSS `20E`, `Link.php`, `index.php`, `.env`, dan migration yang
tidak berkaitan.

## Schema dan seed aman

- Tambah kolom/relasi yang disetujui `20A`; jangan membuat tabel duplikat untuk
  `hr_salary_components` atau `hr_employee_compensations`.
- Tambahkan level versioned untuk tiga category level. Level yang sudah dipakai
  hanya diarsipkan; tidak boleh dihapus atau mengubah histori.
- Tambahkan metadata assignment mode/category dengan default kompatibel terhadap
  data lama. Seed `position_allowance`, `transport_allowance`, `bpjs`, dan `jamsostek`
  bersifat idempotent serta tidak mengisi nominal employee secara massal.
- `other` dapat dibuat berkali-kali dengan code unik, tetapi admin tidak boleh
  menghapus component yang sudah dipakai assignment/payroll.

## Endpoint, permission, event

Route baru mengikuti envelope `status`, `message`, `data`, `errors`:

- `GET HRD-Payroll-Components` — halaman HTML untuk admin;
- `GET HRD-Payroll-Components-Api` — katalog/level terfilter;
- `POST HRD-Payroll-Component-CRUD` — create/update/archive master atau level;
- `GET HRD-Payroll-Component-Options-Api` — opsi level/preset aman untuk form assignment.

Permission minimal: `hrd.payroll.component.manage`, terpisah dari policy dan
finalize. Event audit: `hr.payroll.component.created`, `.updated`, `.archived`,
`.level.created`, `.level.updated`, `.level.archived`. Payload tidak memuat data
rahasia yang tidak dibutuhkan.

## Implementasi

1. Cek schema dan migration collision; buat migration up/down idempotent.
2. Buat validator code, category, amount non-negatif, effective date, dan overlap.
3. Buat repository query katalog/level/preset yang hanya mengambil data aktif untuk
   transaksi baru, tetapi histori tetap dapat dibaca.
4. Buat service transaksi untuk create/update/archive dan audit.
5. Daftarkan manifest route/permission satu kali; jangan edit `Link.php`.
6. Sediakan response error per field tanpa exception SQL mentah.

Route HTML komponen didaftarkan pada tahap ini agar kontraknya tersedia, tetapi
menu navigasi baru ditampilkan pada `20E` setelah view management tersedia. Ini
mencegah sidebar memiliki tautan mati selama tahap backend berjalan.

## Keamanan dan kegagalan

- Tolak duplicate code, level overlap, nominal negatif, tanggal terbalik, update
  pada versi yang sudah dipakai payroll, dan archive component yang masih direferensikan.
- Semua perubahan harus atomic; kegagalan audit wajib dicatat tanpa membocorkan nominal.
- Non-admin atau actor tanpa permission mendapat HTTP 403; CSRF invalid HTTP 419;
  konflik bisnis HTTP 409; validasi HTTP 422.

## Verifikasi dan handoff

Jalankan `php -l`, migration `up/down/up` pada database disposable, unit/service/
authorization test, endpoint JSON/HTML test, dan `graphify update .`. Handoff
menyertakan migration ID, route/permission, keputusan legacy, serta kontrak yang
dibutuhkan `20C` dan `20E`.
