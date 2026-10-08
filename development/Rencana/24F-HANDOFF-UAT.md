# Handoff UAT 24F - Regresi Lintas Modul HRD

task: 24F
status: PARTIAL
scope: UAT interface lintas Absensi, Lembur, Cuti & Izin, Perjalanan Dinas, dan Settlement; seluruh data bertanda UAT-24 dipertahankan di database lokal.
files_changed:
  - app/HRD/Modules/Attendance/module.php
  - views/Pages/HRD/Attendance/Index.blade.php
  - views/Pages/HRD/Attendance/Management.blade.php
  - views/Pages/HRD/Leave/Management.blade.php
  - views/Pages/HRD/Overtime/Index.blade.php
  - views/Pages/HRD/Overtime/Recap.blade.php
  - views/Pages/HRD/BusinessTrip/Detail.blade.php
  - views/Pages/HRD/BusinessTrip/Settlement.blade.php
  - development/tests/HRD/Attendance/AttendanceContractTest.php
  - development/Rencana/24-README-ORKESTRASI-UAT-LINTAS-MODUL-HRD.md
  - development/Rencana/24A-HANDOFF-UAT.md
  - development/Rencana/24B-HANDOFF-UAT.md
  - development/Rencana/24C-HANDOFF-UAT.md
  - development/Rencana/24D-HANDOFF-UAT.md
  - development/Rencana/24E-HANDOFF-UAT.md
  - development/Rencana/24F-REGRESI-LINTAS-MODUL-DAN-HANDOFF-UAT.md
  - development/Rencana/24-INPUT-REVIEW.md
diff_stat: tracked source scope 4 files, 141 insertions and 261 deletions; new UAT plans, handoffs, screenshots, and untracked task views are listed separately by `git status --short`.
tests: `vendor/bin/phpunit development/tests` -> PASS, 267 tests, 5571 assertions, 8 skipped; PHP lint on touched PHP/Blade files -> PASS; `git diff --check` -> PASS with existing LF/CRLF warnings only.
browser: session `kjppt-24-uat2`, role switching performed through the available Login as interface; requests were checked for method/status/content type, feedback and post-refresh state.

## Bukti per modul

- Absensi: Karyawan opened Absensi through the employee menu. Browser reported camera device unavailable and geolocation permission denied, so no artificial check-in was forced. Admin management successfully filtered records, invalidated and restored one record, processed bulk invalidation and bulk restore, and selected a center point on the Leaflet map without saving a production location change. POST validity actions returned 200 and records remained stored.
- Cuti & Izin: Karyawan submitted `Izin sakit` for the UAT date. Admin saved the annual limit and reviewed the request; Ketua approved it after switching role through the interface. The request persisted as approved and payroll valid. Direct employee access to management returned 403.
- Lembur: Karyawan form confirmed date plus time-only fields and checkbox justifications. New submit on a date without attendance returned 422; existing duplicate dates returned 409. Admin management loaded existing UAT records, saved the monthly limit, and displayed total hours, time in, time out, and justifications. The prior `trray_map` fatal path was fixed. A new successful overtime row could not be created because a new attendance was unavailable.
- Perjalanan Dinas: Karyawan created trip `TRIP-20260917164443-628` through the interface. Admin, Bendahara, and Ketua each approved with reason and defense; approval comments persisted in comment history. Separate detail page, itinerary, approval, attachment/audit areas, and responsive layout were checked.
- Settlement: Employee submitted a marked expense with attachment and reason/defense on the ongoing demo trip. Admin edited quantity from 1 to 1.5 with reason/defense; total persisted as Rp375.000 and an expense audit entry was visible. Admin verified the settlement and added a comment. The current settlement UI exposes one management verification step; Bendahara and Ketua were tested for the Dinas approval flow, not invented as an unavailable second settlement step.

## Defects fixed during UAT

- Employee Absensi route existed but was not visible in employee navigation; added the scoped employee navigation item.
- Leaflet picker did not initialize because of invalid asset names and `window.l`; corrected assets/API usage and coordinate attributes.
- Responsive DataTables child-row actions did not run reliably; delegated invalidate, restore, and overtime decision handlers to the document.
- Corrected the `trray_map` fatal typo in overtime justification rendering.
- Corrected targeted copy and labels including timezone, schedule, attendance evidence, overtime wording, and DataTables pagination/info text.
- Confirmed interactive HRD tables use `w-100`; print/PDF-only tables were intentionally excluded.
- Admin pages no longer expose the employee-only “Profil karyawan aktif belum tersedia” context. Employee direct access to admin management is denied with 403.

## Evidence artifacts

- `development/tests/browser/24b-employee-attendance-initial.png`
- `development/tests/browser/24b-employee-attendance-copy-fixed.png`
- `development/tests/browser/24b-admin-attendance-management.png`
- `development/tests/browser/24f-employee-management-denied.png`
- `development/tests/browser/24f-admin-overtime-final.png`
- `development/tests/browser/24e-admin-settlement-final.png`
- Existing Dinas detail and settlement desktop/mobile screenshots listed in `24E-HANDOFF-UAT.md`.

input_review: `development/Rencana/24-INPUT-REVIEW.md` - OPEN REVIEW for interactive camera/GPS or a virtual device; no credentials, tokens, or personal data were copied into the artifact.
risiko: Kamera/GPS environment prevents a genuine new attendance capture; therefore new overtime success cannot be proven. Settlement default Transport had an effective-date/review constraint, so the retained settlement uses a manually entered marked UAT expense. Payroll finalization, tax, BPJS, production deployment, and restoration were not claimed as passed.
next: Human review of `24-INPUT-REVIEW.md`, then rerun 24B and 24C with a headed browser/virtual camera and granted geolocation. After that, repeat 24F browser matrix for remaining 401/405/419, keyboard/focus/reduced-motion, and all role-specific mobile checks.
graphify: Initial query `UAT lintas modul absensi lembur cuti izin perjalanan dinas settlement approval admin bendahara ketua interface`; `graphify update .` completed successfully after source changes; graph warnings were limited to expected unclassified documentation/settings and stale community labels.
agy: not used - temporary direct-execution policy
