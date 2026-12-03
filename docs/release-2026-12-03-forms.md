# Forms: Local Verification

Date: 2026-12-03. Status: implemented and locally verified; deployment approved, recovery gates in progress; **not deployed**.

## Scope

New web Forms section for the supplied Arabic DJ operating form: optional first-section fields, immutable generated order/date, saved Word snapshots, two-page printing, and protected signed returns with issuer notifications. No inventory, handover, authentication, API v1, or Flutter behavior changes.

## Results

| Check | Result |
|---|---|
| Isolated aggregate safety gate, two consecutive passes | PASS; full workflow, mobile API and stock tests; database/durable-file cleanup verified after both passes |
| Forms HTTP cycle | PASS; issue, original download, assigned recipient, signed upload/preview, notifications, repeat submission and read-only values |
| Access and upload safety | PASS; anonymous/unrelated access denied, CSRF enforced, disguised executable rejected, files bound to their original form |
| Backup/restore document validator | PASS; original/signed files included and missing signed file rejected |
| Template structure | PASS; all package parts except first-table content retained; original template SHA-256 unchanged |
| DOCX visual QA | PASS; blank, populated and maximum-length input copies rendered and inspected; two pages each |
| Browser print QA | PASS; exactly two A4 pages, no website chrome; named page style does not change other modules' print defaults |
| Browser layout QA | PASS at 390, 430, 768 and 1440 px; no page overflow; list tables scroll intentionally |
| Picker and initialization | PASS; search panel overlays without moving the save button; repeated initialization prints/downloads once |
| PHP lint, JS syntax, frontend assets, module boundaries, diff whitespace | PASS |
| Composer validation | PASS with existing license/exact-version warnings |
| Composer audit | No security advisories found |
| Flutter SDK 3.44.9 dependency resolution, analysis and tests | PASS; lockfile retained, no analysis issues, 65 tests passed |
| Changed-file private-key / API-token pattern check | PASS; no matching secrets found; not a substitute for a full security audit |

The tests ran against a disposable loopback PHP/MariaDB instance, not production. Its schema was prepared to match the committed characterization baseline; unrelated fresh-install differences were not copied into fixtures. Fixture review confirmed all original 270 routes and old schema columns/indexes/foreign keys are unchanged; only Forms routes/tables/permissions/module registrations were added.

## Production Compatibility

Production is older than the working `main` branch. The release is prepared from the independently hash-verified production source snapshot, with only Forms changes added. Existing position-template work and other undeployed changes on `main` are excluded. The production-compatible package passed the same isolated aggregate gate twice against a copy of the production database.

The upgrade test compared every row in all 58 existing tables before and after bootstrap: all were unchanged. Only `operation_forms` and `operation_form_documents` were added. The baseline schema marker is deliberately preserved so Forms does not invoke unrelated historical migrations. Production-compatible counts are 271 routes, 173 eager modules and 60 tables; working `main` counts are 277, 176 and 62 respectively.

The existing mobile test prunes expired refresh-token history. That history was normalized only in the disposable local test copy before the two clean runs; production token rows were not modified by testing. Production PHP 8.3 does not emit the existing PHP 8.5 wristband CSV deprecation messages observed locally.

## Remaining Gates

The user approved deployment after all safety gates pass, then explicitly requested one retained local backup and no permanent server copies. The local encrypted database/files recovery set must pass restore verification before redundant copies are deleted. Final deployment review and live smoke checks remain required. Production preflight and backup reads have been performed; no live application code or operational records have been changed. Physical-printer output and real employees' signed-paper collection were not tested.

Forms is web-only. No new APK or iOS build is needed for this change. Signed scans are uploaded evidence, not verified digital signatures. Keep the historical preview assets unchanged; introduce explicit template versioning before adding a different form design.

Operator and maintenance instructions: [Operating Forms](operation-forms.md).
