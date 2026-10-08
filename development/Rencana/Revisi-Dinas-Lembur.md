# Revisi Dinas dan Lembur

Tanggal brief: 10 Agustus 2026  
Sumber revisi: `D:/Downloads/prompt-revisi-dinas-lembur.md`  
Baseline utama: `development/ref/Super App Karywan KJPPT.pdf`  
Referensi tambahan: `development/ref/lembur.pdf`, `development/ref/Trip_Settlement_REQ202604150130_0000038541.pdf`

## Status Audit

Tidak ditemukan file tunggal `Rencana.md` di root project. Audit dilakukan terhadap paket modular `development/Rencana/*.md`, terutama:

- `00-README-ORKESTRASI.md`
- `05-APPROVAL-AUDIT-DAN-NOTIFIKASI.md`
- `09-LEMBUR.md`
- `10-PERJALANAN-DINAS-DAN-SETTLEMENT.md`
- `11-PAYROLL-DAN-SLIP-GAJI.md`

Kesimpulan: modul Dinas dan Lembur sudah memiliki vertical slice, tetapi revisi client mengubah prioritas dan beberapa kontrak. Jangan langsung coding tanpa menyesuaikan rencana modul dan acceptance criteria.

## Status Implementasi 11 Agustus 2026

### DL-02 Dinas Reimburse Manual

Selesai pada scope vertical slice:

- field nama dinas dan kendaraan darat/laut/udara tersedia;
- form karyawan menjelaskan bahwa sistem tidak melakukan booking otomatis;
- upload multi-file dokumen perintah dinas tersedia dengan validasi tipe dan ukuran;
- admin dapat mengisi komponen biaya klaim manual;
- status klaim mengikuti `not_ready`, `manual_cost_ready`, `verified`, `returned`, dan `posted`;
- route cetak anggota dan route cetak verifikator dipisahkan berdasarkan permission;
- claim payroll hanya membaca settlement berstatus `verified`.

Verifikasi penuh upload melalui browser, approval end-to-end, dan posting claim ke payroll tetap
menjadi acceptance test lanjutan. DL-03 dan DL-04 belum dianggap selesai.

### DL-03 Lembur Dengan Perintah Manajemen

Vertical slice selesai pada scope backend/UI dasar:

- pengajuan wajib memiliki perintah lembur resmi yang aktif;
- bukti absensi check-in/check-out bersifat opsional dan hanya menjadi referensi bila tersedia;
- limit bulanan configurable dan dapat diubah Admin melalui halaman Rekapan Lembur;
- default limit tetap 60 jam per bulan;
- migration limit aman bila kolom sudah dibuat schema dasar;
- route monitoring/rekap dan SPKL tersedia;
- workflow revisi diarahkan ke Manager/Manajemen -> Bendahara -> Ketua KJPPT.

Acceptance browser pengajuan dengan/ tanpa order, rejection limit, timeline approval, dan
payload payroll masih harus diuji pada DL-03 browser follow-up. DL-04 Payroll Claim Adapter
belum dianggap selesai.

## Prinsip Pelaksanaan

- Ikuti aplikasi yang sudah ada: PHP MVC custom, BladeOne, MySQL, Phinx, manifest modul HRD.
- Jangan mengganti framework, membuat SPA, atau membuat engine booking/vendor.
- Tetap SOLID, DRY, KISS, YAGNI, low coupling, high cohesion, dan separation of concerns.
- Controller hanya HTTP orchestration; aturan bisnis berada di service/domain module.
- Approval tetap memakai module Workflow.
- Payroll hanya mengambil data yang sudah final/approved/verified melalui adapter read-only.
- Dokumen dan audit yang sudah menjadi dasar keputusan tidak boleh dihapus permanen.

## Baseline PDF

PDF `Super App Karywan KJPPT.pdf` menyebut:

