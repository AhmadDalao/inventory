# Signing PDFs And Handover Top-Ups

Deployed on 2026-12-03: `c10f37698cac0b3fa7071baeae4083af634178ca`, branch `codex/forms-handover-followup`. The release excludes undeployed position templates on `main`.

- Forms: two-page A4 PDF download, active admin assignment with record-scoped access, protected signed upload, and confirmation of the latest scan by the issuer or Owner. Unsigned forms can be replaced by a rescheduled order; the original remains in history.
- Handovers: issuer rescheduling changes only the scheduled date. The issuing storage owner with creation permission, or the Owner, can record a top-up to delivered temporary-use handovers before usage submission. Stock is reserved in the existing buffer, and extra lines roll into the same reconciliation. API sessions and existing reconciled evidence are not moved by rescheduling.
- Mobile clients use existing detail and closeout endpoints to report top-ups. A stale submission missing an added line asks the employee to refresh. No new mobile build is required.

Both `main` and the production-compatible branch passed two isolated aggregate regression runs, including exact cleanup and stock invariants. The Forms and handover cycles covered assignment isolation, PDF delivery, signed confirmation, rescheduling, insufficient stock, duplicate top-up, stale closeout, cancellation and recovery, and final reconciliation/export. Flutter analysis and 65 tests passed. Chrome verified the PDF download and the Forms layout at 390, 768 and 1440 px. Arabic and maximum-length PDF fields were rendered and inspected.

The fresh encrypted recovery set `inventory-backup-20261203-181500` restored all 60 tables, 26,182 files, 1,729 active file assets and the existing Forms document without warnings. The installation rehearsal preserved all old table rows and added only three nullable Forms columns. Live PHP 8.3 lint, stock invariants, Owner Forms/PDF smoke and protected-route checks passed. No live test orders or stock movements were created. One verified local recovery set was kept; superseded and server staging copies were removed.

Physical printing and signing were not tested. The confirmation button records human review, not cryptographic signature verification.
