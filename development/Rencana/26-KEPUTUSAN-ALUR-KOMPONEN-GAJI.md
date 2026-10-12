# Keputusan Bisnis — Alur Komponen Gaji End-to-End

```text
task: PAYROLL-COMPONENT-FLOW-DECISIONS-20261011
status: DECISIONS_ACCEPTED — IMPLEMENTATION_PENDING
scope: definisi katalog → assignment per karyawan → persetujuan → kalkulasi draft → snapshot → rincian payroll dan slip
owner: product/domain payroll
decision_date: 2026-10-11
```

## Tujuan dan batas dokumen

Dokumen ini mencatat keputusan yang telah dikonfirmasi pemilik produk tentang alur
komponen gaji dari definisi sampai hasil pada slip. Ini adalah kontrak bisnis untuk
pekerjaan berikutnya, bukan klaim bahwa seluruh alur sudah tersedia atau diuji.

Payroll saat ini tetap **draft**. Dokumen ini tidak mengaktifkan finalisasi, transfer
bank, pajak/BPJS final, atau penggunaan payroll produksi. Status UAT lintas-role yang
tertunda pada handoff terdahulu tetap berlaku.

## Urutan acuan dan hubungan dengan rencana lama

1. Keputusan bisnis pada dokumen ini dan [ADR-0001](../../docs/adr/0001-payroll-component-period-basis-and-snapshots.md)
   menjadi acuan terbaru untuk formula komponen, tanggal efektif, lembur terlambat, dan
   revisi snapshot.
2. Rencana 20 menjelaskan katalog, assignment, dan integrasi awal; rencana 21 menjelaskan
   payroll berbasis menit, sumber, siklus, dan snapshot. Rencana itu tetap menjadi riwayat
   serta dasar teknis pada bagian yang tidak bertentangan.
3. Rencana 22 tentang penyesuaian payroll sebelum finalisasi tetap terpisah. Dokumen ini
   tidak menentukan urutan implementasi 22 terhadap pekerjaan komponen baru.
4. Bila detail lama bertentangan—misalnya assignment hanya dibaca pada awal periode atau
   lembur terlambat otomatis selalu dibawa ke periode selanjutnya—keputusan di sini menang
   untuk pekerjaan baru. Jangan mengubah snapshot historis untuk menyesuaikan kontrak ini.

## Istilah

Gunakan istilah domain pada root [`GLOSSARY.md`](../../GLOSSARY.md). Secara khusus,
bedakan **menit dibayar** dari **hari hadir valid**, **periode payroll** dari tanggal
pembayaran aktual, dan **pembayaran perusahaan** dari THP karyawan.

## Keputusan yang disepakati

### 1. Empat komponen wajib dan terlindungi

Setiap karyawan memiliki empat komponen berikut. Jenis dan rumusnya tidak dapat diubah
atau diarsipkan melalui katalog komponen dinamis. Nilai per karyawan memiliki tanggal
efektif yang disetujui.

| Komponen | Kode terlindungi | Dasar perhitungan yang disepakati |
| --- | --- | --- |
| Gaji Pokok / Upah Tetap Awal | `base_salary` | Nominal bulanan dikonversi memakai basis menit dibayar payroll yang ada. Rujuk formula dan batas menit di [21B](21B-UPAH-POKOK-PER-JAM-DAN-MENIT-BERBAYAR.md). |
| Tunjangan Jabatan | `position_allowance` | Persentase assignment × Upah Tetap Awal periode setelah kenaikan. |
| Tunjangan Kehadiran | `attendance_allowance` | Tarif harian assignment × jumlah hari hadir valid pada periode. |
| Tarif Lembur per Jam | `overtime_rate` | Tarif per karyawan untuk jam lembur bulan sebelum bulan periode payroll. |

Jika versi tarif/nominal baru efektif di tengah suatu periode, versi baru digunakan
untuk **seluruh periode tersebut**. Periode tidak dibagi pada tanggal perubahan.
Komponen lain mengikuti aturan periode penuh yang sama. Versi efektif setelah akhir
periode tidak diterapkan pada periode itu.

### 2. Upah Tetap Awal dan Tunjangan Jabatan

- Upah Tetap Awal adalah komponen terlindungi `base_salary`/Gaji Pokok yang sudah ada.
  Gunakan basis menit dibayar yang telah digunakan payroll; jangan mengganti resolver
  dengan total hari hadir.
- Bila kenaikan Upah Tetap Awal berlaku di dalam periode, nominal bulanan baru dipakai
  sepanjang periode sesuai keputusan tanggal efektif di atas.
