# 21G — Regresi, UAT, dan Handoff Payroll

## Hasil akhir dan acceptance

Rencana 21 dinyatakan selesai bila migration, formula, calendar, approval timing, snapshot, UI, permission, dan regresi koperasi lulus. Tidak ada finalisasi production sebelum Admin/Bendahara menyetujui policy pajak, BPJS, kalender, pembulatan, dan contoh slip.

`depends_on`: `21A–21F`, `90-INTEGRASI-DAN-REGRESI`, `99-UAT-ROLLOUT-DAN-HANDOFF`. `owned_paths`: payroll tests, browser evidence scope 21, UAT handoff, defect log, dan dokumentasi operasi. Forbidden: menghapus data production, memaksa migration production, atau melewati backup/rollback.

## Graphify dan verifikasi

```text
graphify query "Rencana 21 payroll regression UAT browser formula calendar snapshot"
graphify update .
```

Jalankan `php -l`, PHPUnit payroll dan suite penuh, `git diff --check`, migration `up/down/up` pada disposable DB/local dengan backup, serta pemeriksaan route HTML/API. Browser wajib menggunakan `agent-browser`, session `kjppt-21-payroll-adjustment`, dan membuktikan precondition, interaction, request/status/content type, feedback, DOM/data state, persistence, negative path, dan screenshot desktop/mobile.

## Matrix UAT minimum

- Admin mengubah policy 480/5/4, menambah/override libur, lalu melihat audit.
- Absensi valid, sakit approved, dinas approved, holiday, weekend, overlap tanggal, dan tanpa absensi.
- Lembur approved masuk periode berikutnya; pending/rejected tidak masuk; rate tiap karyawan benar.
- Klaim dinas verified sebelum cutoff masuk; sesudah cutoff menunggu.
- Tanggal 25 weekend tetap 25; net negatif terlihat sebagai warning draft dan tidak dapat difinalisasi.
- Policy baru tidak mengubah payroll historis; recalculate idempotent.
- Permission non-admin ditolak; CSRF salah 419; data/SQL/path/secret tidak bocor.
- Regresi login, workspace, anggota, simpanan, Umroh, export, HRIS, dan sidebar tetap lulus.

## Handoff

Laporan akhir harus mencantumkan status `DONE/PARTIAL/BLOCKED`, file berubah, `git diff --stat`, migration sebelum/sesudah, test dan nama kegagalan, browser evidence, query Graphify/update, risiko bisnis, keputusan UAT yang belum ada, `agy: not used — temporary direct-execution policy`, dan rekomendasi rollout/rollback.
