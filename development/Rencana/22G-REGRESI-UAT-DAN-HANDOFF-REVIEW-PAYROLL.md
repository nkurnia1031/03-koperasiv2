# 22G — Regresi, UAT, dan Handoff Review Payroll

## Hasil akhir dan acceptance

Fitur review/adjustment payroll lulus unit, integration, authorization, browser UX, dan UAT
berbasis role. Payroll belum boleh production-ready bila policy, bukti, approval, pajak/BPJS,
atau simulasi paralel belum ditandatangani pihak yang berwenang.

`depends_on`: `22A`–`22F`, `21G`, `90`, dan `99`.

## Graphify dan konteks

```text
graphify query "payroll adjustment regression UAT Admin Bendahara Pimpinan finalization browser"
graphify update .
```

Baca test baru dan handoff 22A–22F, bukan seluruh source. Konteks tambahan hanya diminta jika
test menunjuk regresi pada modul absensi, cuti, lembur, dinas, komponen, atau workflow.

## Skenario UAT wajib

- Admin membuat koreksi menit dengan bukti; absensi asli tetap sama.
- Admin membuat bonus/pendapatan satu kali; dampak taxable/BPJS terlihat sesuai policy.
- Bendahara memeriksa, mengubah usulan, menerima/menolak, dan mengirim ke Pimpinan.
- Pembuat adjustment tidak dapat menyetujui miliknya sendiri.
- Pimpinan menyetujui, mengembalikan, dan menolak dengan alasan.
- Adjustment setelah approval mengulang review yang tepat.
- Lembur/klaim tidak terhitung dua kali; payroll recalculate idempotent.
- Net negatif hanya warning draft dan menolak finalisasi.
- Payroll final terkunci; koreksi pasca-final menjadi reversal/carry-forward.
- Role tanpa permission, CSRF salah, versi stale, bukti hilang, dan periode terkunci ditolak.
- Karyawan hanya melihat slip/hasil miliknya; data sensitif role lain tetap masked.

## Browser dan verifikasi teknis

Browser wajib memakai `agent-browser`, session `kjppt-22-payroll-adjustment`, dan membuktikan
precondition, action, request method/status/content type, feedback, resulting state,
persistence setelah refresh, negative path, serta screenshot desktop/mobile. Screenshot bukan
bukti tunggal. Jalankan `php -l`, PHPUnit terfokus dan penuh, migration `up/down/up`,
`git diff --check`, accessibility/overflow/console check, dan `graphify update .`.

Jangan menghapus data payroll, audit, financial, atau final hanya untuk cleanup. Pakai data
uji bertanda pada DB disposable/local, backup sebelum migration, dan rollback bila diperlukan.

## Ownership, kegagalan, handoff

`owned_paths`: UAT evidence, defect log, test scope 22, dan handoff final. Forbidden: perubahan
kode di luar defect yang terbukti, production migration, dan bypass approval.

Jika ada kegagalan, klasifikasikan `BLOCKED` bila aturan bisnis belum diputuskan, `PARTIAL`
bila implementasi ada tetapi acceptance belum lulus, dan `FAILED` bila regresi serius. Jangan
menyembunyikan defect sebagai warning biasa.

Handoff memuat status, file/diff stat, migration, matriks role, kasus lulus/gagal, bukti
browser, policy pajak/BPJS yang belum disahkan, risiko, rollback plan, dan rekomendasi go/no-go.
`agy: not used — temporary direct-execution policy`.
## Status handoff 2026-09-09

**PARTIAL — UAT CORE PASS, NO-GO FOR PRODUCTION.** Regresi lulus: non-database
**239 tests, 5032 assertions, 8 skipped**; Access+Payroll+Workflow dengan DB disposable
**90 tests, 2990 assertions, 1 skipped**; integration DB **9 tests, 336 assertions**.
Migration `up/down/up` pada `testing_db` dengan backup di luar repository PASS.

Browser UAT scope `kjppt-22-payroll-adjustment` pada `testing_db` membuktikan CRUD
adjustment bertanda, persistence, self-approval denied, accept/approval Bendahara lalu
Pimpinan, reopen setelah adjustment baru, serta rincian taxable/BPJS. Jalur GET pada
endpoint mutation ditolak **405**. Scope 22F menambah finalisasi Admin via POST **200**, enam
slip immutable yang tampil, persistence setelah refresh, dan GET finalization ditolak **405**.
Finalisasi period pertama retry-idempoten; koreksi pasca-final diterima sebagai carry-forward
ke period berbeda dan payroll sumber tetap final. Production tetap **NO-GO**: policy testing
dikembalikan OFF, database aplikasi tidak disentuh untuk finalisasi, dan sign-off pajak/BPJS,
backup/rollback, negative-net blocking, reversal operasional, serta UAT bisnis formal masih
menjadi prerequisite release.
