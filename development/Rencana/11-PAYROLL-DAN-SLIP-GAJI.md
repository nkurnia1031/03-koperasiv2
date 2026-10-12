# Payroll dan Slip Gaji

> **Status kanonis 12 Agustus 2026:** payroll masih draft. Adapter lembur approved dan
> settlement verified sudah idempotent. Admin dapat membuat policy versioned yang diaudit;
> BPJS, TER PPh21 Januari-November, dan potongan kekurangan jam dapat dihitung pada draft.
> Rekonsiliasi PPh21 Desember, finalisasi, slip PDF, pinjaman/kasbon, transfer bank, dan
> aktivasi produksi belum tersedia. Paragraf status bertanggal lebih lama di bawah adalah
> riwayat implementasi, bukan status terbaru.

> **UAT 13 Agustus 2026:** draft Payroll lulus controlled browser test pada Admin. Periode
> berhasil dibuat, tujuh karyawan dihitung menjadi status `review`, snapshot kompensasi,
> lembur approved, dan settlement verified tersimpan. Hitung ulang dua kali tidak menggandakan
> detail. Validasi periode bertumpang tindih ditambahkan dan diuji; pesan konflik tampil ramah
> tanpa exception SQL. Finalisasi, slip PDF, dan kebijakan produksi tetap **blocked** sampai
> formula, masking, cutoff, dan parallel run disetujui.

> Riwayat status 11 Agustus 2026: draft payroll sudah memiliki adapter read-only untuk lembur approved
> dan settlement dinas verified. Snapshot memakai source id/hash dan kalkulasi ulang bersifat
> idempotent. Finalisasi produksi, BPJS/PPh21, dan slip PDF belum diaktifkan sebelum UAT.
> Contract test adapter periode payroll juga lulus pada 12 Agustus 2026; fixture database nominal
> masih perlu disiapkan khusus untuk UAT.
> Fixture database UAT kini sudah ditambahkan dan menguji kalkulasi dua kali tanpa duplikasi.
> Browser UAT juga berhasil memproses fixture lembur dan klaim dinas; record sementara dibersihkan
> setelah pengujian.
> UAT policy read-only 12 Agustus 2026 menampilkan 3 komponen, BPJS/PPh21 nonaktif, dan finalisasi
> terkunci pada desktop/mobile. Tidak ada endpoint finalisasi yang dipublikasikan.
> Hak akses Payroll 12 Agustus 2026: Bendahara mendapat `hrd.payroll.prepare` untuk draft/review,
> tetapi tidak mendapat `hrd.payroll.finalize` atau `hrd.payroll.policy.manage`. Aksi pembuatan periode
> dicatat sebagai `hr.payroll.period.created` pada `hr_audit_logs`.

> Status: **fondasi payroll draft selesai (8 Agustus 2026)**. Komponen, policy versioned,
> periode, payroll/detail/snapshot, kalkulator draft, endpoint, dan UI review tersedia.
> Finalisasi, BPJS/PPh21, input lembur/cuti/dinas yang sudah disetujui, slip PDF, dan transfer
> tetap dinonaktifkan sampai kebijakan produksi disetujui pada UAT.

> **Keputusan domain 11 Oktober 2026:** formula komponen, tanggal efektif, alokasi lembur
> terlambat, dan revisi snapshot mengacu pada
> [`26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md`](26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md). Keputusan baru
> mengesampingkan detail lama yang bertentangan, tetapi tidak mengaktifkan payroll final.
>
> Revisi client 10 Agustus 2026 terdokumentasi di `development/Rencana/Revisi-Dinas-Lembur.md`.
> Approved overtime dan verified claim dinas harus menjadi input payroll/tagihan secara
> idempotent, tetapi payroll final tetap tidak diaktifkan sebelum UAT kebijakan.

`depends_on: [07-ABSENSI-DAN-JADWAL-KERJA, 08-CUTI-DAN-IZIN, 09-LEMBUR, 10-PERJALANAN-DINAS-DAN-SETTLEMENT]`

## Hasil akhir

Payroll dapat membuat periode, mengambil snapshot input yang telah disetujui, menghitung pendapatan/potongan secara reproducible, direview, difinalkan, dan menghasilkan slip gaji PDF. Tidak ada transfer bank otomatis pada versi pertama.

## Graphify dan konteks

```powershell
graphify query "simpanan pinjaman rekening export PDF Excel transaction audit pola financial calculation" --budget 4000
graphify path "Rekening" ".exportXKSX()"
```

Baca contract output Attendance/Leave/Overtime/BusinessTrip, rekening identity, export/cetak, DB transaction, dan audit. Jangan memakai saldo simpanan koperasi sebagai tabel payroll; pinjaman koperasi hanya lewat adapter read-only terotorisasi bila disetujui UAT.

## Ownership

`owned_paths`:

