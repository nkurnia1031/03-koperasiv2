# Revisi Urgent: Data Karyawan Compact dan Surat Kuasa Multi-Rapat

`status: implementation-complete; child-tickets-closed`
`date: 2026-10-15`

## Tujuan

1. Membuat daftar HRD Data Karyawan ringkas pada desktop, tablet, dan ponsel. No. Pekerja
   dan nama harus langsung terlihat saat halaman dibuka, tanpa membuka detail atau menggeser
   tabel. Aksi tetap lengkap tetapi tidak membuat tabel melebar.
2. Mengubah Surat Kuasa Online dari satu surat seumur hidup per anggota menjadi persetujuan
   per jenis rapat dan tahun, dengan pengelolaan Admin, status/progress anggota, nomor surat,
   riwayat perubahan, pratinjau, dan cetak.

## Design read

- Pengguna HRD/Admin memindai identitas karyawan dan menjalankan aksi operasional dengan cepat.
  Identitas menjadi informasi utama; organisasi, hubungan kerja, jadwal, dan status tetap
  tersedia sebagai informasi ringkas.
- Anggota koperasi harus dapat melihat rapat/tahun yang belum disetujui, membuka pratinjau,
  menyetujui, dan mencetak surat yang telah disetujui.
- Admin mengelola jenis rapat dan campaign; progress harus konsisten terhadap daftar anggota
  yang menjadi sasaran saat campaign dibuka.
- Pertahankan pola tabel, form, dan komponen aplikasi yang ada. Select2 dengan tagging
  diperlukan untuk jenis rapat; gunakan aset yang sudah terpasang atau audit cara vendor
  dependency dikelola sebelum menambahkan Select2.
- Pulse reminder harus berhenti atau tidak bergerak saat `prefers-reduced-motion` aktif.

## Keputusan bisnis yang disetujui

### Daftar karyawan

- Cakupan viewport: desktop, tablet, dan ponsel pada halaman HRD Data Karyawan.
- Kolom identitas pertama menggabungkan No. Pekerja dan nama; No. Karyawan HRIS tampil sebagai
  informasi sekunder. Nama dan No. Pekerja tidak boleh tersembunyi di balik klik atau scroll.
- Organisasi/jabatan diringkas per baris. Aksi dikelompokkan dalam menu ringkas dengan label
  yang jelas dan aturan permission lama tetap berlaku.

### Jenis rapat, campaign, dan anggota

- Admin dapat membuat campaign berdasarkan satu jenis rapat dan satu tahun. Kombinasi jenis
  rapat+tahun unik agar satu persetujuan berlaku untuk setiap periode.
- Master jenis rapat diawali empat jenis pada referensi pengguna: Rapat Anggota Tahunan;
  Rapat Anggota Rencana Kerja dan Rencana Anggaran Pendapatan dan Belanja Koperasi; Rapat
  Anggota Khusus; dan Rapat Anggota Luar Biasa. Admin dapat menambah jenis lain.
- Jenis rapat dapat dibuat melalui pencarian Select2 dengan new tag dan tersimpan untuk
  dipakai lagi. Jenis yang belum pernah dipakai dapat diedit/dihapus; jenis yang sudah
  direferensikan campaign diarsipkan agar nama historis tetap dapat dibaca.
- Pembuatan campaign membuka campaign dan membekukan cohort anggota: anggota aktif,
  terverifikasi, memiliki nomor anggota, dan bukan Admin/Management. Anggota baru sesudah
  campaign dibuka tidak mengubah penyebut progress.
- Progress Admin adalah jumlah persetujuan tersimpan dibanding ukuran cohort campaign.
- Tabel Admin menampilkan rapat, tahun, progress `sudah/total`, dan aksi campaign.
- Mengedit campaign tidak mengubah hitungan persetujuan yang sudah tersimpan.
- Anggota hanya dapat melihat campaign dan riwayat campaign jika termasuk dalam cohort
  campaign tersebut. Status pending membuka alur pratinjau dan checkbox persetujuan; status
  approved membuka pratinjau cetak versi yang
  benar-benar disetujui. Reminder surat pending menggunakan badge dengan animasi pulse yang
  menghormati reduced motion.