- Dinas memiliki Nomor SPD, tujuan, tanggal berangkat, tanggal pulang, transport, hotel, uang harian.
- Approval Dinas: Manager, Bendahara I, Ketua.
- Output Dinas: Surat Perintah Dinas, rekap biaya, klaim.
- Lembur tidak boleh langsung dihitung; harus melalui approval.
- Flow Lembur di PDF: Karyawan, Manager, Bendahara, Admin Payroll.
- Modul approval umum juga menyebut Manager, Bendahara, Ketua KJPPT.
- Payroll mengambil Absensi, Lembur, Terlambat, Potongan, BPJS, PPh21, dan Slip Gaji.
- Lembur dari absensi hanya menjadi bukti untuk verifikasi klaim manual, bukan otomatis masuk gaji.

## Revisi Client

### Baru: Aplikasi Dinas

Form pengajuan karyawan harus sederhana:

- Nama dinas.
- Tanggal mulai.
- Tanggal selesai.
- Tujuan dinas.
- Kendaraan darat.
- Kendaraan laut.
- Kendaraan udara.
- Hotel.
- Upload dokumen perintah dinas, lebih dari satu file.

Sisi Admin menetapkan manual:

- Transport darat.
- Uang makan harian.
- Klaim pesawat.
- Klaim transport.
- Uang saku harian.

Aturan revisi:

- Sistem adalah reimburse penuh.
- Tidak ada pencarian atau booking otomatis untuk hotel, tiket pesawat, kendaraan, atau vendor.
- Karyawan booking sendiri di luar sistem.
- Setelah disetujui admin, data masuk ke sistem tagihan klaim dinas.
- Form dibuat sesederhana mungkin; hindari over-engineering.

### Revisi: Lembur

Form Lembur mengacu ke UI E-Overtime:

- Nama pekerja.
- Tanggal.
- Time In.
- Time Out.
- Jenis pekerjaan.
- Justifikasi.
- Pengawas.
- Submit.
- Rekap Lembur.
- Monitoring.

Aturan revisi:

- Lembur hanya bisa diajukan jika ada perintah lembur resmi dari manajemen.
- Approval otomatis berurutan: Manajemen, Bendahara, Ketua KJPPT.
- Rekap Lembur menghasilkan SPKL dalam bentuk PDF.
- Monitoring menampilkan posisi approval saat ini atau status reject beserta approver yang menolak.
- Lembur approved otomatis menjadi input payroll.
- Maksimal 60 jam per bulan.
- Limit 60 jam harus bisa diubah oleh Admin, bukan hardcode.

## Perbedaan Dengan Rencana Saat Ini

### Dinas

`10-PERJALANAN-DINAS-DAN-SETTLEMENT.md` sudah memuat aggregate trip, route, cost plan, settlement, payable/refundable, SPPD, dan verification. Ini sebagian cocok, tetapi revisi client meminta alur lebih manual dan sederhana.

Yang perlu disesuaikan:

- Tambahkan field "nama dinas" eksplisit. Schema sekarang memakai `purpose`, `trip_type`, `origin`, `destination`, dan `transport_mode`.
- Kendaraan darat, laut, udara perlu dimodelkan sebagai field/manual checklist atau detail transport, bukan satu `transport_mode` tunggal bila client ingin ketiganya terlihat.
- Upload dokumen perintah dinas multi-file harus jelas. Migration dokumen tersedia pada `20260810081000_hr_business_trip_documents.php`; tahap DL-02 menambahkan alur upload assignment document dari form karyawan.
- Biaya admin seperti uang makan harian, klaim pesawat, klaim transport, uang saku harian harus menjadi cost plan/claim manual yang diedit admin.
- `advance_amount`, payable/refundable, dan settlement tetap boleh ada, tetapi UI default jangan terasa seperti sistem advance/booking vendor.
- "Sistem tagihan klaim dinas" perlu kontrak eksplisit: apakah masuk Payroll, Accounts Payable internal, atau modul klaim terpisah.

### Lembur

`09-LEMBUR.md` sudah memuat request, rule, calculator, approval, PDF, dan payroll DTO. Namun ada benturan:

