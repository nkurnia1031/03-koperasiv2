# Master Karyawan dan Organisasi

`depends_on: [03-IDENTITAS-ROLE-DAN-AKSES]`

## Hasil akhir

HR dapat mengelola profil pekerjaan, departemen, jabatan, grade, lokasi, struktur atasan, dan pola kerja tanpa menduplikasi data identitas akun.

## Status aktual: dokumen induk; implementasi dilengkapi oleh 04C

Schema dan service awal dari tahap ini telah dilengkapi oleh
`04C-LENGKAPI-MASTER-ORGANISASI.md`: CRUD master, detail, assignment bertanggal efektif,
histori, archive/restore, validasi overlap, endpoint, dan menu Organisasi tersedia. Gap data
sensitif dan UAT mengikuti `07A` serta `PDF-CROSSCHECK-2026-08-11.md`.

## Graphify dan konteks

```powershell
graphify query "PegawaiController anggota unit bagian nomorPekerja rekening pola CRUD ModelNew Controller" --budget 3500
graphify explain "PegawaiController"
```

Baca controller/view Pegawai lama sebagai referensi perilaku, model anggota/rekening, kontrak Identity, pola upload, dan maksimal enam file relevan lain. Jangan memperluas `PegawaiController` lama.

## Ownership

`owned_paths`:

- `app/HRD/Modules/MasterData/**`
- `views/Pages/HRD/MasterData/**`
- `development/tests/HRD/MasterData/**`
- migration `20260810020000`–`20260810029999`

`forbidden_paths`: `app/PegawaiController.php`, anggota/rekening lama, route/layout pusat, modul fitur lain.

## Schema

Buat master soft-deletable:

- `hr_departments`: code, name, parent_id nullable, manager_employee_id nullable, active/deleted_at.
- `hr_positions`: code, name, department_id nullable, level/rank, active/deleted_at.
- `hr_grades`: code, name, sort_order, active/deleted_at.
- `hr_work_locations`: code, name, address, latitude, longitude, geofence_radius_meter, timezone, active/deleted_at.
- `hr_work_schedules`: code, name, start_time, end_time, break_minutes, tolerance_minutes, crosses_midnight, active/deleted_at.
- `hr_schedule_days`: schedule_id, weekday, is_workday, start/end/break override nullable.
- `hr_holidays`: date, name, location_id nullable, is_collective_leave.
- `hr_employee_assignments`: employee_id, department_id, position_id, grade_id, location_id, supervisor_employee_id nullable, schedule_id, effective_from/until, employment_type (`permanent`, `contract`, `intern`), status.

Jangan meletakkan gaji pada assignment. Nilai kompensasi dimiliki Payroll. Satu employee hanya boleh memiliki satu assignment utama aktif pada tanggal yang sama.

## Service dan endpoint

- Repository per aggregate, bukan satu generic repository untuk semua tabel.
- `OrganizationService` mencegah siklus parent department dan supervisor.
- `AssignmentService` menutup assignment lama dan membuat record baru; histori tidak ditimpa.
- Endpoint list/detail/create/update/archive/restore untuk master, serta assign/transfer/promote untuk employee.
- Permission: `hrd.master.view`, `hrd.master.manage`, `hrd.assignment.view`, `hrd.assignment.manage`.
- Manifest menu mengelompokkan “Data Karyawan” dan “Organisasi”.
- Route memakai prefix `HRD-MasterData-*`. Event: `hr.assignment.changed` dan `hr.master.archived`, berisi entity/employee ID serta rentang efektif, bukan salinan identitas.

UI master menggunakan satu pola form/filter yang konsisten, tetapi jangan membangun form-builder generik. Detail karyawan menggabungkan identity DTO dan assignment aktif/histori.

## Langkah implementasi

1. Buat migration master dari tabel yang tidak bergantung dahulu, lalu FK assignment.
2. Implementasikan calendar, organization cycle, dan assignment overlap service sebagai unit terpisah.
3. Buat repository/query DTO untuk lookup dan histori efektif.
4. Tambahkan manifest, endpoint, form, filter, archive/restore, dan detail karyawan.
5. Publikasikan lookup/calendar contract untuk modul konsumen pada handoff.

## Kegagalan dan keamanan

- Master yang dipakai transaksi tidak hard-delete; arsip tidak memutus histori.
- Tolak geofence negatif/tidak wajar, rentang waktu invalid, assignment overlap, supervisor diri sendiri, serta cycle organisasi.
- Data rekening, NPWP, KTP hanya muncul dengan `hrd.employee.sensitive`.
- Import massal bukan scope modul ini; `99` menangani template/import rollout.

## Acceptance criteria

- HR dapat membuat organisasi dan employee assignment bertanggal efektif.
- Transfer/promosi mempertahankan histori dan hanya satu assignment aktif.
- Shift lintas tengah malam tersimpan tanpa manipulasi tanggal palsu.
- Master terarsip hilang dari pilihan transaksi baru tetapi tetap tampil di histori.
- Test mencakup cycle, overlap, archive referenced master, dan permission sensitive data.

## Verifikasi dan handoff

Jalankan migration `up/down/up`, lint, test MasterData, dan `graphify update .`. Handoff memuat DTO assignment aktif, lookup contract untuk modul Absensi/Cuti/Payroll, dan daftar data awal yang perlu diminta saat UAT.