### Persetujuan, nomor, edit, dan arsip

- Nomor berbentuk `NNN/SK-A/MM/YYYY`, contoh `001/SK-A/10/2026`: serial minimal tiga digit,
  `SK-A` tetap, bulan angka dua digit, dan tahun tanggal persetujuan.
- Serial surat berjalan berurutan dalam satu tahun kalender dan reset setiap Januari.
  Alokasi setiap persetujuan dilakukan secara atomik.
- Saat persetujuan dicabut, nomor hilang dari daftar persetujuan aktif, tetapi event lama,
  snapshot surat, tanda tangan, dan nomor tetap tersimpan di riwayat audit. Slot nomor yang
  dilepas boleh dipakai kembali hanya selama bulan dan tahun penerbitan pada nomor itu masih
  berjalan (`MM/YYYY` yang sama), termasuk untuk anggota atau campaign lain. Dalam bulan itu,
  allocator memakai nomor terlepas dengan serial terkecil terlebih dahulu sebelum menerbitkan
  serial berikutnya. Satu nomor lengkap hanya boleh dimiliki satu persetujuan aktif pada satu
  waktu; event historis yang dicabut dapat berbagi nomor dengan event aktif baru.
- Pemakaian ulang slot hanya berlaku selama `MM/YYYY` nomor yang dilepas masih berjalan.
  Setelah bulan berganti, alokasi melanjutkan serial tahunan berikutnya dan memakai segmen
  bulan/tahun yang baru, sehingga nomor lengkapnya berbeda secara alami. Serial reset setiap
  Januari.
- Surat lama diberi nomor retroaktif berdasarkan timestamp persetujuan. Urutkan berdasarkan
  `created_at` menaik, lalu `idAnggota` sebagai pemecah seri timestamp yang sama.
- Rekaman lama dipetakan ke jenis rapat hardcoded `Rapat Anggota Tahunan (RAT)`. Tahun
  campaign lama menjadi tahun buku, yaitu tahun kalender `created_at` dikurangi satu.
  Timestamp dan tanda tangan lama tidak diganti.
- Cohort campaign RAT hasil backfill dibekukan dari anggota aktif-terverifikasi yang
  memenuhi syarat pada saat migrasi; anggota tersebut tanpa rekaman surat lama menjadi
  pending. Semua penandatangan lama tetap dimasukkan ke cohort, termasuk bila sekarang
  tidak lagi memenuhi syarat, supaya bukti persetujuannya tetap masuk denominator dan
  riwayatnya tetap dapat dibaca.
- Admin boleh mengedit campaign meskipun sudah ada persetujuan. Setiap edit membuat entri
  audit yang tidak dapat ditimpa: field yang berubah, nilai sebelum/sesudah, waktu, dan Admin
  pelaku. Anggota dalam cohort dapat melihat riwayat campaign beserta catatan untuk
  menghubungi pengurus jika keberatan; anggota di luar cohort tidak dapat membaca detail
  campaign, dokumen, atau riwayat tersebut.
- Edit tidak menghapus atau membatalkan persetujuan anggota yang sudah ada. Setiap persetujuan
  menyimpan snapshot field dan isi dokumen yang disetujui, sehingga halaman cetak anggota
  menampilkan versi yang ditandatangani dan riwayat menampilkan perubahan sesudahnya.
- Campaign tanpa persetujuan dapat dihapus. Campaign dengan persetujuan hanya dapat
  diarsipkan; pengarsipan tidak membatalkan persetujuan dan surat, nomor, snapshot tanda
  tangan, cohort, dan audit tidak dihapus permanen.
- Aksi hapus massal lama tidak boleh lagi menghapus surat/campaign yang telah memiliki
  persetujuan; perilaku route lama harus diganti dengan operasi arsip yang terkontrol.
