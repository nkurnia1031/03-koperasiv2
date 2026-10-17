# Payroll UAT Playwright Suite

The dedicated runner targets this directory through `development/playwright.uat.config.js` and
`npm --prefix development run uat:playwright`. It accepts HTTP localhost only, runs serially, and
keeps screenshots, video, and traces off because payroll pages can contain compensation data.

On 2026-10-17 the user reopened Playwright UAT authoring. Checklist #11 is first in the dependency
order; its suite and execution work order are `payroll-components-28b.spec.js` and
`development/Rencana/UAT/WORK-ORDER-11.md`. Checklists #12–#13 remain pending until #11 advances.
The #11 spec requires an explicitly confirmed disposable database, synthetic-only fixtures, and
role-valid local session states. Missing prerequisites are a blocker, not a passing run. Preparation
used Playwright list mode only; no UAT browser flow or payroll mutation was executed.

If an unexplained result or contextual user-journey question requires manual browser testing, make
one GitHub issue per manual test and wait for explicit user approval for that exact issue before
interacting with the browser. The issue must record the scope, expected result, evidence, cleanup,
and approval reference. Without that approval, the test remains `NOT_RUN`.