- Tunjangan Jabatan dihitung dari **Upah Tetap Awal periode setelah kenaikan**. Ini
  mengikuti kolom `BS (Upah Setelah Kenaikan)` dan formula persentase pada workbook
  usulan gaji yang dirujuk saat diskusi.
- Jejak yang terlihat:

  ```text
  Persentase Tunjangan Jabatan × Upah Tetap Awal periode = Tunjangan Jabatan
  ```

- Persentase, dasar nominal periode, dan hasil harus terlihat pada form assignment,
  rincian payroll, dan slip gaji.

### 3. Tunjangan Kehadiran

Satu tanggal dihitung sebagai hari hadir valid jika catatan absensi pada `work_date`
memiliki `validity_status=accepted` secara eksplisit dan menit hadir aktual positif.
Status kosong tidak dianggap diterima.

```text
jumlah_hari_valid = jumlah tanggal berbeda yang memenuhi syarat
tunjangan_kehadiran = tarif_harian × jumlah_hari_valid
```

- Bayar satu tarif harian penuh untuk satu tanggal valid; jangan prorata tarif menurut
  jumlah menit.
- Perjalanan dinas, cuti/izin, dan hari libur tidak menghasilkan hari tunjangan ini,
  meskipun sumber tertentu mungkin tetap berkontribusi pada menit dibayar Gaji Pokok.
- Angka 21 pada workbook adalah perkiraan jumlah kehadiran, bukan pembagi, kuota, atau
  batas maksimum. Gunakan jumlah tanggal valid aktual setiap periode.

### 4. Lembur bulan sebelumnya

Untuk bulan periode payroll `P`, sumber jam lembur adalah pekerjaan lembur pada bulan
kalender sebelum `P` yang statusnya disetujui. Tarif adalah `overtime_rate` efektif
untuk periode payroll tempat pembayaran dilakukan, bukan tarif pada tanggal lembur.

```text
upah_lembur = jam_lembur_disetujui_dari_bulan_sebelum_P × tarif_lembur_per_jam_P
```

Lembur yang baru disetujui setelah snapshot draft dibuat tidak diam-diam mengubah
snapshot tersebut. Saat hitung ulang eksplisit, Bendahara memilih apakah sumber lembur
itu dialokasikan ke periode payroll yang sedang dibuka atau periode berikutnya. Simpan
bulan sumber, ID sumber, periode target, waktu persetujuan, dan revisi snapshot. Satu
sumber lembur tidak boleh dibayar ganda.

### 5. Komponen dinamis

Komponen dinamis dapat ditambah di masa depan dan ditugaskan eksplisit per karyawan.
Menu formula katalog dibatasi menjadi:

1. nominal tetap;
2. tarif per jam × kuantitas tervalidasi;
3. tarif per hari × kuantitas tervalidasi;
4. persentase × satu komponen dasar bernama.

Kuantitas jam/hari berasal dari sumber tervalidasi yang dipilih. Draft diblokir bila
sumber wajib belum tersedia atau belum tervalidasi. Jika sumber telah tervalidasi dan
kuantitas sahnya nol, Bendahara harus mengonfirmasi nol sebelum kalkulasi dapat
dilanjutkan. Komponen persentase menyebut nama komponen dasar, menampilkan urutan
perhitungan, dan menolak referensi melingkar.

Perlakuan payroll dipilih terpisah dari rumus:

- **Earning karyawan** menambah pendapatan/THP.
- **Potongan karyawan** mengurangi THP, kecuali memenuhi aturan gross-up yang dipilih.
- **Pembayaran perusahaan** ditampilkan dalam bagian tersendiri di slip dan tidak
  mengubah THP.
- **Gross-up** adalah penanda tambahan pada potongan yang memenuhi syarat, nonaktif
  secara default untuk komponen baru. Iuran dan potongan pajak merupakan kategori saat
  ini yang dibahas; kategori baru membutuhkan konfigurasi yang disetujui.

Rincian payroll dan slip menampilkan jejak setiap komponen dinamis:

```text
tarif × kuantitas = nominal
persentase × komponen dasar = nominal
```

### 6. Batas perilaku gross-up

Untuk payroll draft, pertahankan implementasi offset pasca-TER yang ada: gross-up
mengimbangi potongan yang ditandai setelah TER, tanpa menghitung ulang TER secara
iteratif atas nilai gross-up. Ini adalah perilaku draft sementara sampai aturan pajak
final disepakati; bukan pengesahan pajak atau BPJS untuk payroll produksi.

Kontribusi perusahaan ditampilkan terpisah di luar THP. Jangan menyatukannya ke
earning karyawan hanya agar nominal slip bertambah.

### 7. Perubahan, persetujuan, dan snapshot

Alur perubahan katalog dan assignment:

