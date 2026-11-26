# 22A - Kamus Kasus, Matriks Keputusan, dan Crosscheck Payroll

Status tahap: **DONE untuk audit awal**. Status awal keputusan bisnis dicatat sebagai
`UAT_PENDING`; lihat addendum 2026-11-26 untuk keputusan terbaru yang masih berupa draft.
Dokumen ini tidak mengubah source, schema, permission, atau data payroll.

> Keputusan bisnis terbaru untuk rancangan produksi ada pada [addendum 2026-11-26](#addendum-keputusan-produksi-dan-pembayaran-manual-draft-2026-11-26). Addendum itu menandai keputusan yang berubah dari default historis; bukti test lama tetap historis dan tidak menjadi bukti kesiapan produksi.

## Tujuan dan batas aman

Penyesuaian hanya menambah jurnal yang dapat ditelusuri ke employee dan period. Absensi,
lembur, cuti, perjalanan dinas, transaksi sumber, approval, audit, payroll detail, dan
payroll final tetap menjadi sumber yang tidak diedit atau dihapus.

Aturan lintas kasus yang dikunci:

1. Adjustment berstatus `proposed`, `accepted`, `rejected`, atau `voided`. Hanya `accepted`
   yang masuk preview perhitungan.
2. Nilai ledger menyimpan nominal bertanda dengan `direction` yang eksplisit pada tahap
   berikutnya. UI tidak boleh menyamarkan koreksi earning sebagai potongan atau sebaliknya.
3. Perhitungan ulang harus idempotent. Satu sumber atau idempotency key tidak boleh
   menghasilkan dua dampak yang sama pada employee dan period yang sama.
4. Bukti disimpan sebagai nomor atau referensi file yang berizin. File mentah, foto, token,
   rekening, dan data pribadi tidak dimasukkan ke payload audit.
5. Draft boleh menampilkan net negatif sebagai peringatan. Finalisasi wajib menolak net
   negatif.
6. Perubahan policy, komponen, pajak, atau BPJS selalu memakai versi efektif dan dihitung
   ulang; angka statutory tidak boleh diketik sebagai angka bebas.

## Baseline yang diaudit

| Area | Kondisi saat audit | Konsekuensi untuk 22B-22G |
| --- | --- | --- |
| `hr_payroll_adjustments` | Tabel legacy hanya memiliki employee, target period, component, amount, reason, reference payroll, approved actor/time, dan created time. Belum ada `status`, `version`, period/payroll FK, evidence, idempotency, atau event history. | Migration harus memperluas tabel secara additive dan mempertahankan data lama tanpa menebak status. |
| `PayrollService` | Menghitung kompensasi, paid minutes, overtime approved, dan trip verified. Adjustment tidak dibaca atau ditulis. Recalculate draft mengganti detail dan snapshot secara idempotent. | 22C harus memasukkan hanya adjustment `accepted` dan membuat snapshot/hash baru. |
| `PayrollCalculator` | Mendukung earning, deduction, employer contribution, BPJS/PPh21 policy, shortage, dan warning net negatif. Belum memiliki kontrak adjustment ledger. | Formula dasar dipertahankan; correction service menjadi adapter input terpisah. |
| Status payroll | Period bergerak `draft -> calculating -> review`; route finalisasi belum dipublikasikan dan `finalization_enabled` tetap `false`. | Tidak ada klaim payroll final atau slip produksi pada tahap ini. |
| Workflow dan permission | Workflow terdaftar untuk overtime, business trip, dan leave. Permission payroll prepare/review/finalize/policy/self/sensitive sudah ada; workflow payroll dan permission adjustment/approve belum ada. | 22D harus menambah alur Admin -> Bendahara -> Pimpinan melalui permission, bukan nama role di view. |
| Sumber dan snapshot | Detail payroll memiliki `source_type`, `source_id`, quantity/rate/amount/metadata. Input snapshot menyimpan source, payload, hash, dan waktu. | Setiap adjustment wajib memiliki source/evidence reference dan ikut snapshot. |

## Kamus kasus penyesuaian

Contoh nominal memakai ilustrasi gaji pokok Rp5.000.000, target 9.600 menit, dan tarif
Rp31.250 per jam. Contoh bukan tarif produksi dan tidak menggantikan policy efektif.

| Kasus | Pengusul/pemilik | Bukti minimum | Dampak preview | Approval berikutnya | Pajak/BPJS | Contoh normal dan guard |
| --- | --- | --- | --- | --- | --- | --- |
| `paid_minutes_delta` | Admin Payroll; sumber koreksi dikonfirmasi atasan operasional | Referensi koreksi absensi, tanggal, menit signed, alasan, dan persetujuan atasan | Mengubah menit berbayar untuk gaji pokok melalui calculator. Sumber absensi tetap read-only. `0 <= paid_minutes + delta <= target_minutes`; batas harian dan period harus configurable. | Bendahara memeriksa, lalu Pimpinan menyetujui hasil period | Recalculate gross dan statutory detail dari policy; tidak ada nominal pajak/BPJS manual | `+31` menit menghasilkan sekitar `+Rp16.145,83` pada ilustrasi. Duplikat source reference ditolak; tanpa bukti ditolak. |
| `bonus` | Admin Payroll | Surat/keputusan bonus, employee, period, nominal, alasan, dan referensi bukti | Earning satu kali; tidak mengubah master komponen atau kompensasi berikutnya | Bendahara memverifikasi, Pimpinan menyetujui | Klasifikasi taxable dan BPJS berasal dari component/policy efektif. Jika klasifikasi kosong, blokir | `+Rp500.000` masuk gross. Penambahan ulang dengan idempotency key yang sama ditolak. |
| `allowance_one_off` / `other_earning` | Admin Payroll | Persetujuan tunjangan insidental, employee, period, component code, nominal, dan bukti | Earning satu kali yang terpisah dari level/master | Bendahara lalu Pimpinan | Ikuti `taxable`, `treatment`, dan policy efektif; jangan menebak reimbursement sebagai non-taxable | `+Rp250.000` dengan component yang valid. Component master tidak boleh ikut berubah. |
| `overtime_correction` | Admin Payroll; referensi berasal dari proses lembur | Nomor SPKL/approval lembur, menit eligible, rate component, dan alasan koreksi | Mengoreksi dampak lembur approved saja; tidak membuat lembur baru dan tidak menggandakan source approved | Bendahara memeriksa bukti, Pimpinan menyetujui | Gunakan klasifikasi component/policy yang sama dengan overtime payroll | `2 jam x Rp50.000 = +Rp100.000`. Source yang belum approved atau sudah diposting ditolak. |
| `claim_correction` | Admin Payroll; referensi berasal dari settlement verified | Nomor settlement/trip, status verified, amount sebelum/sesudah, dan bukti verifikasi | Menambah atau mengurangi claim verified; settlement sumber tidak diedit | Bendahara lalu Pimpinan | Ikuti policy/component claim; status pajak/BPJS yang belum diputuskan tetap `UAT_PENDING` dan memblokir produksi | Koreksi `+Rp125.000` untuk settlement tertentu. Referensi settlement yang sama tidak boleh diposting dua kali. |
| `deduction` | Bendahara | Persetujuan kasbon/potongan, dasar perhitungan, periode, nominal, dan bukti pihak berwenang | Mengurangi net sebagai employee deduction. Draft boleh negatif sebagai warning; finalisasi menolak | Pimpinan menyetujui; pembuat tidak boleh menyetujui record sendiri | Tidak boleh dipakai untuk menimpa PPh/BPJS. Dampak ke basis statutory hanya jika policy/component efektif menyatakannya | `-Rp300.000` mengurangi net. Potongan tanpa approval atau yang membuat final net negatif ditolak. |
| `statutory_recalculation` | Admin Payroll/penanggung jawab policy bersama finance | Policy version, effective date, alasan, dan referensi keputusan HR/finance | Tidak membuat amount bebas; calculator menghasilkan ulang PPh21/BPJS dari policy dan komponen | Bendahara memeriksa, Pimpinan menyetujui period setelah policy valid | Selalu berasal dari policy versioned. Nilai TER, cap, dan rate tidak ditanam dari contoh software | Ledger adjustment langsung `Rp0`; detail statutory berubah hanya setelah policy valid. Policy tanpa keputusan resmi diblokir. |
| `post_final_correction` | Bendahara sebagai pemilik koreksi finansial | Payroll final ID, memo koreksi, alasan, period tujuan, dan bukti approval baru | Payroll final tetap immutable. Koreksi menjadi reversal atau carry-forward ke period berikutnya | Pimpinan menyetujui koreksi baru; tidak ada edit langsung pada final | Dihitung pada period tujuan dengan policy efektif period tersebut dan direkonsiliasi | Contoh `-Rp100.000` dibawa ke period berikutnya sebagai reversal. Edit langsung pada final ditolak. |

## Matriks maker-checker

Permission final harus didaftarkan pada registry dan diuji di endpoint. Nama role di bawah
adalah pemetaan awal ke role yang sudah ada, bukan pemeriksaan hardcode.

| Aktor | Boleh | Tidak boleh | Hasil tahap |
| --- | --- | --- | --- |
| Admin Payroll (`payroll_admin`) | Membaca source dan draft, membuat `paid_minutes_delta`, bonus, earning insidental, serta mengirim paket review | Menyetujui adjustment sendiri, mengubah source, mengedit policy statutory sebagai angka bebas, atau finalisasi | `proposed` lalu submit ke Bendahara |
| Bendahara (`bendahara`) | Memeriksa seluruh adjustment, meminta bukti, menerima/menolak usulan Admin, dan membuat koreksi finansial yang beralasan | Menyetujui record yang ia buat sendiri; mengubah payroll final atau source | `accepted`/`rejected`, lalu submit period terverifikasi ke Pimpinan |
| Pimpinan (`ketua`, label bisnis Pimpinan) | Approve, return, atau reject hasil period dan paket adjustment | Mengedit nominal langsung atau melewati bukti | `approved`, `returned`, atau `rejected` |
| Auditor (`auditor`) | Read-only sesuai scope audit | Membuat, mengubah, menerima, atau menyetujui adjustment | Tidak mengubah status |
| Karyawan (`employee`) | Melihat hasil/slip miliknya setelah permission dan status mengizinkan | Melihat payroll karyawan lain atau data sensitif | Read-only |

Permission yang perlu dikonfirmasi untuk tahap 22B/22D: `hrd.payroll.adjustment.create`,
`hrd.payroll.adjustment.review`, `hrd.payroll.approve`, dan `hrd.payroll.adjustment.view`.
Permission `hrd.payroll.sensitive` tetap menjadi syarat untuk rincian sensitif.

Jika Bendahara menjadi pengusul, self-approval tetap dilarang. Sistem harus memiliki reviewer
berbeda dengan permission yang sesuai; bila organisasi hanya memiliki satu Bendahara, record
tersebut berhenti `proposed` sampai keputusan UAT menentukan delegasi yang sah.

## Batas waktu dan perubahan status

Nilai kalender harus configurable pada period/policy, bukan ditanam di controller.

1. `attendance_cutoff` membekukan sumber attendance/overtime/claim yang boleh diambil untuk
   period.
2. Admin dapat mengusulkan adjustment selama period berada pada `draft`, `calculating`, atau
   `review` dan sebelum deadline review yang disepakati.
3. Bendahara memeriksa bukti dan mengirim paket terverifikasi sebelum deadline payment.
4. Pimpinan harus memutuskan sebelum period dikunci. Return mengembalikan paket ke tahap yang
   ditentukan dan membatalkan approval lanjutan.
5. Setelah `approved`/`final`, adjustment baru selalu memakai `post_final_correction`; tidak
   ada update atau delete terhadap payroll final.

Tanggal/jam SLA, kalender hari kerja, kebijakan keterlambatan, dan pilihan reversal versus
carry-forward dicatat sebagai `UAT_PENDING` pada bagian berikut.

## Skenario kontrol wajib

| Skenario | Expected result |
| --- | --- |
| Normal: Admin mengirim bonus dengan evidence reference unik | Satu row `proposed`, Bendahara dapat menerima setelah bukti valid, hanya row `accepted` masuk preview, lalu Pimpinan menyetujui period. |
| Duplikat source/idempotency key | Request gagal sebagai conflict; tidak ada detail atau snapshot kedua. |
| Tanpa bukti atau component/policy classification | Request gagal sebagai validation; tidak ada dampak gross/net. |
| Perubahan setelah approval period review | Approval lanjutan dibatalkan dan period kembali ke review yang tepat; actor, before/after, dan alasan dicatat. |
| Perubahan setelah payroll final | Request edit ditolak; hanya reversal/carry-forward pada period baru yang dapat diproses. |
| Net draft negatif | Preview menampilkan warning; finalisasi tetap ditolak. |
| Pencipta mencoba approve record sendiri | Request ditolak sebagai authorization/conflict, meskipun actor mempunyai permission review. |

## Keputusan UAT yang belum dikunci pada audit awal

Tabel berikut merekam status pada saat audit awal. Keputusan terbaru yang mengganti default
atau menyelesaikan item tersebut dicatat pada addendum 2026-11-26.

| ID | Keputusan yang diperlukan | Default aman sebelum UAT |
| --- | --- | --- |
| `UAT-22A-01` | Batas maksimum `paid_minutes_delta` per hari dan per period, termasuk perlakuan menit di atas target | Clamp pada target period; overtime tetap melalui source overtime, bukan menit delta. |
| `UAT-22A-02` | Perlakuan taxable/BPJS setiap component bonus, earning insidental, overtime, claim, dan deduction | Block jika classification policy/component tidak tersedia; tidak memakai angka contoh. |
| `UAT-22A-03` | Reviewer pengganti ketika Bendahara adalah maker | Self-approval selalu ditolak; tanpa reviewer berbeda, tetap `proposed`. |
| `UAT-22A-04` | SLA tanggal/jam, zona waktu, hari libur, dan aturan adjustment terlambat | Deadline configurable dan period dikunci setelah approval; tidak ada bypass manual. |
| `UAT-22A-05` | Reversal versus carry-forward dan dampaknya pada pelaporan statutory setelah final | Payroll final immutable; implementasi 22F menunggu keputusan tertulis. |
| `UAT-22A-06` | Retensi dan otoritas referensi bukti | Simpan reference saja, akses dibatasi permission, dan jangan menyalin file pribadi ke audit. |

## Rekomendasi untuk 22B

1. Audit schema aktual di database sebelum migration; pertahankan row legacy dan tandai
   mapping yang tidak dapat diverifikasi.
2. Perluas `hr_payroll_adjustments` dengan FK period/payroll/employee, type/direction,
   minutes delta, evidence/source reference, status/version, actor timestamps, dan
   idempotency key. Tambahkan event history immutable.
3. Gunakan status transition service untuk mencegah self-approval, duplicate, adjustment
   setelah lock, dan nominal yang tidak valid.
4. Jangan menambahkan formula pajak/BPJS pada migration. 22C membaca adjustment accepted dan
   policy snapshot melalui calculator yang sudah ada.

## Addendum keputusan produksi dan pembayaran manual — draft 2026-11-26

Status: **DRAFT**. Scope dan keputusan di bawah dikonfirmasi pengguna dalam wawancara Ask
Matt; dokumen ini menunggu review artefak. Ini keputusan bisnis untuk rancangan berikutnya,
bukan klaim bahwa kode, migration, UAT produksi, atau finalisasi sudah tersedia/diaktifkan.
Sampai draft ini direview dan dimasukkan ke kontrak implementasi yang disetujui, keputusan
terdahulu tetap menjadi kontrak aktif untuk runtime.

### Cakupan yang disepakati

- Rancangan mencakup hitung payroll untuk slip dan gross-up, persetujuan, finalisasi, slip
  karyawan, dan pembayaran bank manual.
- PPh21 mengikuti aturan pajak resmi yang berlaku. HR/Keuangan menyetujui sumber dan setiap
  perubahan parameter bertanggal efektif; tidak ada override pajak internal sebagai angka
  bebas. BPJS tetap nominal komponen manual per karyawan.
- Dokumen pajak dan rekonsiliasi PPh21 akhir tahun berada di luar cakupan saat ini dan dapat
  dirancang pada tahap terpisah.
- Pembayaran dijalankan di bank di luar aplikasi. Aplikasi menyediakan ekspor CSV/XLSX
  untuk Bendahara dengan permission sensitif, lalu mencatat hasil per karyawan sebagai
  `paid` atau `unpaid`, nominal, tanggal aktual, referensi transaksi, dan bukti.
- Tidak ada batas tanggal atau cutoff sistem yang tetap. Tanggal pembayaran aktual tetap
  dicatat per karyawan; tanggal 25 tidak menjadi deadline aplikasi.
- Slip revisi final tersedia untuk karyawan setelah Pimpinan menyetujui revisi, dengan
  status pembayaran ditampilkan terpisah.
- Dokumen payroll disimpan permanen di aplikasi. Admin/Bendahara mengakses dokumen sensitif
  sesuai permission; Pimpinan/Auditor read-only; karyawan hanya melihat slip final miliknya.
  Payload audit menyimpan referensi bukti, bukan salinan isi file.

### Koreksi, persetujuan, dan revisi

- Koreksi menit dibayar dapat melebihi target periode bila memperbaiki waktu kerja terjadwal
  yang terbukti. Catatan wajib berisi tanggal, jumlah menit, alasan, dan konfirmasi atasan;
  Bendahara memutus koreksi tersebut. Lembur tetap berasal dari sumber lembur yang disetujui
  dan tidak boleh dihitung ulang sebagai menit dibayar.
- Bendahara memutus koreksi, termasuk koreksi yang dibuat Bendahara sendiri. Keputusan
  koreksi tidak memerlukan approval koreksi kedua; seluruh actor, alasan, nilai sebelum/
  sesudah, dan bukti tetap tercatat. Pimpinan tetap menyetujui payroll keseluruhan sebelum
  finalisasi.
- Koreksi atas payroll final membuat revisi baru pada periode yang sama. Revisi final lama
  tetap read-only; revisi baru memerlukan persetujuan Pimpinan.
- Jika revisi terjadi setelah transfer, nominal selisih lebih dibayar atau pengembalian
  dicatat dan diselesaikan manual pada periode yang sama. Koreksi tidak dibawa ke periode
  berikutnya.
- Koreksi tidak mengubah absensi, lembur, cuti, dinas, transaksi sumber, audit, atau revisi
  final terdahulu.

### Keputusan yang berubah dari default historis

| Keputusan lama / default audit | Keputusan draft 2026-11-26 |
| --- | --- |
| Menit dibayar tidak boleh melewati target; self-approval adjustment dilarang. | Menit dapat melebihi target untuk waktu kerja terjadwal yang terbukti; Bendahara memutus tanpa approval koreksi kedua, sementara Pimpinan tetap menyetujui payroll final. |
| Koreksi pasca-final menunggu pilihan reversal atau carry-forward; final tidak diubah. | Buat revisi baru di periode yang sama, simpan final terdahulu read-only, dan selesaikan selisih pembayaran pada periode yang sama. |
| Simpan referensi bukti saja dan tidak menyalin dokumen pribadi ke payload audit. | Dokumen payroll asli disimpan permanen di storage aplikasi dengan akses terbatas; audit tetap hanya menyimpan referensi. |
| Tenggat dan cutoff configurable per periode. | Tidak ada deadline/cutoff sistem tetap; tanggal aktual dicatat. |
| PPh21/BPJS dibahas sebagai policy efektif. | PPh21 memakai aturan resmi dengan sumber/perubahan disetujui HR/Keuangan; BPJS nominal manual; dokumen pajak akhir tahun belum termasuk. |

Keputusan sumber pajak mengikuti rujukan resmi seperti [PMK 168 Tahun 2023 pada
DJP](https://pajak.go.id/id/peraturan/xlNYQtbpPd). Rujukan dan parameter yang berlaku untuk
setiap masa pajak harus dikonfirmasi HR/Keuangan sebelum dipakai untuk payroll produksi.

### Status dan prasyarat berikutnya

Addendum ini menyelesaikan pertanyaan bisnis 22A untuk scope di atas. Rancangan tetap
**NO-GO untuk penggunaan produksi** sampai implementasi yang disetujui, UAT role-valid,
backup/restore, rekonsiliasi parallel run, dan persetujuan HR/Keuangan atas aturan pajak
memiliki bukti. `finalization_enabled` tetap `false` sampai gate release tersebut terpenuhi.