- `app/HRD/Modules/Payroll/**`
- `views/Pages/HRD/Payroll/**`
- `development/tests/HRD/Payroll/**`
- `upload/hrd/payroll/.gitignore` bila slip disimpan
- migration `20260810090000`–`20260810099999`

`forbidden_paths`: Simpanan/Rekening/controller keuangan lama, modul sumber payroll, route/layout pusat.

## Schema

- `hr_salary_components`: code, name, type (`earning`,`deduction`), taxable, fixed/variable, active/deleted_at.
- `hr_employee_compensations`: employee_id, component_id, amount/formula key, effective_from/until, status.
- `hr_payroll_policies`: code, version, effective_from/until, config JSON tervalidasi, locked_at.
- `hr_payroll_periods`: code, start/end, attendance_cutoff, payment_date, status (`draft`,`calculating`,`review`,`final`,`cancelled`), policy_id, version.
- `hr_payrolls`: period_id, employee_id, gross, deductions, net, status, input_hash, calculated/finalized timestamps; unik period/employee.
- `hr_payroll_details`: payroll_id, component_id nullable, source_type/id nullable, description, quantity/rate nullable, amount signed, metadata snapshot aman.
- `hr_payroll_input_snapshots`: payroll_id, source, payload aman, source_version/hash, captured_at.
- `hr_payroll_adjustments`: employee_id, target_period, component, amount signed, reason, reference payroll nullable, approved_by/at.
- `hr_payslips`: payroll_id unik, file_path, file_hash, generated_at, version.
- `hr_loans` dan `hr_cash_advances` hanya bila brief dikonfirmasi: principal, schedule, balance, status; jangan menduplikasi pinjaman koperasi tanpa adapter keputusan UAT.

## Calculation pipeline

Gunakan pipeline eksplisit:

1. Validasi period/cutoff dan assignment aktif.
2. Ambil compensation bertanggal efektif.
3. Snapshot attendance, approved overtime, paid/unpaid leave, verified trip claim, adjustment, dan adapter potongan yang diaktifkan.
4. Hitung earning/deduction melalui calculator kecil per komponen.
5. Terapkan BPJS/PPh21 dari policy versioned yang disetujui client; jangan menanam angka regulasi di kode.
6. Rekonsiliasi `gross - deductions = net`, simpan hash input, masuk review.
7. Finalisasi dalam transaction dan kunci snapshot/detail; generate slip versioned.

Recalculation draft boleh mengganti hasil draft secara idempotent. Payroll final tidak diedit; koreksi menjadi adjustment periode berikut atau reversal berotorisasi.

## Endpoint, UI, permission

- Kelola component/policy/compensation, create/calculate/review/finalize period, employee breakdown, regenerate draft, download slip.
- Permission terpisah: `hrd.payroll.prepare`, `hrd.payroll.review`, `hrd.payroll.finalize`, `hrd.payroll.policy.manage`, `hrd.payroll.self`, `hrd.payroll.sensitive`.
- Segregation: preparer tidak otomatis finalizer; finalisasi meminta konfirmasi jumlah employee/gross/deduction/net.
- Slip: identitas KJPPT, nama/NIK/periode, earning, deduction, take-home pay, hash/reference, tanpa menampilkan data sensitif yang tidak perlu.
- Route memakai prefix `HRD-Payroll-*`. Event: `hr.payroll.calculated`, `hr.payroll.finalized`, `hr.payroll.adjustment.created`, dan `hr.payslip.generated`; payload event tidak memuat breakdown gaji.

## Langkah implementasi

1. Buat migration component/policy/compensation, lalu period/payroll/detail/snapshot/adjustment/slip.
2. Implementasikan calculator kecil per sumber dan orchestrator pipeline dengan fixed clock/policy fixture.
3. Tambahkan source adapter read-only untuk setiap modul dan idempotency/input hash.
4. Implementasikan review/finalize policy, transaction lock, audit, dan slip generator.
5. Buat manifest dan UI setelah golden calculation test lulus; feature flag payroll final default mati.

## Kegagalan dan keamanan

- Tolak period overlap, policy belum disetujui, input sumber belum locked/approved, source duplicate, net invalid menurut policy, dan finalisasi ulang.
- Seluruh list/detail payroll wajib scope permission; log/audit menyensor nilai bila viewer tidak punya sensitive permission.
- File slip lewat endpoint berizin dan tidak dapat ditebak.
- Jangan memanggil bank, WhatsApp, atau layanan pajak eksternal.

## Acceptance criteria

- Formula contoh brief menghasilkan earning/deduction/net yang dapat ditelusuri per detail.
- Lembur belum approved dan trip belum verified tidak masuk payroll.
- Recalculate input sama menghasilkan hash/hasil sama tanpa detail ganda.
- Policy baru tidak mengubah payroll lama; final tidak dapat diedit/hapus.
- Slip employee lain tidak dapat diakses; auditor read-only dapat melihat sesuai masking.
- Test mencakup attendance kurang, unpaid leave, overtime, claim, BPJS/PPh fixture, loan adapter off, concurrency finalization.

