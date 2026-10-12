# Catatan GitHub issues - Alur komponen gaji

Status per 2026-10-12: parent [#4](https://github.com/nkurnia1031/03-koperasiv2/issues/4) tetap OPEN sebagai umbrella; #5–#8 CLOSED setelah acceptance tahapnya; #9 OPEN / PARTIAL dan menjadi frontier saat ini. Child issue terhubung ke parent, dan dependency antar-child tercatat sebagai native GitHub dependencies. GitHub adalah sumber status/dependency; [spec 27](27-SPEC-IMPLEMENTASI-ALUR-KOMPONEN-GAJI.md) adalah kontrak implementasi, [dokumen 26](26-KEPUTUSAN-ALUR-KOMPONEN-GAJI.md) adalah keputusan bisnis, dan handoff bertanggal adalah bukti penerimaan.

- `PAYROLL-COMP-27A`: [#5 — Katalog, assignment, dan approval](https://github.com/nkurnia1031/03-koperasiv2/issues/5)
- `PAYROLL-COMP-27B`: [#6 — Resolver, quantity providers, dan kalkulator](https://github.com/nkurnia1031/03-koperasiv2/issues/6)
- `PAYROLL-COMP-27C`: [#7 — Revisi snapshot dan alokasi lembur](https://github.com/nkurnia1031/03-koperasiv2/issues/7)
- `PAYROLL-COMP-27D`: [#8 — UI payroll review dan rincian slip](https://github.com/nkurnia1031/03-koperasiv2/issues/8)
- `PAYROLL-COMP-27E`: [#9 — Regresi, role UAT, dan handoff](https://github.com/nkurnia1031/03-koperasiv2/issues/9)

Native GitHub blockers: #6 is blocked by #5; #7 by #6; #8 by #5, #6, and #7; #9 by #8.
Because #5–#8 are closed, #9 is the current actionable frontier.

## Parent issue

**Title:** `[Payroll] Implementasikan alur komponen gaji dari definisi sampai slip`

**Tracker state:** OPEN / `ready-for-agent`; spec sudah dipublikasikan dan issue ini menjadi umbrella/progress ledger.

**Published body:**

Issue #4 now contains the complete spec 27 and this synchronized progress checklist. This local
file records the publication breakdown; keep the GitHub body and spec aligned when decisions change.

Child issues:

- [x] `PAYROLL-COMP-27A` - Katalog, assignment, dan approval; #5 CLOSED.
- [x] `PAYROLL-COMP-27B` - Resolver, quantity providers, dan kalkulator; #6 CLOSED.
- [x] `PAYROLL-COMP-27C` - Revisi snapshot dan alokasi lembur (migration, backfill, persistence, dan concurrency gate lulus pada development lokal).
- [x] `PAYROLL-COMP-27D` - UI payroll review dan rincian slip; #8 CLOSED after scoped browser evidence and fixed-point review.
- [ ] `PAYROLL-COMP-27E` - Regresi, role UAT, dan handoff; #9 OPEN / PARTIAL.

Selesaikan dependency berurutan. Setiap child wajib mengulang `git status --short` dan Graphify task query, memeriksa worktree dirty, menyimpan test-first evidence, memperbarui Graphify setelah perubahan source, serta tidak menghapus data finansial/audit/final.

## Child issue PAYROLL-COMP-27A

**Tracker status:** CLOSED; evidence is in `HANDOFF-20261011-ALUR-KOMPONEN-GAJI-27A.md` and the later database verification in 27C.

**Title:** `[Payroll] Terapkan katalog dan assignment komponen dengan maker-checker`

**Label on publication:** `ready-for-agent`; removed when the issue was closed.

**Depends on:** Parent issue; tidak bergantung pada kalkulator baru.

**Owned paths:** `app/HRD/Modules/Payroll/Components/**`, migration katalog/assignment baru, test service komponen/assignment dan definisi workflow payroll yang diperlukan.

**Forbidden paths:** `PayrollCalculator.php`, `PayrollService.php`, UI payroll review/slip, generic `WorkflowService`, semua alur bonus satu kali.

**Body / acceptance:**

- Empat protected codes (`base_salary`, `position_allowance`, `attendance_allowance`, `overtime_rate`) selalu tersedia dan rumus/jenisnya tidak dapat diedit/diarsipkan melalui katalog dinamis.
- Komponen dinamis membatasi formula ke fixed recurring monthly, hourly, daily atau persentase komponen bernama; treatment dan gross-up flag tersimpan terpisah; gross-up hanya untuk deduction dan default off.
- Assignment eksplisit per karyawan, mempunyai tanggal efektif/version, source code harus dari allowlist, dan perubahan menjadi pending/proposed sampai disetujui.
- Gunakan workflow Admin maker -> Bendahara checker -> Pimpinan approver. Creator tidak bisa memutuskan proposal sendiri; perubahan, rejection, actor dan timestamp dapat diaudit.
- Bonus/insentif satu kali tidak dapat disimpan sebagai salary component.
- Tambahkan tests untuk validasi formula, protected code, overlap/effective date, creator-self-approval, role/permission, idempotency dan audit.

## Child issue PAYROLL-COMP-27B

**Tracker status:** CLOSED; evidence is in `HANDOFF-20261011-ALUR-KOMPONEN-GAJI-27B.md` and the later database verification in 27C.

**Title:** `[Payroll] Hitung komponen wajib dan dinamis dari sumber tervalidasi`

**Label on publication:** `ready-for-agent`; removed when the issue was closed.

**Depends on:** `PAYROLL-COMP-27A`.

**Owned paths:** `EffectiveCompensationResolver.php`, `PayrollCalculator.php`, `PaidMinutesResolver.php` bila diperlukan, quantity registry/provider baru di Payroll, adapter attendance untuk hari hadir valid, unit/integration tests terkait.

**Forbidden paths:** schema run history dan overtime allocation, UI, `Link.php`, finalization service, policy legal tax/BPJS.

**Body / acceptance:**

- Resolve versi assignment disetujui yang efektif di dalam periode dan gunakan seluruh tarif tersebut untuk seluruh periode; hasil deterministik saat ada versi lebih dari satu.
- Hitung base salary dari nominal bulanan dan menit dibayar; position allowance dari persen * base periode setelah kenaikan; attendance allowance dari distinct date explicit accepted + actual minutes positif dengan tarif penuh; exclude trip/leave/holiday.
- Hitung formula dinamis yang ditentukan 27A dari source allowlist dengan unit yang cocok. Provider mengembalikan status, quantity, source period, IDs, cutoff/approval time dan source hash. Source tanpa kontrak/validasi diblokir.
- Komponen percentage mengevaluasi urutan dependency stabil dan menolak cycle. Formula line menyimpan basis, rate/percent, quantity, amount dan trace.
- Mandatory missing menandai employee incomplete. Source valid zero hanya diteruskan setelah konfirmasi Bendahara dengan actor/time.
- Pertahankan precision kalkulasi 2 desimal dan gross-up post-TER draft; employer contribution tidak memengaruhi THP.
- Tests mencakup tiap rumus, effective date, status attendance kosong/accepted, unit mismatch, missing/unvalidated/zero source, cycle, rounding, gross-up dan employer contribution.

## Child issue PAYROLL-COMP-27C

**Tracker status:** CLOSED; evidence is in `HANDOFF-20261011-ALUR-KOMPONEN-GAJI-27C.md`.

**Title:** `[Payroll] Simpan revisi kalkulasi immutable dan alokasi lembur unik`

**Label on publication:** `ready-for-agent`; removed when the issue was closed.

**Depends on:** `PAYROLL-COMP-27B`.

**Owned paths:** `PayrollService.php`, `PayrollRepository.php`, payroll calculate/recalculate action, migration run/revision dan overtime allocation, payroll allocation tests.

**Forbidden paths:** mengubah workflow approval lembur, mengubah atau menghapus payroll final/slip, pembayaran bank, policy final tax/BPJS.

**Body / acceptance:**

- Initial calculate membuat run; recalculate selalu explicit, mencatat actor/time, expected revision dan pilihan target periode untuk overtime terlambat.
- Tiap run menambah revision immutable untuk input, details, calculation output dan source hash. Tidak ada penghapusan run/detail/snapshot sebelumnya; review membaca active revision.
- Missing mandatory atau sumber yang belum valid membuat employee incomplete dan mencegah periode masuk review.
- Overtime memakai sumber approved dari bulan kalender sebelum periode target dan rate pada periode pembayaran. Bendahara dapat memilih target periode saat recalculate untuk overtime yang terlambat disetujui.
- Unique source allocation dan transaction/concurrency test membuktikan satu overtime source hanya dibayar sekali; simpan source month, source ID, target period, rate, actor dan revision.
- Valid zero confirmation terikat ke employee/component/source/revision dan tidak dapat di-replay menjadi pembayaran.
- Migration aditif mempertahankan row dan snapshot historis; finalization disabled dan final snapshot tidak disentuh.
- Tests mencakup recalc baru/revisi, rollback atomik, concurrent duplicate, stale revision, late overtime, dan historis/final immutable.

**Status implementasi 2026-10-11:** service revisions, audit konfirmasi nol, target lembur eksplisit,
unique allocation, migration/backfill legacy, permission Bendahara, dan scoped unit/contract tests
tersedia lokal. Migration 27A dan 27C sudah `up` pada environment development lokal; backfill terverifikasi,
database persistence dan two-connection unique-allocation test lulus. Suite payroll scoped lulus 36 tests /
237 assertions. Handoff rinci: `HANDOFF-20261011-ALUR-KOMPONEN-GAJI-27C.md`.

## Child issue PAYROLL-COMP-27D

**Tracker status:** CLOSED; fixed-point two-axis code review passed and issue #8 is closed. Role-wide cross-ticket UAT remains in 27E.

**Title:** `[Payroll] Tampilkan status dan jejak komponen pada review dan slip`

**Suggested label:** `ready-for-agent`

**Depends on:** `PAYROLL-COMP-27A`, `PAYROLL-COMP-27B`, `PAYROLL-COMP-27C`.

**Owned paths:** Blade views/assets komponen, payroll review dan slip; presenter/view model untuk run aktif dan final snapshot.

**Forbidden paths:** formula business logic di JavaScript/view, finalization enablement, transfer bank, data payroll employee lain tanpa permission.

**Body / acceptance:**

- Form assignment memperlihatkan tarif/formula, source pilihan dan tanggal efektif; jabatan menampilkan `persentase * Upah Tetap Awal periode = nominal`.
- Payroll review menunjukkan status complete/incomplete, alasan blokir, revisi aktif, source/cutoff dan tindakan recalculation yang eksplisit.
- Jejak komponen menunjukkan formula, source quantity, unit, rate/percent, base component dan amount. Employer contribution ada di bagian terpisah di luar THP.
- Slip final merender rincian dari immutable final snapshot/view model, dengan formatting dipisahkan dari angka 2 desimal kalkulasi. Finalization tetap disabled.
- Gunakan `admin-panel-ux`, design read, audit UX, responsive/keyboard checks, serta `agent-browser` scope `kjppt-payroll-component-flow`. Bukti harus mencakup interaction, response, feedback, state, persistence, negative/denied dan desktop/mobile.

## Child issue PAYROLL-COMP-27E

**Tracker status:** OPEN / PARTIAL; issue #8 is closed, so #9 is actionable. Browser calculate/recalculate, zero confirmation, and late-overtime allocation evidence remains.

**Title:** `[Payroll] Jalankan regresi dan UAT lintas-role alur komponen gaji`

**Suggested label:** `ready-for-agent`

**Depends on:** `PAYROLL-COMP-27D`.

**Owned paths:** `development/tests/HRD/Payroll/**`, `development/tests/browser/**` untuk scope baru, `development/Rencana/` handoff/UAT evidence.

**Forbidden paths:** browser auth JSON, data payroll final/audit produksi, perubahan formula di source hanya untuk membuat test lulus.

**Body / acceptance:**

- Jalankan full test payroll dan regresi komponen, migrations pada database test yang diotorisasi, dan browser UAT role-valid Admin, Bendahara, Pimpinan serta akses slip employee.
- Buktikan konfigurasi, approval separation, valid/invalid assignment, calculate, blocked incomplete, zero confirmation, late overtime selection, recalculate revision, no duplicate, trace, role privacy dan refresh persistence.
- Catat browser evidence sesuai AGENTS.md dan update Graphify setelah source terakhir berubah.
- Handoff menyatakan scope/bukti/risiko yang benar; tidak mengklaim payroll production, final tax/BPJS, bank transfer, finalization, atau UAT yang belum dijalankan.