- Rencana lama menyebut workflow Manager -> Bendahara -> Admin Payroll.
- Revisi client meminta Manajemen -> Bendahara -> Ketua KJPPT.
- Migration `20260810072000_hr_overtime_workflow_limit.php` sudah mencoba mengubah workflow ke Manager -> Bendahara -> Ketua KJPPT.
- PDF baseline masih punya bagian yang menyebut Admin Payroll, jadi ini harus ditandai sebagai revisi client terbaru, bukan baseline lama.
- "Perintah lembur resmi dari manajemen" belum tampak sebagai schema terpisah. Saat ini request bisa diajukan dari form dengan alasan/project.
- Limit 60 jam/bulan sudah ada sebagai `maximum_minutes_per_month`, tetapi perlu UI admin dan migration hardening agar idempotent.
- Rekap Lembur route sekarang HTML; revisi meminta SPKL PDF. Boleh mulai dari HTML print-to-PDF jika sesuai pola project, tetapi label output harus "SPKL".
- Monitoring approval perlu menampilkan approver aktif, rejected by, returned by, dan timeline.

### Workflow

`05-APPROVAL-AUDIT-DAN-NOTIFIKASI.md` masih mencatat workflow awal Overtime: Manager -> Bendahara -> Admin Payroll dan Business Trip: Manager -> Bendahara. Revisi membutuhkan:

- Overtime: Manajemen/Manager -> Bendahara -> Ketua KJPPT.
- Business Trip: Manager -> Bendahara -> Ketua KJPPT, sesuai PDF dan revisi SPD.
- Scope siapa yang dianggap "Manajemen" harus dikonfirmasi. Untuk sementara gunakan role `manager` sebagai adapter.

### Payroll

`11-PAYROLL-DAN-SLIP-GAJI.md` sudah benar bahwa payroll mengambil input yang approved/verified. Revisi menegaskan:

- Lembur approved otomatis masuk input payroll.
- Klaim Dinas/SPD approved/verified masuk komponen payroll atau tagihan klaim.
- Payroll final tetap feature-disabled sampai UAT kebijakan.

## Rekomendasi Implementasi Bertahap

### Tahap DL-01: Hardening Kontrak Revisi

Owned paths:

- `development/Rencana/Revisi-Dinas-Lembur.md`
- `development/Rencana/05-APPROVAL-AUDIT-DAN-NOTIFIKASI.md`
- `development/Rencana/09-LEMBUR.md`
- `development/Rencana/10-PERJALANAN-DINAS-DAN-SETTLEMENT.md`
- `development/Rencana/11-PAYROLL-DAN-SLIP-GAJI.md`

Output:

- Semua rencana menyebut revisi client terbaru.
- Workflow yang bertentangan diberi catatan.
- Pertanyaan UAT terbuka terdokumentasi.

### Tahap DL-02: Dinas Reimburse Manual

Owned paths:

- `app/HRD/Modules/BusinessTrip/**`
- `views/Pages/HRD/BusinessTrip/**`
- `development/tests/HRD/BusinessTrip/**`
- migration `20260810080000` sampai `20260810089999`

Perubahan:

- Tambah field nama dinas.
- Dukung multi dokumen perintah dinas.
- Ubah UI agar form karyawan sederhana.
- Tambah panel admin untuk input biaya manual: transport darat, uang makan harian, klaim pesawat, klaim transport, uang saku harian.
- Sediakan status tagihan klaim dinas setelah disetujui/verifikasi.
- Pastikan tidak ada teks/UI yang mengesankan booking otomatis.

Acceptance:

- Karyawan dapat submit pengajuan dengan multi dokumen.
- Admin dapat mengisi biaya manual.
- Approval selesai menghasilkan SPPD/print dan claim record.
- Claim belum verified tidak masuk payroll/tagihan.

### Tahap DL-03: Lembur Dengan Perintah Manajemen

Owned paths:

- `app/HRD/Modules/Overtime/**`
- `views/Pages/HRD/Overtime/**`
- `development/tests/HRD/Overtime/**`
- migration `20260810070000` sampai `20260810079999`

Perubahan:

