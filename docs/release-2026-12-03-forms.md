# Forms: Verification And Deployment

Date: 2026-12-03. Status: **deployed and verified** at `/forms` using the production-compatible release branch.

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

The full lifecycle tests ran against disposable loopback PHP/MariaDB instances, not production. Their schemas matched the reviewed characterization baselines; unrelated fresh-install differences were not copied into fixtures. On `main`, all original 270 routes and old schema columns/indexes/foreign keys remained unchanged. The production-compatible branch preserves its original 264 routes. Only Forms routes/tables/permissions/module registrations were added.

## Production Compatibility

Production is older than the working `main` branch. The release is prepared from the independently hash-verified production source snapshot, with only Forms changes added. Existing position-template work and other undeployed changes on `main` are excluded. The production-compatible package passed the same isolated aggregate gate twice against a copy of the production database.

The upgrade test compared every row in all 58 existing tables before and after bootstrap: all were unchanged. Only `operation_forms` and `operation_form_documents` were added. The baseline schema marker is deliberately preserved so Forms does not invoke unrelated historical migrations. Production-compatible counts are 271 routes, 173 eager modules and 60 tables; working `main` counts are 277, 176 and 62 respectively.

The existing mobile test prunes expired refresh-token history. That history was normalized only in the disposable local test copy before the two clean runs; production token rows were not modified by testing. Production PHP 8.3 does not emit the existing PHP 8.5 wristband CSV deprecation messages observed locally.

## Production Results

The user approved deployment after the safety gates, then explicitly changed retention to one local backup and no permanent server copies.

| Check | Result |
|---|---|
| Retained encrypted recovery set | `inventory-backup-20261203-153135`; complete off-server restore passed, zero warnings |
| Restore coverage | 58 pre-change tables, 26,168 files, 1,729 active file assets; app boot, protected-download denial and stock checks passed |
| Retention cleanup | One verified local set retained; three server recovery sets and two obsolete source archives removed (about 9.9 GB); superseded local backup removed |
| Installation rehearsal | Exact allowlisted release installed successfully into the restored local copy |
| Production runtime | PHP 8.3.37; staged PHP lint passed without warnings |
| Deployed application | `codex/forms-production-20261203`, runtime commit `7e72238a488bdd5d4737cf26ad24a568507f2d31`; documentation-only follow-ups do not change runtime behavior |
| Database safety | 60 tables; old schema marker preserved; users/items/storages/handovers/movements/balance row counts unchanged; no negative balances or snapshot drift |
| Runtime scope | Only allowlisted Forms/shared-registration changes; unrelated existing runtime files retained unchanged |
| Live read-only checks | Stock invariants, Word/template contract, Owner list/create rendering, login and anonymous route/download denial passed; no production test orders or accounts created |
| Browser assets | JavaScript/CSS checksums match; CDN re-encodes PNG bytes but both print pages have identical dimensions and pixels |

Anonymous `/reports` returns its existing permission-denied `403`, not a login redirect; its handler was unchanged. Regression scripts remain outside the public deployment tree. No scheduled inventory-backup cron was found. Temporary server recovery keys, archives and deployment staging are removed after verification.

Not tested: physical-printer output and real employees' signed-paper collection. With only one local recovery set, losing that device can also lose the only data backup; Git does not contain production data or uploads.

Forms is web-only. No new APK or iOS build is needed for this change. Signed scans are uploaded evidence, not verified digital signatures. Keep the historical preview assets unchanged; introduce explicit template versioning before adding a different form design.

Operator and maintenance instructions: [Operating Forms](operation-forms.md).
