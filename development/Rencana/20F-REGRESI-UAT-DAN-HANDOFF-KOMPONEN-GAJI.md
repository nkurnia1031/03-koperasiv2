# 20F — Regresi, UAT, dan handoff komponen gaji

## Hasil akhir

Menyatukan hasil `20B–20E`, menjalankan verifikasi lintas modul, dan menghasilkan
keputusan siap demo atau blocker. Tahap ini tidak mengubah formula bisnis untuk
menutupi test yang gagal.

## Prerequisite dan depends_on

- `20B`, `20C`, `20D`, dan `20E` menyerahkan handoff lengkap;
- database development dapat di-backup/rollback; migration ID sudah diverifikasi;
- `depends_on: [20A, 20B, 20C, 20D, 20E, 11-PAYROLL-DAN-SLIP-GAJI, 99-UAT-ROLLOUT-DAN-HANDOFF]`.

## Graphify dan konteks

```powershell
graphify query "salary components payroll snapshot permission audit browser UAT regression" --budget 3000
graphify path "HRD-Payroll-Components" "hr_payroll_details"
```

Baca handoff `20B–20E`, `development/Rencana/11`, `development/Rencana/12`, `development/Rencana/13`, `development/Rencana/99`,
matrix permission, test payroll, dan test browser scope. Jangan melakukan audit
ulang seluruh source kecuali ada risk note atau test gagal.

## Ownership

`owned_paths`:

- `development/tests/HRD/Payroll/Components/Integration/**`;
- `development/tests/browser/payroll-components-regression.spec.js`;
- `development/Rencana/20/HANDOFF-20F.md`;
- `development/Rencana/11-PAYROLL-DAN-SLIP-GAJI.md` hanya untuk status integrasi;
- `development/Rencana/UAT/DEFECT-LOG.md` untuk defect yang terbukti.

`forbidden_paths`: schema/service/controller/view produksi milik `20B–20E`,
`.env`, data production, backup, `vendor/`, dan `Link.php`.

## Matriks test minimum

- master: create/update/archive level, duplicate code, overlap effective date,
  component `other` bertambah tanpa artificial limit;
- assignment: level 1–3, BPJS/Jamsostek default, tiga quick choice, custom amount,
  employee inactive, overlap, rollback transaksi, dan masking nominal;
- payroll: gross/deduction/net, taxable, employer share, PPh21/BPJS policy, shortage,
  legacy compensation, snapshot/hash, recalculate idempotent, payroll locked;
- authorization: Admin/Super Admin manage, Bendahara sesuai permission, Karyawan hanya
  self bila diizinkan, anggota koperasi biasa tidak mendapat route HRD;
- browser `agent-browser`: session scope 20E, desktop/mobile, HTML vs API content type,
  no overflow, toast tidak tertutup bottom navigation, empty/loading/error/success,
  keyboard focus, refresh tanpa kehilangan state tersimpan;
- regresi: login, workspace switch, employee, attendance, leave, overtime, trip,
  payroll draft, koperasi, export, dan dynamic access.

## UAT bisnis

Gunakan fixture non-production dengan minimal:

- satu karyawan dengan assignment level lengkap;
- satu karyawan dengan nominal BPJS/Jamsostek berbeda;
- satu karyawan dengan dua komponen `other`;
- satu karyawan tanpa assignment untuk empty state;
- satu payroll draft yang sudah snapshot dan satu period locked.

UAT harus mengonfirmasi: definisi Jamsostek, siapa menanggung employee/employer share,
perlakuan pajak, pembulatan, tanggal berlaku, mapping legacy, dan apakah Bendahara
boleh mengubah nominal. Jangan mengaktifkan finalisasi production sebelum sign-off.

## Keamanan dan rollback

- Backup development sebelum migration test; gunakan `up/down/up` pada database disposable.
- Jangan menjalankan restore, migration production, atau menghapus data tanpa otorisasi
  eksplisit. Semua fixture memiliki marker dan cleanup terverifikasi.
- Jika ada mismatch snapshot atau total net, tandai `BLOCKED`; jangan mengubah data
  final untuk membuat test hijau.

## Verifikasi dan handoff

Jalankan `php -l` seluruh PHP berubah, PHPUnit terfokus dan suite payroll, migration
test, endpoint test, `agent-browser`, pemeriksaan diff/ownership, lalu `graphify update .`.

Handoff akhir wajib menyertakan status acceptance, migration/rollback result, test
pass/fail, screenshot scope 20E, keputusan UAT, risk notes, dan rekomendasi apakah
lanjut ke finalisasi/slip atau tetap draft.