- Tambah konsep perintah lembur resmi dari manajemen, bisa sebagai tabel `hr_overtime_orders` atau status pre-approval ringan.
- Form submit lembur hanya aktif jika ada perintah yang valid untuk karyawan/tanggal tersebut.
- Field UI mengikuti: nama pekerja, tanggal, time in, time out, jenis pekerjaan, justifikasi, pengawas.
- Workflow final: Manajemen/Manager -> Bendahara -> Ketua KJPPT.
- Monitoring menampilkan step aktif dan hasil reject/return.
- Rekap Lembur menghasilkan SPKL PDF atau HTML print berlabel SPKL.
- Limit bulanan default 60 jam dan bisa diubah admin.

Acceptance:

- Tanpa perintah manajemen, karyawan tidak bisa submit lembur.
- Limit 60 jam/bulan ditolak dengan pesan ramah.
- Admin dapat mengubah limit tanpa edit kode.
- Approved overtime tampil sebagai input payroll eligible.

Status implementasi 11 Agustus 2026:

- Selesai untuk vertical slice admin: migration `20260810072000` dan `20260810073000`,
  form perintah lembur, limit bulanan configurable, route HTML Rekapan/SPKL, serta workflow
  Manager/Manajemen -> Bendahara -> Ketua.
- Smoke test browser Admin berhasil pada desktop dan mobile. Menu tetap tampil, halaman
  mengembalikan HTML, form order dan limit tersedia, dan viewport 390px tidak overflow.
- Temuan saat test: database development belum menerapkan migration `72000`/`73000`, sehingga
  query `hr_overtime_orders` gagal. Migration pending diterapkan; helper pengecekan kolom Phinx
  dinormalisasi ke `table()->hasColumn()` pada migration terkait agar dapat dijalankan.
- Belum dilakukan: submit pengajuan dari akun karyawan nyata, approval end-to-end, dan verifikasi
  payload payroll. Lanjutkan setelah tersedia fixture karyawan serta perintah lembur.

### Tahap DL-04: Payroll Claim Adapter

Owned paths:

- `app/HRD/Modules/Payroll/**`
- `development/tests/HRD/Payroll/**`

Perubahan:

- Adapter read-only mengambil overtime approved/payroll unlocked.
- Adapter read-only mengambil klaim dinas verified/posted.
- Snapshot payroll menyimpan source id, hash, dan status final.
- Tidak mengambil draft, in approval, rejected, returned, atau claim belum verified.

Acceptance:

- Lembur approved masuk draft payroll sekali saja.
- Klaim dinas verified masuk draft payroll/tagihan sekali saja.
- Recalculate tidak menggandakan detail.
- Payroll final tidak berubah saat source lama diubah.

Status implementasi 11 Agustus 2026:

- Adapter payroll sudah membaca lembur `approved` dan settlement dinas `verified` sebagai
  sumber read-only untuk draft payroll.
- Klaim dinas dibatasi pada rentang tanggal periode payroll, detail payroll menyimpan `source_id`,
  dan hash input mencakup kompensasi, policy, lembur, serta klaim dinas.
- Kalkulasi ulang draft mengganti detail dan snapshot lama dalam transaksi sehingga tidak menggandakan
  klaim. Source belum diubah menjadi `posted`; finalisasi/locking tetap menunggu kebijakan payroll.
- Halaman Payroll Admin berhasil diuji pada desktop dan mobile; HTML, navigasi, dan lebar 390px aman.
- Belum dilakukan: fixture payroll berisi lembur/klaim verified dan verifikasi nominal end-to-end.

Verifikasi adapter 12 Agustus 2026 menambahkan contract test dengan fixture DTO terisolasi.
Test memastikan batas periode diteruskan ke query dan klaim dipetakan ke
`VerifiedTripClaimForPayroll`. Fixture database UAT sekarang tersedia di
`development/tests/HRD/Payroll/PayrollClaimDatabaseTest.php`. Fixture dibuat otomatis pada `testing_db`,
menjalankan payroll dua kali, memeriksa gross/net Rp5.375.000, serta memastikan detail dan
snapshot tetap unik; seluruh record dibersihkan setelah test.

