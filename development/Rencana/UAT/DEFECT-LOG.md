# Defect Log UAT

| ID | Ditemukan | Scope | Severity | Ringkasan | Reproduksi | Owner | Status | Retest |
|---|---|---|---|---|---|---|---|---|
| UAT-000 | 2026-08-12 | 14H | low | request root `favicon.ico` 404 | buka HRD-ESS pada mobile | Engineering | fixed; favicon.svg 200 | 14H 9/9 |
| UAT-001 | 2026-08-12 | 99-coop-nav | medium | active `Beranda`/`Profil` tidak memiliki visual yang sama karena style navigasi koperasi tidak dimuat oleh layout global | buka `Beranda` lalu `Profil` sebagai Admin | Engineering | fixed; stylesheet navigasi bersama dimuat oleh layout dan state active diberi background/indikator kiri | retest agent-browser desktop + mobile |
| UAT-002 | 2026-08-12 | 99-karyawan-access | high | akun HRIS non-anggota yang membuka route koperasi lama ikut diarahkan ke `Logout`, sehingga sesi HRIS hilang | login sebagai employee, buka `/Beranda`, lalu buka `/HRD-Dashboard` | Engineering | fixed; route lama mengembalikan HTTP 403 tanpa menghapus sesi dan menyediakan tautan kembali ke HRIS | agent-browser: 403 `/Beranda`, `HRD-Dashboard` tetap HTML |
| UAT-003 | 2026-08-12 | 99-absensi | low | label jadwal menggandakan kata `Jadwal` dan tombol absensi disabled masih terlihat terlalu aktif | buka `HRD-Absensi` sebagai Karyawan pada `390x844` | Engineering | fixed; label menjadi `Nama jadwal` dan state disabled diberi opacity/filter yang jelas | agent-browser mobile + desktop; overflow 0 |
| UAT-004 | 2026-08-12 | 99-cuti-izin | medium | halaman ESS sebelumnya belum menyediakan flow izin, lampiran, dan ringkasan estimasi hari/saldo | buka `HRD-Leave` sebagai Karyawan | Engineering | controlled fixture pass; cuti dan izin berhasil disubmit serta disetujui Manager pada development; upload nyata dan UAT operator masih pending | `kjppt-uat-99-cuti-functional` + `kjppt-uat-99-cuti-manager`; artefak 13 Agustus 2026 |

Catatan harness login UAT (13 Agustus 2026): percobaan awal terlihat gagal karena selector
`@e3`/`@e6` tidak dikutip di PowerShell dan diperlakukan sebagai splatting. Selain itu,
`fetch('/ProsesLogin')` mengarah ke root host, bukan subfolder aplikasi. Dengan selector dikutip
dan URL `http://localhost/2024/panel.koperasi-ppt.com/ProsesLogin`, login UI berhasil dan
diarahkan ke `HRD-Dashboard`; tidak ada defect source login.

