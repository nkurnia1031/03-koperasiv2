# Handoff — Payroll #50 reviewed, final CI pending

task: #50 — evidence-backed scheduled work-time corrections
status: DONE — implementation and two-axis review complete; shared CI evidence passed under #48's 2026-11-27 test contract.
scope: issue #50 implementation commit `448cb8e` plus review follow-up; no database, migration, payroll tests, browser, or UAT execution.
files_changed: 23 files in commit `448cb8e`, plus `app/HRD/Modules/Payroll/Services/PayrollCalculator.php`, `development/Rencana/RUN-PAYROLL-50.md`, and this handoff.
diff_stat: implementation commit adds 2,586 lines and removes 52; review follow-up documents the calculator's independent snapshot validation boundary.

## Verification

- Static checks: PHP lint for the changed calculator and `git diff --check` passed.
- Automated tests: push run 46255777601 and PR run 46255781667 passed payroll unit contracts and the #56 synthetic light smoke on commit `b3968b0`.
- Graphify: root query `graphify query "issue 50 independently validate scheduled correction provenance in payroll preview and calculator snapshot boundary" --budget 1500` and both reviewer queries `graphify query "payroll issue 50 scheduled work time correction evidence supervisor confirmation authorization revision lock audit" --budget 1800` completed. Final `graphify update .` passed and rebuilt the graph (23,714 nodes; 49,649 edges). The optional SQL parser was unavailable and some files yielded no symbols.
- Review: Spec PASS with no findings. Standards PASS for documented rules with no hard violations. An optional duplication smell was judged intentional defense in depth: the preview validates ledger corrections, while the calculator independently validates the persisted/projected snapshot even when called directly. This rationale is documented beside the calculator check.
- Browser evidence: `NOT_RUN`; no manual test, browser session, or UI acceptance was performed.

## Risk and decision

- Corrections remain a separate immutable ledger and do not modify attendance or overtime source rows. Only explicit same-period recalculation applies an accepted correction; submission/decision gates serialize against recalculation and approval.
- Payroll remains fail-closed. Issue #50 implementation evidence is complete; #54 remains a separate release gate.

next: merge PR #57 after the ticket audit; keep #54 release evidence and production activation separate and deferred.
agy: not used — temporary direct-execution policy.