```text
Admin menyiapkan → Bendahara memeriksa → Pimpinan menyetujui → perubahan dapat dipakai
```

Pembuat perubahan tidak dapat menyetujui perubahannya sendiri. Persetujuan, nilai
sebelum/sesudah, tanggal efektif, actor, dan waktu dicatat sebagai audit.

Perubahan yang disetujui tidak mengubah snapshot payroll secara otomatis. Untuk
menerapkannya ke draft yang sudah pernah dihitung, Bendahara/aktor berwenang menjalankan
**hitung ulang eksplisit**. Tindakan tersebut membuat revisi snapshot baru dan
mempertahankan snapshot sebelumnya untuk audit/perbandingan. Snapshot final tidak
ditimpa atau dihitung ulang.

### 8. Presentasi rincian dan slip

- Form assignment memperlihatkan rumus efektif dan tanggal efektif, terutama persen
  jabatan, dasar Upah Tetap Awal, serta tarif/nominal.
- Rincian payroll memperlihatkan komponen wajib, komponen dinamis, sumber kuantitas,
  formula, nilai dasar, tarif/persentase, nominal, dan revisi snapshot.
- Slip memisahkan earning, potongan karyawan, THP, serta pembayaran perusahaan di luar
  THP. Jejak komponen dinamis ditampilkan; persentase Tunjangan Jabatan beserta dasar
  dan nominal juga ditampilkan.
- Jangan menampilkan data gaji karyawan lain kepada actor tanpa permission yang sesuai.

## Klarifikasi implementasi yang sudah diputuskan

Klarifikasi berikut melengkapi dan menggantikan daftar gerbang awal pada versi keputusan pertama:

1. Komponen nominal tetap dalam katalog adalah nominal berulang untuk periode payroll bulanan. Bonus atau pembayaran satu kali berada di alur payroll terpisah dan bukan komponen gaji dalam scope ini.
2. Sumber kuantitas komponen dinamis dibatasi ke allowlist sumber HRIS yang tervalidasi. Setiap komponen memilih sumbernya. Provider baru memerlukan integrasi, review unit/cutoff/validasi, dan acceptance sebelum bisa dipakai.
3. Kandidat sumber awal yang harus diverifikasi terhadap kontrak implementasi adalah paid time payroll, hari hadir valid, dan jam lembur disetujui. Nilai settlement dinas adalah nominal, bukan kuantitas jam/hari secara otomatis.
4. Jika konfigurasi salah satu komponen wajib belum tersedia, karyawan ditandai belum lengkap dan periode payroll tidak dapat berstatus review sampai diperbaiki.
5. Kalkulasi mempertahankan presisi 2 desimal yang digunakan sistem. Format tampilan slip diatur pada presentation layer secara terpisah.
6. Kuantitas nol dari sumber yang valid harus dikonfirmasi Bendahara. Audit dan snapshot menyimpan actor, waktu, sumber, komponen, karyawan, serta revisi yang dikonfirmasi.
7. Setiap sumber lembur hanya dapat dialokasikan ke satu periode payroll. Sumber, bulan lembur, periode target, dan revisi dicatat; Bendahara memilih periode target untuk approval lembur yang terlambat ketika menghitung ulang.

Daftar source code dan aturan cutoff awal merupakan pekerjaan audit/integrasi implementasi: hanya provider dengan unit, status validasi, cutoff, source ID, dan hash yang teruji boleh diaktifkan. Jika kontrak tersebut belum ada, komponen harus diblokir sampai provider dilengkapi.
## Batas klaim dan pekerjaan berikutnya

- Handoff terdahulu untuk halaman komponen, gross-up, dan payroll tetap berstatus
  parsial sesuai scope masing-masing.
- Perubahan rumus ini belum diimplementasikan atau dibuktikan end-to-end pada aplikasi.
- Finalisasi payroll, slip produksi, aturan pajak/BPJS final, transfer bank, parallel
  run, dan UAT lintas-role masih memerlukan pekerjaan dan sign-off terpisah.
- Kontrak implementasi, Module/Interface/Seam, urutan task, ownership, dan acceptance
  kini berada di [spec 27](27-SPEC-IMPLEMENTASI-ALUR-KOMPONEN-GAJI.md). Draft parent
  dan child issue lokal ada di [draft tiket 27](27-TIKET-DRAFT-ALUR-KOMPONEN-GAJI.md);
  belum ada issue GitHub yang dibuat.
- Sebelum setiap task coding, jalankan Graphify lagi untuk task spesifik dan audit ulang
  source karena worktree berisi perubahan lokal. Pisahkan kalkulasi, approval, snapshot,
  UI/slip, dan UAT sesuai ownership spec.