- Tanda tangan untuk persetujuan baru diambil dari profil anggota di server, bukan dipercaya
  dari hidden input browser. Jangan mengklaim tanda tangan gambar sebagai tanda tangan
  elektronik tersertifikasi.

### Tata letak cetak

- Judul `SURAT KUASA`, garis judul, dan nomor ditempatkan berurutan; nomor berada tepat di
  bawah judul/garis sebelum isi surat.
- Gunakan stylesheet cetak dan batas tepi konsisten. Pedoman ANRI No. 5/2021 dipakai sebagai
  referensi tata letak: tepi kiri 3 cm, kanan 2 cm, bawah sedikitnya 2,5 cm, dan awal isi
  dua spasi setelah kop. Ini referensi desain, bukan klaim kewajiban hukum khusus koperasi.
- Pertahankan struktur kop dan isi persetujuan yang berlaku, dengan variabel rapat/tahun.
  Validasi ukuran halaman dan agar tanda tangan/teks tidak terpotong pada pratinjau cetak.

## Titik uji yang disetujui

### PHPUnit / database terisolasi dengan fixture sintetis

- Migrasi backfill RAT, tahun buku, urutan nomor retroaktif, dan idempotensi migration.
- Keunikan campaign jenis+tahun, cohort snapshot, progress, serta perubahan anggota setelah
  campaign dibuka.
- Alokasi nomor aman terhadap persetujuan bersamaan, reset tahunan, format bulan angka,
  pemakaian ulang slot yang dicabut pada `MM/YYYY` yang sama untuk anggota/campaign lain,
  dan larangan memakai ulang slot setelah pergantian bulan.
- Permission Admin/anggota, kepemilikan dokumen, tanda tangan dari server, edit/audit,
  persetujuan yang tetap valid setelah edit, dan arsip tanpa kehilangan bukti.

### Playwright deterministik

- Daftar karyawan pada viewport desktop/tablet/ponsel: No. Pekerja dan nama tampil langsung,
  susunan informasi ringkas, menu aksi dapat dipakai dengan mouse dan keyboard.
- Admin membuat jenis rapat baru dan campaign, memilih tag tersimpan, memeriksa duplikasi,
  mengedit sebelum/sesudah persetujuan, melihat audit dan progress, lalu mengarsipkan campaign.
- Anggota melihat pending, membuka preview dan menyetujui, kembali melihat approved dan
  membuka cetak, serta melihat riwayat edit dan catatan menghubungi pengurus.
- Jalur negatif: anggota di luar cohort tidak dapat membaca campaign/dokumen; persetujuan
  ganda dan penghapusan permanen campaign berisi persetujuan ditolak.
- Periksa nomor, feedback, state DOM, persistence setelah refresh, dan print layout.

### UAT manual bersyarat

- Jangan membuat atau menjalankan UAT manual sebelum hasil Playwright menunjukkan skenario
  tertentu tidak dapat dinilai dengan tes deterministik.
- Jika diperlukan, buat satu issue GitHub per skenario manual. Minta izin eksplisit sebelum
  menjalankan masing-masing issue tersebut.

## Batas dan risiko

- Perubahan isi yang sudah disetujui Admin tidak memicu persetujuan ulang, sesuai keputusan
  owner. Dokumen yang dicetak anggota tetap memakai snapshot saat persetujuan; perubahan
  setelahnya harus tampak jelas di riwayat.
- Backfill tahun RAT bergantung pada aturan yang disetujui owner: tahun buku = tahun
  persetujuan dikurangi satu. Validasi fixture harus mencakup pergantian Desember/Januari.
- Jangan membaca atau menyalin dump/snapshot database. Backfill diuji memakai schema test dan
  data sintetis saja.
- Worktree sudah berisi perubahan Payroll/UAT milik pekerjaan sebelumnya; jangan reset,
  checkout, clean, atau menimpa berkas tersebut.

## Breakdown awal untuk disetujui sebelum tiket implementasi

1. UI daftar karyawan compact + Playwright responsive — tanpa blocker; dapat dikerjakan
   independen.
