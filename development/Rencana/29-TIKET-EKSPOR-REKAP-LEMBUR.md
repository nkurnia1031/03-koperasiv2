# GitHub ticket - Ekspor Rekap Lembur Excel

```text
task: HRD-OVERTIME-EXCEL-EXPORT
status: DONE
parent_issue: #24
implementation_issue: #25
tracker: https://github.com/nkurnia1031/03-koperasiv2/issues/24
```

## Parent issue - published spec

**Title:** `[HRD] Spec ekspor rekap lembur per bulan ke Excel`

**Issue:** [#24](https://github.com/nkurnia1031/03-koperasiv2/issues/24)

**Labels:** `enhancement`, `ready-for-agent`.

## Child issue 01 - implementation

**Title:** `[HRD] Ekspor rekap lembur bulanan ke Excel`

**Issue:** [#25](https://github.com/nkurnia1031/03-koperasiv2/issues/25)

**Parent:** #24, linked as a native GitHub sub-issue.

**Blocked by:** None. The parent spec is organizational and is not an implementation blocker.

**What to build:** Dari halaman Manajemen Lembur, Admin/pengurus dapat mengunduh workbook XLSX
yang mengikuti filter aktif dan menunjukkan jam serta nilai lembur per karyawan dan total per
bulan, lengkap dengan rincian pengajuan sumber.

**Acceptance criteria:**

- [x] Tombol ekspor tersedia pada Manajemen Lembur dan mengirim filter tanggal, karyawan, serta
      justifikasi yang aktif.
- [x] File unduhan XLSX berisi lembar Ringkasan Bulanan dan Rincian Pengajuan dengan subtotal
      per bulan/karyawan dan total semua karyawan.
- [x] Bulan laporan memakai `work_date`; jam dan biaya `approved`/`payroll_locked` dibedakan dari
      jam serta estimasi pending; rejected tidak menambah biaya disetujui.
- [x] Workbook menjelaskan bahwa nominal adalah nilai kalkulasi berdasarkan bulan kerja, bukan
      bukti pembayaran aktual atau nilai payroll final.
- [x] Hanya pengguna berpermission `hrd.overtime.manage` yang dapat mengunduh; periode invalid
      atau terlalu panjang ditolak.
- [x] Formula injection dicegah dan nilai tanggal/jam/Rupiah diformat dengan benar.
- [x] PHPUnit membuktikan grouping, rekonsiliasi totals, pemisahan status, dan keselamatan isi
      workbook; Playwright membuktikan unduhan, filter, serta jalur denied.
- [x] UAT manual hanya dilakukan bila diperlukan, dengan issue skenario dan izin eksplisit
      pengguna sebelum eksekusi.

**Labels:** `enhancement`, `ready-for-agent`.

## Implementation evidence

```text
task: HRD-OVERTIME-EXCEL-EXPORT
status: DONE
issue: #25
commit: 974da90
phpunit: 12 overtime tests, 105 assertions passed
playwright: 5 tests passed (download/filter reconciliation, employee denied, guest denied, period limit, malformed date)
manual: NOT_RUN — Playwright covered the required paths without an unexplained gap
handoff: development/Rencana/HANDOFF-20261015-OVERTIME-EXCEL-EXPORT.md
```

## Execution record

Parent issue dibuat lebih dulu dengan label `enhancement` dan `ready-for-agent`; child issue #25
dibuat dengan relasi native GitHub ke #24. Tidak ada dependency blocker antar-child karena hanya
ada satu tiket implementasi. Issue #25 ditutup setelah acceptance dan verification evidence
disinkronkan; parent issue #24 tetap terbuka.