## Verifikasi dan handoff

Jalankan migration `up/down/up`, unit/golden calculation test, endpoint/authorization/finalization test, validasi PDF, lint, dan `graphify update .`. Handoff menyertakan formula trace, policy fixture yang jelas bukan kebijakan produksi, serta checklist data/kebijakan yang memblokir aktivasi payroll nyata.

### UAT draft 13 Agustus 2026

- `HRD-Payroll` menghasilkan HTML pada `1440x900` dan `390x844`; sidebar/bottom navigation,
  modal periode, tabel, dan pesan error tidak overflow.
- Admin membuat periode `PAY-2026-08-UAT` untuk 1--31 Agustus 2026. Periode masuk status
  `review` setelah kalkulasi dan menghasilkan 7 payroll rows.
- Snapshot tersedia untuk `employee_compensation`, `overtime_approved`, dan `trip_verified`.
  Fixture settlement verified Rp150.000 masuk satu kali; lembur approved dengan nominal fixture
  Rp0 tetap tercatat sebagai detail sumber.
- Hitung ulang kedua menghasilkan jumlah detail dan payroll rows yang sama; `input_hash` tetap
  menjadi jejak kalkulasi per karyawan.
- Periode overlap ditolak melalui UI dengan pesan yang menyebut kode dan rentang periode lama;
  tidak ada row `PAY-OVERLAP-UAT` yang tersimpan.
- Artefak: `development/tests/browser/artifacts/99-payroll-admin-1440.png`,
  `99-payroll-admin-390.png`, `99-payroll-admin-calculated-1440.png`, dan
  `99-payroll-policy-modal-390-fixed.png`.
- Backup development sebelum validasi: `D:\Laragon\backups\panel.koperasi-ppt.com\99-uat-payroll-before-validation-20260813.sql`.
  Finalisasi dan slip belum diuji karena endpoint memang belum dipublikasikan.
## Kebijakan Pajak, BPJS, dan Kekurangan Jam (tahap UAT)

Payroll kini menyimpan konfigurasi sebagai policy versioned melalui halaman Payroll Admin. Setiap simpan membuat versi baru dan dicatat ke `hr_audit_logs`; policy lama tidak ditimpa. BPJS dan potongan kekurangan jam default nonaktif.

Basis aturan yang dipakai untuk konfigurasi awal:

- JKN PPU: 5% dari upah, 4% pemberi kerja dan 1% pekerja; batas upah Rp12.000.000 sesuai informasi resmi BPJS Kesehatan.
- BPJS Ketenagakerjaan: JHT 5,7% (3,7% pemberi kerja, 2% pekerja), JP 3% (2% pemberi kerja, 1% pekerja), JKM 0,3% pemberi kerja. JKK bergantung tingkat risiko dan harus diatur sesuai klasifikasi perusahaan.
- PPh21 memakai tabel TER bulanan kategori A/B/C pada Januari-November sesuai PP 58/2023 dan
  PMK 168/2023. Kategori dibaca dari `hr_employees.tax_status` dengan fallback policy. Payroll
  Desember ditolak sampai rekonsiliasi tahunan Pasal 17 tersedia dan direview Bendahara.

Potongan kekurangan jam memakai target menit, pembagi upah per jam, dan basis gaji pokok+tunjangan tetap yang dapat diubah Admin. Attendance tidak dibulatkan diam-diam; detail potongan disimpan sebagai `attendance_shortage` pada payroll draft. Policy hanya berlaku untuk periode baru berdasarkan `effective_from`.

Implementasi sekarang memuat tabel TER bulanan kategori A/B/C dari lampiran resmi dan membaca `hr_employees.tax_status` (`TK/0`, `K/0`, dan seterusnya). Masa pajak terakhir/desember yang memerlukan rekonsiliasi tahunan Pasal 17 belum difinalisasi dan tetap harus melalui review Bendahara. Status `annual_article17` tidak boleh dipakai untuk produksi sebelum rekonsiliasi setahun dan bukti potong tersedia.

Rujukan resmi: [DJP—PMK 168/2023](https://www.pajak.go.id/sites/default/files/2024-02/PMK%20168%20Tahun%202023%20Tentang%20PPh%20Pasal%2021%20TER.pdf), [DJP—ketentuan TER](https://pajak.go.id/id/siaran-pers/perhitungan-pph-21-lebih-mudah-berikut-ketentuannya), [BPJS Kesehatan—JKN](https://web.bpjs-kesehatan.go.id/uploads/information/4bd28c6ea8f0220406f6eb93cfcd6e723.pdf), dan [BPJS Ketenagakerjaan—PU](https://www.bpjsketenagakerjaan.go.id/en/penerima-upah.html).