2. Fondasi data Surat Kuasa: migration/backfill, master jenis rapat, cohort, nomor, snapshot
   versi persetujuan, audit, dan PHPUnit dengan database sintetis — tidak memblokir tiket 1.
3. UI Admin campaign/progress/CRUD/history + Playwright Admin — diblokir tiket 2.
4. UI anggota multi-campaign/consent/preview/cetak/history + Playwright integrasi Admin-anggota
   — diblokir tiket 2 dan 3. Tiket dijalankan serial untuk menghindari konflik pada model dan
   route Surat Kuasa.

UAT manual, bila hasil Playwright membuktikan ada skenario yang perlu konteks tambahan,
dibuat sebagai issue baru per skenario setelah hasil tersebut ditinjau. Setiap issue manual
tetap memerlukan izin eksplisit sebelum dijalankan.

## Referensi tata letak

- Peraturan Arsip Nasional Republik Indonesia No. 5 Tahun 2021, Pasal 78 dan Lampiran J:
  https://jdih.anri.go.id/storage/rules/January2024/AjfO9yy4NWlJESw7mqsd.pdf
- CSS Paged Media Level 3 (`@page`, ukuran halaman, margin cetak):
  https://www.w3.org/TR/css-page-3/

## Tiket implementasi

- Parent/spec issue: https://github.com/nkurnia1031/03-koperasiv2/issues/19
- #20 HRD compact identity/actions + Playwright (independen):
  https://github.com/nkurnia1031/03-koperasiv2/issues/20
- #21 Surat Kuasa foundation, backfill, numbering, snapshots/audit + PHPUnit:
  https://github.com/nkurnia1031/03-koperasiv2/issues/21
- #22 Admin campaigns/meeting types + Playwright (dependency #21 complete):
  https://github.com/nkurnia1031/03-koperasiv2/issues/22
- #23 Member consent/history/print + integrated Playwright (blocked by #22):
  https://github.com/nkurnia1031/03-koperasiv2/issues/23

## Progress

- #20 DONE: identitas karyawan compact, aksi dropdown, dan Playwright desktop/tablet/mobile
  lulus 6/6; tidak ada UAT manual yang diperlukan.
- #21 DONE: schema dan layanan campaign, jenis rapat, cohort snapshot, backfill RAT dengan
  cohort pada saat migrasi, nomor retrospektif/tahunan, snapshot dokumen dan tanda tangan,
  audit edit, serta aturan arsip. PHPUnit foundation terisolasi lulus 8/8 test, termasuk
  pemeriksaan wording backfill dan template default.
- #22 DONE: Admin campaign/jenis rapat, progress, CRUD/audit dan perlindungan endpoint tulis
  lama selesai. Playwright lulus 5/5 test aktif; 4 test proyek tablet/mobile dilewati sesuai
  rancangan (CRUD/security hanya dijalankan sekali di desktop), sedangkan layout diuji pada
  desktop, tablet, dan ponsel. Skenario RAT hasil backfill membuktikan edit setelah persetujuan,
  progress/audit setelah refresh, dan arsip tanpa kehilangan bukti. PHPUnit Access terbaru
  lulus 11 test / 93 assertions. Rerun Admin Playwright setelah memastikan aktor synthetic
  terisolasi lulus 3/3 test desktop. Tidak perlu UAT manual.
- #23 DONE: anggota melihat campaign dalam cohort, menyetujui dengan consent eksplisit,
  membuka snapshot surat dan nomor yang disetujui, meninjau audit dan catatan menghubungi
  Pengurus, serta mempertahankan akses historis sesudah arsip. Playwright terintegrasi lulus:
  desktop 2 passed; tablet/mobile 2 passed dan 2 dilewati sesuai rancangan karena alur CRUD
  terintegrasi dijalankan serial satu kali. Cakupan termasuk anggota luar cohort ditolak,
  persetujuan tidak ganda, persistence setelah refresh, edit setelah persetujuan, arsip,
  print CSS A4 dan PDF satu halaman. Tidak muncul kebutuhan UAT manual.
