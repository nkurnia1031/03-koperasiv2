# 28 - Spec Revisi Alur Komponen Gaji

task: PAYROLL-COMPONENT-REVISION-20261013
status: PUBLISHED - READY_FOR_AGENT (2026-10-13, GitHub issue #4)
parent_issue: #4 (tetap terbuka sebagai payung/progress ledger)
decision_source: 28-KEPUTUSAN-REVISI-ALUR-KOMPONEN-GAJI.md, ADR-0002
supersedes_for_new_work: conflicting implementation rules in spec 27
scope: katalog, assignment, adjustment satu periode, kalkulasi, snapshot, review, slip, cleanup migration

## Problem

UAT tahap 27 telah membuktikan alur awal komponen. Pengguna sekarang memerlukan kontrol
operasional yang lebih ringkas: mengarsipkan komponen non-default dan duplikat, mengubah
komponen tanpa approval bertingkat, membuat adjustment tetap di payroll berjalan, dan
memasukkan nominal BPJS secara manual. Halaman karyawan juga perlu memperlihatkan ringkasan
yang mudah dibandingkan dan rincian yang mudah dikelola.

Spec 27, keputusan 26, dan ADR-0001 tetap menjadi acuan untuk perilaku yang tidak
bertentangan dengan revisi ini.

## Hasil yang diinginkan

- Data non-default aktif dibersihkan dengan arsip yang mempertahankan histori.
- Komponen default yang masih berlaku dan kebijakan aktif terlihat jelas saat menghitung
  payroll.
- Admin dan Bendahara dapat mengelola definisi/assignment dengan audit tanpa workflow
  persetujuan per komponen.
- Bendahara dapat mencatat nominal tambahan/potongan satu kali terhadap komponen bernama
  tanpa mengubah assignment bulanan.
- Kalkulasi baru tidak membuat nominal BPJS dari rate/cap; PPh21 tetap otomatis.
- Rincian karyawan, review payroll, dan slip menjelaskan setiap nominal melalui komponen
  dan jejak hitungnya.

## Pengguna dan pekerjaan

- **Admin:** mengelola katalog komponen dan assignment karyawan, termasuk mengarsipkan
  komponen/assignment duplikat.
- **Bendahara:** melakukan pekerjaan Admin yang berizin, membuat adjustment payroll
  berjalan, memeriksa dampak, memilih sumber lembur terlambat, mengonfirmasi kuantitas
  valid nol, dan menghitung ulang draft.
- **Pimpinan:** menyetujui atau mengembalikan hasil payroll; tidak mengubah nominal
  komponen langsung.
- **Karyawan:** melihat slip miliknya sesuai permission.
- **Auditor:** membaca data dan riwayat sesuai permission.

Kepadatan informasi tinggi dan bersifat operasional. Halaman karyawan memakai satu baris
ringkasan per karyawan, lalu membuka rincian komponen. Pertahankan pola MVC PHP, BladeOne,
Bootstrap 4, token dan komponen UI yang sudah ada. Perubahan UI mengikuti skill
admin-panel-ux dan design-taste-frontend untuk hierarchy, aksesibilitas, state interaksi,
dan tampilan mobile.

## Kontrak bisnis

### Default terlindungi

| Kode | Rumus tetap | Status |
| --- | --- | --- |
| base_salary | Nominal bulanan × menit dibayar ÷ target menit periode | Selalu aktif; tidak dapat diarsipkan atau dinonaktifkan |
| position_allowance | Persentase × Upah Tetap Awal periode setelah kenaikan | Dapat dinonaktifkan global dengan tanggal efektif |
| attendance_allowance | Tarif harian × hari hadir valid | Dapat dinonaktifkan global dengan tanggal efektif |
| overtime_rate | Tarif per jam periode pembayaran × jam lembur bulan sebelumnya | Dapat dinonaktifkan global dengan tanggal efektif |

Jenis dan rumus semua default tetap terlindungi. Status global nonaktif adalah pengecualian
yang disengaja: komponen tidak dihitung dan tidak membuat karyawan incomplete. Perubahan
efektif di tengah periode berlaku untuk seluruh periode payroll terkait. Snapshot lama tidak
berubah.

Perilaku formula yang diwarisi dari keputusan 26/spec 27 tetap berlaku: Gaji Pokok
menggunakan resolver menit dibayar; jabatan memperlihatkan persentase × basis × nominal;
kehadiran memakai tanggal accepted eksplisit dengan menit hadir positif dan satu tarif
harian penuh; lembur memakai jam disetujui bulan sebelumnya dan tarif periode pembayaran.

### Katalog dinamis dan assignment

- Formula katalog tetap dibatasi pada nominal bulanan, tarif per jam, tarif per hari, atau
  persentase dari komponen dasar bernama.
- Sumber kuantitas jam/hari tetap allowlist HRIS tervalidasi. Sumber kosong/tidak valid
  memblokir komponen; kuantitas valid nol tetap memerlukan konfirmasi Bendahara.
- Persentase tetap mencegah dependency cycle dan menampilkan urutan hitung.
- Katalog dan assignment dapat disimpan langsung oleh Admin/Bendahara dengan audit actor,
  waktu, versi sebelum/sesudah, dan tanggal efektif. Tidak ada proposal/approval komponen
  terpisah.
- Katalog/assignment dapat diarsipkan secara soft dengan tanggal efektif dan jejak audit.
  UI menyediakan aksi yang terlihat untuk assignment yang tersimpan.
- Perubahan katalog, status global, atau assignment pada periode payroll yang telah
  dihitung tidak mengubah snapshot secara otomatis. Bendahara menghitung ulang periode
  yang sama; sistem membuat revisi baru dan mempertahankan revisi lama.

### Adjustment satu periode

- Hanya Bendahara membuat adjustment untuk payroll yang sedang berjalan.
- Bendahara memilih komponen bernama dari katalog komponen gaji yang sama dan memasukkan
  nominal tetap, alasan, serta keterangan.
- Treatment dan konfigurasi komponen menentukan apakah baris menambah earning, menjadi
  potongan karyawan, atau kontribusi perusahaan; pajak dan gross-up mengikuti konfigurasi
  tersebut.
- Adjustment hanya terikat pada karyawan dan periode payroll tersebut. Adjustment tidak
  membuat atau mengubah assignment berulang.
- Bonus satu kali dicatat sebagai adjustment payroll, bukan sebagai assignment berulang.
- Nominal baris adjustment tercetak jelas di slip bersama nama komponen, alasan, dan
  keterangan. PPh21 tetap dihitung otomatis menurut policy; adjustment tidak menjadi cara
  mengubah angka pajak bebas.
- Penyimpanan adjustment dicatat langsung dengan audit tanpa approval per baris. Hasil
  payroll tetap melalui persetujuan Pimpinan.
- Agar hasil masuk snapshot yang telah ada, Bendahara meminta hitung ulang eksplisit.

### BPJS, PPh21, dan gross-up

- Tidak ada kalkulasi otomatis BPJS berbasis rate, cap, atau policy untuk snapshot baru.
- Nominal BPJS diisi manual per karyawan melalui assignment komponen bernominal.
- Potongan BPJS karyawan mengurangi THP; kontribusi perusahaan dicatat sebagai komponen
  perusahaan dan ditampilkan di bagian tersendiri di luar THP.
- PPh21 tetap dihitung otomatis oleh kalkulator sesuai policy payroll draft yang aktif.
- Gross-up mengikuti flag komponen eligible dan tetap memakai offset pasca-TER yang ada;
  TER tidak dihitung ulang atas nilai gross-up.
- Snapshot historis yang berisi kalkulasi BPJS lama tidak diubah.

### Migration cleanup

- Migration mengarsipkan semua definisi komponen non-default serta semua assignment aktif
  non-default di setiap database tempat migration dijalankan.
- Proposal komponen/assignment yang pending ditandai dibatalkan melalui event/audit
  sehingga riwayatnya tetap tersedia.
- Migration tidak menghapus hard-delete katalog, assignment, payroll snapshot, detail,
  payroll final, approval, atau audit.
- Migration melakukan preflight jumlah record per kategori tanpa menampilkan nominal atau
  data pribadi. Ia fail-closed bila empat kode default tidak dapat dibedakan dengan aman
  dari data non-default.
- Down migration tidak boleh menghapus histori atau diam-diam mengaktifkan kembali
  komponen yang sudah diarsipkan. Pemulihan data dilakukan melalui prosedur eksplisit dan
  tercatat, bukan rollback otomatis.

### Presentasi halaman dan slip

- Ringkasan menampilkan satu baris per karyawan dengan identitas ringkas, total per bucket,
  dan status kelengkapan.
- Detail karyawan menampilkan tiap komponen dengan jenis, rumus, nilai, tanggal efektif,
  status, dan aksi yang sesuai permission.
- Detail payroll dan slip menampilkan earning, potongan karyawan, THP, kontribusi
  perusahaan terpisah, adjustment satu periode, dan jejak formula.
- Untuk position_allowance tampilkan persentase × Upah Tetap Awal periode = nominal.
- Aksi edit, arsip, dan adjustment memberi feedback hasil nyata; form menyediakan state
  loading, kosong, sukses, invalid, error, disabled, dan denied. Tampilan mobile tidak
  overflow horizontal yang tidak disengaja dan alur dapat dipakai dengan keyboard.

## Kontrak implementasi dan permission

Permission dicek pada route/service, bukan nama role di template. Role mapping yang
disepakati:

- Admin dan Bendahara: mengelola katalog/assignment yang berizin dan melihat payroll.
- Bendahara: membuat adjustment satu periode, mengonfirmasi kuantitas nol, dan meminta
  hitung ulang.
- Pimpinan: menyetujui atau mengembalikan hasil payroll.
- Karyawan: membaca slip miliknya saja.
- Auditor: read-only sesuai scope.

Gunakan permission yang sudah ada bila sesuai; ticket tahap berikutnya harus mendaftar
permission baru secara idempotent bila diperlukan. Payroll final tetap immutable dan
finalization_enabled tetap false.

## Seam test yang disetujui

1. **Component configuration service:** seam publik untuk menyimpan/arsip definisi dan
   assignment secara langsung serta mengubah status global default. Uji actor/permission,
   tanggal efektif, before/after audit, larangan menonaktifkan base_salary, dan tidak
   adanya proposal komponen yang menahan perubahan.
2. **Resolver dan calculator:** EffectiveCompensationResolver/PayrollCalculator menguji
   default nonaktif tanpa incomplete blocker, formula terlindungi, komponen BPJS manual,
   tanpa fallback BPJS otomatis, PPh21 otomatis, treatment komponen adjustment, gross-up
   pasca-TER, total dan formula trace.
3. **Adjustment dan hitung ulang eksplisit:** PayrollAdjustmentService menerima karyawan,
   periode payroll, komponen, nominal, alasan, keterangan, dan aktor Bendahara; PayrollService
   menghitung ulang dengan expected revision dan menghasilkan snapshot baru. Uji nominal
   tidak mengubah assignment berulang, stale revision ditolak, adjustment tampil pada
   revisi baru, dan snapshot sebelumnya tetap utuh.
4. **Migration persistence:** migration dan repository pada database test terisolasi
   menguji empat komponen default dipertahankan, semua definisi/assignment non-default
   diarsipkan, proposal pending dibatalkan, event historis disimpan, payroll snapshot
   tetap sama, idempotency, dan rollback aman.
5. **Browser payroll-component flow:** agent-browser menguji ringkasan → detail, edit dan
   arsip assignment, penambahan adjustment, hitung ulang eksplisit, tampilan slip,
   persistence setelah refresh, method/status/content-type, feedback, viewport desktop
   dan mobile, keyboard/focus, serta jalur invalid/denied untuk role tidak berizin.

Pengguna menyetujui kelima seam pada 2026-10-13. Tahap to-spec tidak mencakup implementasi
kode atau test aplikasi.

## Acceptance criteria

1. Migration mengarsipkan semua non-default tanpa menghapus snapshot, detail, atau audit;
   proposal pending memiliki status terminal dan event pembatalan.
2. base_salary tidak dapat dinonaktifkan. Tiga default lain dapat diaktif/nonaktifkan
   global; komponen nonaktif disengaja tidak membuat status incomplete.
3. Perubahan langsung Admin/Bendahara pada katalog, status global, atau assignment
   meninggalkan audit dan tanggal efektif; perubahan tidak mengubah snapshot sampai hitung
   ulang eksplisit.
4. Hitung ulang pada periode sama membuat revision baru dan menjaga semua revisi terdahulu.
5. Adjustment Bendahara memakai komponen bernama, nominal tetap, alasan dan keterangan;
   adjustment berlaku hanya sekali pada periode itu dan tercetak pada slip tanpa mengubah
   assignment bulanan.
6. Perubahan jumlah komponen mengikuti treatment/taxable/gross-up komponen. PPh21 tetap
   otomatis; BPJS tidak dihitung otomatis; nominal BPJS manual masuk ke bagian slip yang
   benar.
7. Employer contribution tidak memengaruhi THP; gross-up tetap pasca-TER tanpa hitung
   ulang TER.
8. Halaman komponen memakai ringkasan lalu detail dan menyediakan aksi pengelolaan
   assignment tersimpan dengan validasi, feedback, permission, responsivitas, dan audit.
9. Formula, kuantitas tervalidasi, hari hadir, lembur bulan sebelumnya, jejak hitung,
   presisi dua desimal, dan privasi slip dari spec 27 tetap teruji.
10. Payroll tetap draft; spec dan UI tidak menyatakan finalisasi, pembayaran produksi,
    pajak/BPJS final, atau UAT production telah diterima.

## Out of scope

- Finalisasi payroll, pembayaran bank, dan penggunaan payroll production.
- Kalkulasi rate/cap BPJS otomatis atau penetapan legalitas policy PPh21/BPJS.
- Perubahan sumber attendance, lembur, cuti, dinas, atau transaksi operasional.
- Formula bebas, perubahan framework, dan penghapusan histori payroll.
- Penerbitan tiket implementasi; tiket dibuat pada tahap to-tickets setelah scope, ukuran,
  dan dependency disetujui.

## Status

Spec dipublikasikan pada parent issue #4 pada 2026-10-13 dan berstatus READY_FOR_AGENT.
Issue implementasi #10–#13 sudah dibuat dengan dependency GitHub native. Parent tetap
terbuka sebagai payung dan progress ledger.

| Tahap | Status | Bukti / dependency |
| --- | --- | --- |
| 28A | DONE; issue #10 ditutup setelah migration, regresi, scoped UAT, dan two-axis code review lulus. Riwayat audit dapat dimuat bertahap tanpa batas halaman tetap. | Issue #10 CLOSED; `HANDOFF-20261013-PAYROLL-COMP-28A-IMPLEMENTATION.md` |
| 28B | READY; blocker #10 sudah selesai dan issue #11 actionable. | Issue #11 `ready-for-agent`; dependency #10 terpenuhi |
| 28C | BLOCKED sampai #11 ditutup. | Issue #12 blocked by #11 |
| 28D | BLOCKED sampai #12 ditutup. | Issue #13 blocked by #12 |
