# Dashboard, Laporan, dan Export HRD

> Status: **vertical slice dan integrasi XLSX selesai (8 Agustus 2026)**. Dashboard operasional,
> laporan absensi dengan batas periode, permission reporting, dan builder XLSX aman dari
> formula injection tersedia. Dispatcher mendukung respons file dan route download XLSX
> absensi telah aktif. Fixture demo lintas modul ditambahkan pada 13 Agustus 2026 untuk
> membuat dashboard dan laporan dapat diverifikasi secara nyata. PDF, reporting domain lain,
> dan scope organisasi terperinci belum selesai.

`depends_on: [06-WORKSPACE-SWITCH-DAN-NAVIGASI, 07-ABSENSI-DAN-JADWAL-KERJA, 08-CUTI-DAN-IZIN, 09-LEMBUR, 10-PERJALANAN-DINAS-DAN-SETTLEMENT, 11-PAYROLL-DAN-SLIP-GAJI]`

## Hasil akhir

Ketua, Manager, Bendahara, HR/Payroll, dan Auditor memperoleh dashboard sesuai kewenangan serta laporan PDF/Excel yang konsisten, cepat, dan tidak membocorkan data sensitif.

## Fixture demo development

Migration `20260813010000_hr_demo_fixtures` menyediakan data sintetis untuk demo HRIS:

- master department, grade, jabatan, lokasi, dan jadwal kerja;
- absensi hadir, terlambat, belum hadir, pulang lebih cepat, serta bukti lembur;
- cuti yang sudah disetujui, cuti sakit yang menunggu approval, dan izin terlambat;
- lembur approved dengan kalkulasi 120 menit;
- perjalanan dinas berjalan dan settlement yang sudah diverifikasi;
- policy dan payroll draft, approval inbox, notifikasi, audit, serta outbox.

Dengan `HRD_DEMO_FIXTURES_ENABLED=true`, migration membuat atau menggunakan enam akun UAT
non-anggota dengan nomor pekerja `UAT-EMP-*`, lalu memberi role HRIS dan assignment demo. Akun
anggota koperasi (`noAnggota` terisi) selalu ditolak. Password akun baru dibuat acak dan tidak
ditampilkan; gunakan `Login as` Admin untuk demo. Semua row fixture dicatat di
`hr_demo_fixture_registry`, sehingga `up/down/up` dapat dilakukan tanpa menyentuh data koperasi.
Tanpa flag tersebut migration menjadi no-op dan aman untuk production biasa.

Pada database development, hasil rekonsiliasi setelah seed adalah: 7 karyawan aktif, 4 hadir,
2 belum hadir, 3 terlambat, 1 cuti berjalan, 1 dinas berjalan, dan 120 menit bukti lembur.
Backup sebelum reseed: `D:\Laragon\backups\panel.koperasi-ppt.com\before-demo-fixtures-reseed-20260813.sql`
(SHA-256 `A7E52F26C1D4C4B90214F7AC47B078A52280219DF2DAF020D1E57B78C97DE4BD`).

## Graphify dan konteks

```powershell
graphify query "Dashboard Master exportXKSX PhpSpreadsheet filter report cards access levels" --budget 3500
graphify path ".Dashboard()" ".exportXKSX()"
```

Baca dashboard/export proyek, manifest Navigation, query contract setiap modul, dan PhpSpreadsheet yang sudah terpasang. Jangan menulis query langsung ke private table bila modul menyediakan reporting/query service.

## Ownership

`owned_paths`:

- `app/HRD/Modules/Reporting/**`
- `views/Pages/HRD/Reporting/**`
- `development/tests/HRD/Reporting/**`
- migration `20260810100000`–`20260810109999` hanya untuk saved report/cache yang benar-benar diperlukan

`forbidden_paths`: `app/Controller.php`, dashboard/export koperasi, tabel domain lain, route/layout pusat.

## Dashboard

Widget minimum, difilter tanggal/lokasi/departemen sesuai permission:

- jumlah karyawan aktif;
- hadir, belum hadir, terlambat, izin, sakit, alfa, cuti, dinas hari ini;
- lembur hari ini dan biaya lembur periode;
- cuti/dinas berjalan;
- payroll periode terakhir: gross/deduction/net hanya untuk permission sensitif;
- approval menunggu untuk actor aktif.

Gunakan `DashboardQuery` yang menggabungkan DTO agregat dari modul. Hindari satu query raksasa atau memuat semua row ke PHP. Cache hanya untuk agregat mahal, key harus menyertakan scope/permission/filter dan TTL singkat.

## Laporan dan export

- Rekap karyawan/organisasi, absensi, keterlambatan, cuti/izin, lembur, dinas/settlement, payroll, dan audit.
- Filter standar: period, department, location, employee, status; default period terbatas agar query aman.
- Excel memakai PhpSpreadsheet: judul, metadata filter, header beku, autofilter, number/date format, lebar wajar, landscape bila perlu, dan streaming output.
- PDF menggunakan view cetak server-side dengan header organisasi, periode/filter, nomor halaman, generated at/by.
- Export besar memakai batas row dan, bila queue belum tersedia, meminta filter lebih sempit; jangan membangun queue framework baru.
- Permission: `hrd.dashboard.view`, `hrd.report.attendance`, `hrd.report.leave`, `hrd.report.overtime`, `hrd.report.trip`, `hrd.report.payroll`, `hrd.report.audit`, `hrd.report.export`.
- Route memakai prefix `HRD-Reporting-*` dan `HRD-Dashboard-*`. Modul ini mengonsumsi query/event domain tetapi tidak menerbitkan domain event; pembuatan export hanya dicatat sebagai audit.

## Langkah implementasi

1. Definisikan reporting DTO/query contract per modul dan permission scope.
2. Implementasikan agregasi dashboard dengan bounded date range dan cache key aman bila diperlukan.
3. Buat report query terpisah per domain, bukan switch besar satu controller.
4. Implementasikan exporter Excel/PDF bersama yang hanya menangani presentasi.
5. Tambahkan manifest, filter/UI, sample anonim, dan reconciliation test.

## Kegagalan dan keamanan

- Validasi sort/filter dengan allowlist; gunakan parameter binding.
- Formula injection Excel dicegah untuk nilai user yang diawali `=`, `+`, `-`, atau `@`.
- File export sementara tidak publik dan dihapus setelah response bila dibuat.
- Payroll/audit export perlu permission khusus; rekening/KTP/NPWP dimasking kecuali kolom benar-benar diperlukan dan diotorisasi.
- Empty state membedakan “tidak ada data” dan “tidak punya akses”.

## Acceptance criteria

- Widget berubah sesuai role/scope dan tidak memuat nilai payroll bagi Manager tanpa izin.
- Angka dashboard dapat direkonsiliasi dengan laporan sumber pada fixture yang sama.
- Excel terbuka tanpa warning, format uang/tanggal benar, filter tercantum, dan formula injection aman.
- Filter invalid/period terlalu besar menghasilkan pesan yang dapat ditindaklanjuti.
- Query test memastikan pagination/bounded range dan tidak memuat seluruh tabel.

## Verifikasi dan handoff

Jalankan lint, query/authorization/export test, buka sample XLSX/PDF, dan `graphify update .`. Handoff menyertakan daftar widget per role, query contract yang dipakai, sample export tanpa data produksi, dan batas row/period.
