# Payroll UAT Playwright Suite

The dedicated runner targets this directory through `development/playwright.uat.config.js` and
`npm --prefix development run uat:playwright`.

UAT test scripts for checklists #11–#13 are deferred. Do not add or run them until the user asks
to resume UAT authoring and execution. Deterministic Playwright tests are the primary pass/fail
path once resumed.

If an unexplained result or contextual user-journey question requires manual browser testing, make
one GitHub issue per manual test and wait for explicit user approval for that exact issue before
interacting with the browser. The issue must record the scope, expected result, evidence, cleanup,
and approval reference. Without that approval, the test remains `NOT_RUN`.
