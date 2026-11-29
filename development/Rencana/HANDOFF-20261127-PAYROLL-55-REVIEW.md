# Handoff — Payroll #55 source integration review

task: #55 — approved leave and unpaid permission in paid minutes
status: DONE — review and shared feature CI evidence completed under #48's 2026-11-27 test contract.
scope: review of local implementation commit `787616b` plus explicit absent-permission unit coverage; no database, payroll suite, browser, or UAT execution.
files_changed: `app/HRD/Modules/Payroll/Services/PaidMinutesResolver.php`, `development/tests/HRD/Payroll/PaidMinutesResolverTest.php`, `development/Rencana/HANDOFF-20261127-PAYROLL-55-REVIEW.md`.
diff_stat: review fix adds one absent-permission unit case; the resolver implementation is in local commit `787616b`.

## Verification

- Static checks: PHP lint for the resolver and `PaidMinutesResolverTest.php`, plus `git diff --check`, passed.
- Automated tests: push run 46255777601 and PR run 46255781667 passed payroll unit contracts and the #56 synthetic light smoke on commit `b3968b0`.
- Graphify query: `graphify query "payroll issue 55 integrate approved annual leave and sick or unpaid permission into paid minutes source metadata and payroll calculation" --budget 1800`; `graphify path "PaidMinutesResolver" "LeaveRepository"` returned no directed path. `graphify update .` passed and rebuilt the graph (23,706 nodes; 49,642 edges). Optional SQL parser was unavailable; some files yielded no symbols.
- Review: Standards PASS; Spec PASS after adding explicit `absent` permission coverage. Approved annual leave is queried by date and annual category; rejected/non-approved states are excluded by the approved-status predicate. Sick permission fills the unworked scheduled balance; unpaid/absent adds no paid minutes; all paid sources share the schedule cap. Attendance allowance inputs and stored payroll snapshots remain untouched.
- Browser evidence: `NOT_RUN`; this is a service-level source integration with no UI changes.

## Risk and decision

- Source attendance, leave, permission, holiday, and trip records remain unchanged. New calculation snapshots carry the resolved source IDs and paid-minute categories.
- Issue #55 implementation evidence is complete. No production setting or release gate was changed.

next: merge PR #57 after the ticket audit; keep #54 separate as the production release gate.
agy: not used — temporary direct-execution policy.
