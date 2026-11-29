# Work Order UAT #12 — Global component status and manual BPJS (28C)

```text
task: PAYROLL-COMP-28C / GitHub issue #12 / preparation issue #17
status: PREPARED — deterministic suite authored; UAT NOT_RUN
scope: global optional status, protected base salary, manual BPJS, TER, gross-up, formula traces, validated quantities, immutable history, draft-only review
suite: development/tests/uat/payroll-components-28c.spec.js
runner: development/playwright.uat.config.js
scope name: kjppt-payroll-component-28c
CI command: npm run uat:playwright -- --grep=@28c (working directory: development)
database: synthetic-only disposable MySQL schema from the 28B Actions fixture
authorization: user message “lanjutkan pekerjaan, selesaikan semua tiket” on 2026-11-26 reopens authoring; no manual test permission granted
```

## Resume contract

The 28C job is serialized after the 28B UAT step in the same GitHub Actions job. The 28C fixture
step does not run unless 28B passes. This work order only prepares deterministic CI coverage; it
does not claim either UAT passed. Keep issue #12 open and its acceptance unchecked until its own
28C Actions evidence is inspected.

All accounts are generated with random one-run credentials for the synthetic fixture. Fresh
Admin, Bendahara, and employee-denied browser state files are scoped under
`development/tests/browser/.auth/` and removed by the job's `always()` cleanup. No credentials,
session contents, fixture IDs, or compensation values belong in this file or artifacts.

## Actor, fixture, and safety boundary

- Actor roles: synthetic Admin, synthetic Bendahara with fixture-granted payroll permissions,
  and synthetic employee without payroll management permission.
- Fixture: one marked synthetic employee; one 28B-derived August 2026 draft and complete baseline
  run; one synthetic historical finalized slip used only to check immutable presentation; manual
  component and attendance records created in the disposable Actions schema.
- Database target: exact `kjppt_28b_uat_ci_*` target emitted by the 28B CI provisioner. The setup
  helper rechecks Actions flags, target and connected database, local endpoint, marker, cohort
  count, and disabled finalization before writes. It reads no source application rows.
- Browser sessions: `kjppt-payroll-component-28c`; no existing local session is reused. Playwright
  screenshots, video, and traces remain disabled.
- Output: Playwright reports stay on the ephemeral runner and the workflow removes them. It also
  removes the exact 28B and 28C session files. The MySQL service and schema are discarded with the
  Actions job; no cleanup drops an application database.
- Manual fallback: `NOT_NEEDED` until deterministic CI exposes a specific unresolved visual or
  journey question. Any manual scenario needs its own issue and explicit permission recorded there.

## Steps and pass conditions

| ID | Status | Step | Pass condition |
| --- | --- | --- | --- |
| 12-01 | NOT_RUN | Bendahara submits a late-overtime source ID outside the selected period's valid set. | POST receives a 4xx JSON response and review/snapshot fingerprint is unchanged. |
| 12-02 | NOT_RUN | Recalculate with optional `position_allowance` globally disabled; then use the fixture transition to test missing `base_salary` and restore it. | Disabled optional component is omitted with no blocker; missing protected base creates an incomplete revision and leaves the active snapshot unchanged; restored base permits a complete draft. |
| 12-03 | NOT_RUN | Enable the protected position component in the synthetic fixture and explicitly recalculate. | Formula trace includes percentage, period base, and resulting amount. A later revision is created; earlier snapshots remain available. |
| 12-04 | NOT_RUN | Recalculate manual employee BPJS, employer contribution, taxable and non-taxable earnings, TER, and eligible gross-up. | Employee deduction reduces net pay, employer amount is separate, automatic BPJS details are absent, TER base contains taxable earnings only, and gross-up applies after TER without recalculating the tax base. Expected totals derive from fixture rates and validated quantities; expected TER rate comes from the active `TK/0` bracket for that independently derived base. Compare the rate, amount, and displayed trace base/rate/result. Totals use two decimals. |
| 12-05 | NOT_RUN | Exercise daily, hourly, and percentage formulas with validated attendance/overtime sources, then an invalid source and a valid zero quantity. | Source status, period and cutoff are present; invalid source blocks; valid zero requires audited Bendahara confirmation before the next complete run. |
| 12-06 | NOT_RUN | Refresh the review and read the same-period draft again. | Request and response metadata are checked; review still shows the active complete revision and draft state. |
| 12-07 | NOT_RUN | Read the synthetic historical slip before and after the new calculations. | Displayed hash and details remain byte-for-byte stable; earnings, deductions, employer contributions, and formula trace are present. |
| 12-08 | NOT_RUN | Open review using the employee-denied state; inspect draft usability in desktop, tablet, and mobile projects. | Denied route is 403 HTML; no unintended horizontal overflow; keyboard focus is visible; finalization controls are absent. |

The final fixture verification checks that the original 28B calculation input hash is unchanged,
the synthetic historical slip hash still matches its snapshot, the 28C period and payroll remain
draft, the latest calculation is complete, the cohort has only the expected employee/period/payroll
rows, and production/finalization flags are false.

For TER expectations, the Playwright suite computes the taxable base from the synthetic rates and
validated attendance/overtime quantities, then asks the guarded fixture helper to select the
effective `TK/0` bracket directly from the disposable Actions schema. It compares that expected
rate and amount with the calculation response and verifies that the formula trace shows the same
taxable-only base, rate, and result. This avoids using the payroll response's own rate as its oracle.

## Execution and review notes

- Exact job command: `npm run uat:playwright -- --grep=@28c` from `development/`, after the same
  job has passed `npm run uat:playwright -- --grep=@28b` and the 28C fixture/session steps.
- Do not run PHPUnit, Playwright, or payroll UAT locally. The user requested all app tests at the
  end through GitHub Actions. Static syntax and diff checks may run before that final CI pass.
- Stop if the 28B job fails, any fixture guard rejects the target, a role cannot authenticate, an
  unexpected mutation occurs, the period leaves draft, or a historical hash changes. Report the
  CI step and failure class; do not retry against another database.
- Review is ticket-scoped: inspect #17 preparation changes before advancing the next UAT ticket;
  inspect #12 product changes and apply findings before #13 implementation.
