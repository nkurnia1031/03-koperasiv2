# 22F — Finalisasi, Snapshot, Slip, dan Koreksi Pasca-final

## Hasil akhir dan acceptance

Payroll hanya dapat difinalkan setelah workflow lengkap, semua adjustment accepted/rejected,
net valid, policy/sumber tersnapshot, dan Pimpinan menyetujui. Finalisasi mengunci period,
payroll, detail, adjustment, dan snapshot dalam satu transaksi. Slip menampilkan hasil final.

`depends_on`: `22C`, `22D`, `22E`, `21E`, policy pajak/BPJS, dan slip generator bila sudah ada.

## Graphify dan konteks

```text
graphify query "payroll finalize lock snapshot payslip adjustment post final correction audit"
graphify path "hr_payrolls" "hr_payroll_input_snapshots"
```

Baca finalization service/controller, payroll schema, policy/tax/BPJS calculator, payslip,
audit, permission, dan test concurrency maksimal 8–12 file.

## Kontrak finalisasi

Finalisasi memverifikasi:

- status period `approved` dan approval Pimpinan valid;
- tidak ada adjustment `proposed` atau stale preview;
- seluruh input hash dan policy version tersedia;
- net tidak negatif;
- statutory output dan data penerima sesuai policy aktif;
- actor memiliki `hrd.payroll.finalize` dan bukan pembuat approval terakhir bila policy
  segregation mewajibkan pemisahan.

Simpan final hash, finalized actor/time, approval correlation, adjustment snapshot, dan
rekonsiliasi gross/deduction/net. Jangan menghapus atau mengubah attendance, leave, overtime,
trip, audit, atau adjustment history. Koreksi setelah final berupa reversal/carry-forward
periode berikutnya dengan approval baru.

## Pajak/BPJS dan keamanan

PPh 21, bukti potong, BPJS Kesehatan, dan BPJS Ketenagakerjaan harus mengikuti policy
bertanggal efektif serta sumber resmi yang telah disetujui. Jangan mengunci tarif di source
code atau membolehkan Bendahara mengganti pajak/BPJS sebagai angka bebas tanpa jejak.
Gunakan masking untuk role tanpa `hrd.payroll.sensitive`.

## Verifikasi, ownership, handoff

Uji finalisasi normal, net negatif, approval kurang, pending adjustment, concurrent finalize,
retry idempotent, slip sebelum/sesudah adjustment, reversal, akses silang karyawan, dan
audit. Migration/schema tidak boleh dirusak saat down/up pada disposable DB.

`owned_paths`: finalization service, snapshot/slip integration, finalization tests, dan
kontrak 22F. Forbidden: source attendance, payment bank, global auth, dan production data.

Jalankan `php -l`, PHPUnit, `git diff --check`, dan `graphify update .`. Handoff menyebut
lock strategy, hash, permission, test, dan blocker produksi. `agy: not used — temporary
direct-execution policy`.
## Status implementasi 2026-09-09

**PARTIAL — DISPOSABLE UAT PASS, PRODUCTION OFF.** `PayrollFinalizationService` dan
migration snapshot/slip/integrity sudah fail-closed: policy finalisasi+produksi, period
`approved`, approval Pimpinan, adjustment settled, payroll approved, net nonnegatif, dan
snapshot sumber/policy/approval wajib tersedia sebelum satu transaksi mengunci period,
payroll, detail, dan slip. Retry idempoten mengembalikan finalization/slip/hash yang sama.

Pada `testing_db` disposable, UAT 22F membuktikan dua period finalized, masing-masing enam
slip, hash dan snapshot terisi, retry period pertama idempoten, serta koreksi pasca-final
diterima sebagai carry-forward ke period berbeda dengan `reference_payroll_id`; payroll
sumber tetap `final`. Browser `agent-browser` membuktikan Admin melakukan POST finalisasi
200, slip tampil dan tetap ada setelah refresh, serta GET endpoint mutasi ditolak 405.

Database aplikasi tetap aman: `.env` dikembalikan ke database semula, policy testing
dikembalikan `finalization_enabled=false` dan `production_enabled=false`, dan tidak ada
klaim transfer bank, pajak/BPJS final, atau sign-off produksi. Koreksi final tetap wajib
melewati reversal/carry-forward dan approval baru.
