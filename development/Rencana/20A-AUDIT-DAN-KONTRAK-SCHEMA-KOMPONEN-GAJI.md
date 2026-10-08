# 20A — Audit dan kontrak schema komponen gaji

## Hasil akhir

Dokumen kontrak yang memetakan schema payroll saat ini ke kebutuhan komponen gaji,
menetapkan keputusan legacy, relasi, effective dating, dan daftar migration yang
harus dibuat oleh `20B`/`20C`. Tahap ini tidak mengubah kode produksi atau database.

## Prerequisite dan depends_on

- `development/Rencana/11-PAYROLL-DAN-SLIP-GAJI.md`;
- `development/Rencana/01-KONTRAK-BERSAMA.md`;
- migration `hr_payroll` dan master employee yang sedang `up`;
- `depends_on: [03-IDENTITAS-ROLE-DAN-AKSES, 04-MASTER-KARYAWAN-DAN-ORGANISASI, 11-PAYROLL-DAN-SLIP-GAJI]`.

## Graphify dan konteks yang boleh dibaca

```powershell
graphify query "hr_salary_components hr_employee_compensations PayrollCalculator policy employee assignment effective date audit" --budget 2800
graphify path "hr_salary_components" "PayrollCalculator"
```

Baca maksimal: migration `20260810090000_hr_payroll`, `PayrollRepository`,
`PayrollCalculator`, `PayrollService`, `PayrollPolicyService`, model employee,
permission payroll, dan test payroll yang relevan. Jangan membaca atau mengubah
seluruh aplikasi.

## Ownership

`owned_paths`:

- `development/Rencana/20A-KONTRAK-SCHEMA-GAJI.md` atau artefak audit sejenis;
- `development/Rencana/COOPERATIVE/` hanya jika keputusan lintas domain perlu dicatat.

`forbidden_paths`:

- `app/`, `views/`, `assets/`, `db/migrations/`, `Link.php`, `.env`;
- `development/Rencana/20B-*` sampai `20F-*` milik agent masing-masing.

## Kontrak data

Pertahankan `hr_salary_components` sebagai katalog. Kontrak yang harus disepakati:

- component: `code`, `name`, `category` (`base_salary`, `position_allowance`,
  `transport_allowance`, `bpjs`, `jamsostek`, `other`), `type`, `taxable`,
  `assignment_mode` (`level` atau `employee_amount`), `active`, `deleted_at`;
- level: `component_id`, `level_code`, `level_name`, `amount`, `effective_from`,
  `effective_until`, `sort_order`, `active`, `deleted_at`;
- assignment: `employee_id`, `component_id`, `level_id` nullable, `amount`,
  `effective_from/until`, `status`, actor/audit metadata;
- assignment level wajib menyimpan amount efektif saat ditetapkan. Mengubah master
  level hanya membuat versi efektif baru atau mengarsipkan versi lama;
- BPJS dan Jamsostek tidak boleh dipaksa menjadi level. Default component boleh
  menyediakan nominal awal, lalu assignment per karyawan dapat meng-override;
- tiga nominal umum dihitung per component dari assignment aktif/riwayat yang
  berwenang, diurutkan berdasarkan frekuensi lalu nominal; jika data belum cukup,
  gunakan maksimal tiga preset default yang dikonfigurasi. Tidak ada limit nominal custom;
- `other` tidak memakai enum kode tetap selain kategori. Nama/kode baru harus unik,
  tervalidasi, dan diaudit;
- foreign key memakai `RESTRICT`; data yang pernah dipakai tidak dihapus permanen.

## Keputusan yang wajib dicatat

- Apakah BPJS/Jamsostek employee share menjadi deduction dan employer share hanya
  disclosure; jangan mencampur keduanya dalam net pay.
- Apakah `fixed_allowance`/`other_allowance` lama tetap legacy atau dimigrasikan
  setelah persetujuan Bendahara. Default: tetap legacy sampai UAT.
- Policy payroll tetap menjadi sumber formula; assignment hanya menyediakan input.
- Payroll final/draft terkunci tidak boleh membaca ulang nominal master tanpa snapshot.

## Langkah dan verifikasi

1. Buat peta tabel/kolom yang ada dan konflik nama migration.
2. Tulis keputusan legacy dan contoh data level tanpa nominal production.
3. Tinjau kontrak oleh pemilik payroll sebelum implementasi.
4. Jalankan pemeriksaan markdown, cek `phinx status -e development`, lalu `graphify update .`.

## Kegagalan dan keamanan

- Hentikan handoff jika schema tidak mendukung effective date, snapshot, atau audit.
- Jangan menjalankan migration, seed nominal production, atau mengubah data development.
- Jangan menyalin nominal gaji ke dokumen atau log audit publik.

## Handoff

Serahkan keputusan schema final, daftar tabel/kolom baru/alter, mapping legacy yang
belum disetujui, migration ID yang disarankan, serta blocker kepada `20B` dan `20C`.