| UAT-005 | 2026-08-13 | 99-lembur | high | approval final Ketua mengembalikan HTTP 500 karena handler membaca tabel legacy `hr_salaries` yang tidak tersedia pada schema HRIS saat ini | submit lembur fixture, setujui Manager dan Bendahara, lalu setujui Ketua | Engineering | fixed; handler memakai snapshot kompensasi pada `hr_employees`, approval tiga tahap dan sinkronisasi status/amount lulus | agent-browser: `kjppt-uat-99-lembur-ketua`; PHPUnit workflow 6/6 |
| UAT-006 | 2026-08-13 | 99-dinas | high | halaman Perjalanan Dinas menjadi HTTP 500 setelah approval karena view memakai helper Laravel `route()` yang tidak tersedia pada MVC kustom | employee membuka `HRD-BusinessTrip` setelah approval final | Engineering | fixed; URL route HRD dibentuk mengikuti pola aplikasi (`NamaRoute?id=...`) | agent-browser `kjppt-uat-99-dinas-functional`; halaman employee approved/settled HTML |
| UAT-007 | 2026-08-13 | 99-dinas | high | settlement valid ditolak dan halaman verifikasi finance gagal karena service/query mencampur `idAnggota` dengan `hr_employees.id` serta join `e.nama` yang tidak ada | submit settlement sebagai employee dan buka `HRD-BusinessTrip-Verification` sebagai Bendahara | Engineering | fixed; scope trip memakai `hr_employees.id` dan nama karyawan melalui `anggota.nama` | agent-browser employee + Bendahara; submit/verify/print settlement lulus |
| UAT-008 | 2026-08-13 | 99-payroll | medium | service Payroll menerima periode yang tanggalnya bertumpang tindih sehingga dapat membuat dua draft untuk rentang yang sama | Admin membuat `PAY-OVERLAP-UAT` pada rentang 15 Agustus--14 September saat `PAY-2026-08-UAT` aktif | Engineering | fixed; validasi overlap dan kode periode dilakukan di dalam transaction, response 409 ramah | agent-browser `kjppt-uat-99-payroll-admin`; overlap tidak tersimpan |
| UAT-009 | 2026-08-13 | 99-payroll | medium | modal Kebijakan Payroll pada viewport 390px memotong footer aksi karena konten lebih tinggi dari viewport | Admin membuka `HRD-Payroll` pada mobile lalu membuka Atur Kebijakan Baru | Engineering | fixed; dialog/body memakai layout scrollable scoped pada view Payroll | agent-browser `kjppt-uat-99-payroll-admin`; footer Batal dan Simpan terlihat |
| UAT-010 | 2026-08-13 | 12-reporting-fixture | medium | seed awal memakai tanggal PHP UTC sehingga dashboard tidak menemukan absensi pada tanggal database lokal | jalankan fixture lalu buka `HRD-Reporting` pada hari yang berbeda antara UTC dan database | Engineering | fixed; fixture memakai `SELECT CURRENT_DATE` dari database sebagai tanggal bisnis | migration `20260813010000_hr_demo_fixtures` up/down/up; dashboard menampilkan 4 hadir dan 2 belum hadir |
| UAT-011 | 2026-09-05 | 20F-payroll-components | medium | suite HRD menemukan tiga permission komponen gaji belum ada pada `testing_db` | jalankan `vendor/bin/phpunit tests` | Engineering/DBA | closed for local gate 2026-09-06; test kini menerima `KJPPT_TEST_DB_NAME`, development memiliki seluruh permission, dan `testing_db` tidak diubah | untuk CI/UAT terisolasi, gunakan database disposable melalui `KJPPT_TEST_DB_NAME`; jangan memakai production |
| UAT-012 | 2026-09-06 | 99-payroll-components | high | periode payroll dengan fixture tanpa absensi menghasilkan potongan kekurangan jam sebesar seluruh basis gaji sehingga net negatif | hitung `PAY-2026-10-COMP-UAT` setelah assignment komponen efektif | HR/Bendahara + Engineering | open business decision; komponen, BPJS, dan shortage sudah teritemisasi, tetapi batas net minimum dan perlakuan absen penuh belum disepakati | setujui policy net minimum, grace/absen tanpa data, dan aturan potongan sebelum FIN-05C/FIN-06; jangan mengubah formula hanya untuk membuat demo hijau |

## Severity

- `critical`: kehilangan data, privilege escalation, payroll salah, atau aplikasi tidak dapat dipakai.
- `high`: alur utama gagal, data salah, atau akses role bocor.
- `medium`: fungsi alternatif tersedia tetapi membingungkan/inkonsisten.
- `low`: visual, copy, atau warning non-blocking.

Defect baru wajib menyertakan route, role, viewport, langkah minimal, expected/actual, dan bukti
tanpa data personal. Jangan menutup defect hanya karena screenshot terlihat baik; retest alur bisnis.