- Suite PHPUnit lengkap lulus 430 test / 6751 assertions / 24 skipped. Metadata katalog route
  diperbarui menjadi 383 total (191 legacy, 189 migrated, 3 blocked).
- Review spec menemukan template surat generik menghilangkan wording RAT lama dan template
  backfill menggandakan `(RAT)`. Default Admin/service dan backfill kini mempertahankan frasa
  tahun buku serta Tata Tertib dengan rapat/tahun dinamis; Playwright Admin 3/3 dan PHPUnit
  foundation 8/8 lulus sesudah koreksi. Review standar tidak menemukan pelanggaran; ada saran
  refactor non-blocking untuk helper respons JSON Admin/member.

## Handoff

```text
task: urgent-employee-compact-and-proxy-multi-meeting
status: DONE
scope: #20 employee UI, #21 Surat Kuasa foundation, #22 Admin UI, and #23 member flow implemented; all four child issues closed after acceptance evidence and final reviews
files_changed: [db/migrations/20261015010000_surat_kuasa_multi_meeting_foundation.php, app/Cooperative/SuratKuasa/SuratKuasaService.php, app/SuratKuasaOnlineController.php, app/Access/route-permission-matrix.php, Link.php, views/Pages/HRD/Identity/Index.blade.php, views/Pages/SuratKuasaOnline/Admin.blade.php, development/tests/Cooperative/SuratKuasaFoundationDatabaseTest.php, development/tests/Access/AccessRolloutConfigTest.php, development/tests/browser/employee-compact.spec.js, development/tests/browser/surat-kuasa-admin.spec.js, development/scripts/uat/ManageSuratKuasaPlaywrightSchema.php, development/tests/browser/fixtures/surat-kuasa-local-router.php]
tests: #20 Playwright 6/6; #21 foundation PHPUnit 8/8 after strict-MySQL fix (isolated synthetic MySQL, `--debug`); #22 Playwright 5 passed/4 skipped; #22 Access PHPUnit 11 tests/93 assertions; Admin Playwright rerun 3/3 desktop; #23 integrated Playwright desktop 2 passed, tablet/mobile 2 passed/2 skipped; full PHPUnit 430 tests/6751 assertions/24 skipped; final PHP lint, Node syntax, and `git diff --check` passed. A redundant post-fix PHPUnit rerun sat idle against its isolated DB and was stopped; the prior full 8/8 post-fix run is the passing evidence.
graphify: task-specific queries completed for #22/#23 and wording/debug follow-up; `graphify update .` exit 0; known unrelated parser warning in EmployeeDocumentService.php line 313 and informational community labels notice
browser: #22 and #23 used isolated MySQL schema `kjppt_surat_kuasa_multirapat_test_pw_20261015_001` with synthetic fixtures. #22 verified Admin CRUD, edit/audit/progress persistence, archive preservation, CSRF/legacy-write denial and responsive layout. #23 verified Admin-create/member-consent/Admin-edit/member-review/print, request/response, feedback, state, refresh persistence, duplicate consent denial, outside-cohort history denial, archive approval denial, responsive layout, reduced motion, A4 print margins and PDF one-page output. No screenshots/traces retained.
manual: not needed for #20 or #21; conditional per later Playwright findings, one issue per scenario + explicit approval
risiko: #21 tested only against a synthetic local MySQL schema; migration was not run on shared/staging/production data. Legacy RAT uses book year approval year - 1; cohort includes current eligible members plus all historic signers, and remaining eligible members stay pending.
keputusan: approved version remains valid after edit; rendered document/member/signature snapshot and audit are retained. Approved campaigns archive only. Manual UAT requires a separate issue and explicit user approval.
cleanup: isolated PHPUnit schema dropped; Playwright schema dropped by guarded helper; local MySQL/PHP test processes stopped. Temp MySQL datadir and logs remain under development/temp because automatic command review rejected the deletion command; no test server/process remains.
commits: [7041782, 34febfc, e84d191]
next: none. #20-#23 are closed; parent/spec #19 remains open as the umbrella issue. No manual UAT was needed.
agy: not used — temporary direct-execution policy
```