Browser UAT 12 Agustus 2026 juga berhasil pada development: periode `UAT-PAY-202608` dibuat
melalui UI, lembur Rp250.000 dan klaim dinas Rp125.000 diproses menjadi draft Rp375.000.
Kalkulasi ulang kedua tetap menghasilkan 2 detail klaim dan 3 snapshot. Record browser UAT
kemudian dihapus berdasarkan kode/nomor fixture yang eksplisit.

UAT policy Payroll 12 Agustus 2026 menampilkan policy `draft-default v1`, tiga komponen sumber,
BPJS/PPh21 nonaktif, dan finalisasi terkunci sebagai konfigurasi read-only. Perubahan policy resmi
belum dibuka sebelum keputusan client mengenai pajak, potongan, dan segregation of duties.

Hak akses Payroll Admin/Bendahara dan audit perubahan juga sudah diterapkan melalui migration
`20260812010000_hr_payroll_bendahara_audit.php`. Bendahara dapat menyiapkan draft, sementara
finalisasi dan perubahan policy tetap dibatasi. Browser UAT membuktikan pembuatan periode menghasilkan
event `hr.payroll.period.created`; fixture tersebut kemudian dibersihkan.

## Pertanyaan Terbuka Untuk Client/UAT

- "Manajemen" pada approval lembur berarti role `manager`, role baru `manajemen`, atau user tertentu?
- Untuk Dinas, apakah approval final harus Ketua KJPPT atau cukup Bendahara untuk nominal tertentu?
- "Sistem tagihan klaim dinas" ingin masuk Payroll sebagai pendapatan, atau daftar hutang/klaim Bendahara terpisah?
- Format SPKL PDF: apakah ada kop, nomor surat, tanda tangan, dan format resmi?
- Format SPPD: apakah menggunakan nomor SPD otomatis, tanda tangan digital, atau cukup print HTML?
- Apakah dokumen perintah dinas boleh PDF/gambar saja, dan berapa batas ukuran file?
- Apakah limit lembur 60 jam berlaku per karyawan per bulan kalender atau periode payroll?
- Apakah perintah lembur bisa berlaku untuk banyak karyawan sekaligus?
- Apakah pengawas pada form lembur hanya display, approver pertama, atau field bebas?

## Catatan Teknis Penting

- Migration `20260810062000_hr_overtime.php` sudah membuat `maximum_minutes_per_month`.
- Migration `20260810072000_hr_overtime_workflow_limit.php` menambah kolom yang sama lagi dengan `ALTER TABLE ... ADD COLUMN`, sehingga berisiko gagal duplicate column pada database yang sudah menjalankan migration utama versi terbaru. Agent DL-03 harus membuat migration ini idempotent atau menghapus duplikasi dengan aman sesuai status database dev.
- Migration Dinas dokumen tersedia pada `20260810081000_hr_business_trip_documents.php`; tahap DL-02 menambahkan field reimbursement manual melalui `20260810082000_hr_business_trip_manual_reimbursement.php`.
- Jangan menampilkan exception SQL mentah bila upload/approval/payroll gagal.
- Jalankan `php -l`, test modul terkait, migration `up/down/up` jika menyentuh schema, lalu `graphify update .`.

## Handoff Untuk Agent Berikutnya

Sebelum coding, jalankan:

```powershell
graphify query "HRD business trip overtime workflow payroll document upload SPKL SPPD approval limit" --budget 4000
```

Baca maksimal:

- `development/Rencana/Revisi-Dinas-Lembur.md`
- `development/Rencana/05-APPROVAL-AUDIT-DAN-NOTIFIKASI.md`
- `development/Rencana/09-LEMBUR.md`
- `development/Rencana/10-PERJALANAN-DINAS-DAN-SETTLEMENT.md`
- file module Dinas/Lembur yang dikembalikan Graphify

Berhenti setelah satu tahap. Rekomendasi tahap pertama setelah dokumen ini adalah `DL-02: Dinas Reimburse Manual`, karena client secara eksplisit menyebut Aplikasi Dinas sebagai fitur baru yang perlu diperjelas.
