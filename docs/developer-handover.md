# Inventory KONA Developer Handover

Updated: 2026-12-03 (Forms deployed through the production-compatible release branch)

## 1. What This System Is

Inventory KONA is an internal operations system for KONA. It tracks consumable inventory, storage balances, movement logs, staff requests, handovers, supplier purchases, fixed assets, files, reports, notifications, user permissions, and audit logs.

Production URL: `https://inventory.ahmaddalao.com`

Deployment access and filesystem locations are maintained outside Git.

Repository: `https://github.com/AhmadDalao/inventory.git`

Main branch: `main`

System data-flow and use-case diagrams: [`docs/system-diagrams.md`](system-diagrams.md)

Team routing, shared storage authority, and exceptional Owner correction contract: [`docs/team-routing-and-owner-resolution.md`](team-routing-and-owner-resolution.md)

Current as-built architecture: [`docs/current-architecture.md`](current-architecture.md)

DJ operating forms, issuance, protected signed returns, permissions, and print/template maintenance: [`docs/operation-forms.md`](operation-forms.md). This web-only section does not change inventory or Flutter workflows.

Open handovers can be rescheduled by the issuer without changing stock, issued timestamps, or the wristband API session window. A storage owner with handover-creation permission (or the Owner) may top up a delivered temporary-use handover before closeout submission. Record only stock that was physically handed to the same receiver. Each top-up reserves stock through the existing movement service and appends a received line under the same handover, including when the SKU already exists. The receiver enters returns for each line and reports one operational reconciliation per unit. Stale web/mobile submissions cannot omit the new line; reload the handover before submitting. Custody and storage transfers do not support this top-up action.

Production uses `codex/forms-handover-followup` for [signing PDF and handover updates](release-2026-12-03-signing-top-ups.md), built on the [initial Forms release](release-2026-12-03-forms.md). Main still includes undeployed position-template work. Review the actual deployed baseline before preparing the next release.

Step 1-2 safety evidence: [`docs/baseline/safety-baseline-2026-09-02.md`](baseline/safety-baseline-2026-09-02.md)

The current safety-baseline parent is `1f6e93f6946f6e2b00343c33854272d3caa99d59`. It includes the dashboard-layout, department-persistence, and user-directory fixes and must not be reset to the older system-report commit.

## 2. Current Architecture

This is a plain PHP and MySQL app. It does not use Laravel. Routes are registered in `index.php`. Bootstrap, database, auth, router, view rendering, and shared helpers live under `app/`.

The refactor keeps behavior unchanged and introduces a domain loader:

- `index.php` loads `app/bootstrap.php` and `app/modules.php`.
- `app/module_manifest.php` is the explicit grouped domain module graph. It lists the focused modules by domain instead of routing through aggregate compatibility shims.
- `app/modules.php` is now a loader only. It flattens the manifest and requires each focused module.
- `app/helpers.php` still loads bootstrap-safe helpers, while permission catalogs, role defaults, request/security helpers, branding/upload options, settings schema/accessors, and presentation helpers now live under `app/support/`.
- `app/Maintenance.php` is the schema/bootstrap orchestrator. Boot setup, reusable schema helpers, schema-current checks, backfills, and permission seed routines live under `app/maintenance/`.
- Old aggregate files now only load `app/modules.php` for compatibility, or load their focused child modules when included directly by older tooling.
- Existing route handler function names are preserved.
- The current manifest contains 13 domain groups and 177 eagerly loaded modules. There are 283 physical files under `app/modules/`; the difference is deliberate because compatibility and directly included modules are not all manifest entries.

Do not add new code to these compatibility loaders:

- `app/controllers.php`
- `app/workflows.php`
- `app/company_assets.php`
- `app/report_presets.php`

### Frontend Asset Architecture

Frontend assets are registered in `app/modules/frontend_assets.php`. The layout adds a file-modification cache key to every registered file, so a deployment changes asset URLs without a build step.

CSS loads in this strict cascade order:

1. `assets/css/foundation.css`: variables, fonts, reset, and typography.
2. `assets/css/shell.css`: sidebar, topbar, navigation, and page containers.
3. `assets/css/components.css`: buttons, forms, dialogs, dropdowns, notifications, and shared controls.
4. `assets/css/tables.css`: tables, pagination, row action menus, and intentional table scrolling.
5. `assets/css/workflows.css`: shared request, handover, and purchase form patterns.
6. `assets/css/domains/*.css`: inventory, scan, handovers, purchases/OCR, reports, admin, settings, documentation, and assets.
7. `assets/css/themes/*.css`: Classic Warm, KONA, and Official KONA.
8. `assets/css/print.css`: print-only output.
9. `assets/css/mobile.css`: responsive rules and final mobile precedence.

Do not use CSS `@import`. Add a stylesheet to `frontend_stylesheets()` in the correct cascade position. Keep `mobile.css` last. Desktop data tables intentionally remain tables on phones and scroll inside their table wrapper; do not reintroduce stacked pseudo-table cards.

JavaScript uses native browser ES modules with no Vite, Webpack, or generated bundle:

- `assets/app.js` imports modules, registers their initializers, and starts the application after `DOMContentLoaded`.
- `assets/js/core/registry.js` owns initializer registration and safe reinitialization.
- `assets/js/core/` contains DOM, events, formatting, and HTTP/AJAX primitives.
- `assets/js/ui/` contains navigation, dialogs, media, search, comboboxes, notifications, tables, filters, and action menus.
- `assets/js/domains/` contains inventory/workflow-specific behavior such as handovers, movements, scan/manual stock, purchases, OCR, assets, reports, settings, permissions, labels, and reorder.

Every UI/domain module exports an idempotent `init(root = document)` function. It must bind only inside `root`, mark or otherwise guard initialized elements, and tolerate being called more than once. Never put one-off page initialization directly in a module body.

AJAX replacements use two stable events:

- `inventory:action-complete`: announces that a user action completed and lets affected metrics or regions refresh.
- `inventory:content-replaced`: carries the replaced root. The registry reruns all initializers against that root exactly once per element.

When adding frontend behavior:

1. Put reusable interaction in `assets/js/ui/`; put business-page behavior in `assets/js/domains/`.
2. Export `init(root = document)` and make it safe to rerun.
3. Import and register it in `assets/app.js` with a unique registry name.
4. Avoid browser-native `confirm()`; use the shared dialog module.
5. Dispatch `inventory:content-replaced` after replacing live HTML.
6. Run `node --check` on every module and `php tests/frontend_assets.php`.

## 3. Module Map

| Module | Purpose |
|---|---|
| `app/modules/core.php` | Compatibility loader for shared core modules. New shared helpers belong in the focused core files below. |
| `app/modules/core_feedback.php` | Flash error helper and installed-app redirect guard. |
| `app/modules/core_selects.php` | Shared item/storage/admin selector queries, entity id normalization, and user lookup/404 helper. |
| `app/modules/core_exports.php` | CSV and XLSX download response helpers. |
| `app/modules/core_report_filters.php` | Shared report summary SQL where-clause builder. |
| `app/modules/settings.php` | Compatibility loader for Website Control modules. New settings logic belongs in the focused settings files below. |
| `app/modules/settings_payload.php` | Website Control submitted setting normalization, secret clearing, option validation, and range validation. |
| `app/modules/settings_logo.php` | Brand logo upload validation, logo storage, logo setting persistence, and old-logo cleanup helpers. |
| `app/modules/settings_logo_actions.php` | Website logo upload/clear submit handler and audit activity. |
| `app/modules/settings_pages.php` | Website Control page render handler, grouped setting payloads, secret visibility, and OCR health panel payload. |
| `app/modules/settings_actions.php` | Website Control save submit handler and owner-only test email submit handler. |
| `app/modules/email.php` | Compatibility loader for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists the focused email modules directly. |
| `app/modules/email_settings.php` | Email enablement, password reset/workflow alert flags, transport, SMTP, sender, and reply-to setting helpers. |
| `app/modules/email_headers.php` | Safe email header, display-name, address-header, and CRLF body normalization helpers. |
| `app/modules/email_smtp.php` | SMTP socket transport, SMTP command/response handling, TLS/authentication, and SMTP message send. |
| `app/modules/email_delivery.php` | PHP `mail()` transport, delivery orchestration, log-only mode, recipient validation, and email delivery log writes. |
| `app/modules/email_workflow.php` | Workflow notification email type allowlist and in-app notification email copy dispatcher. |
| `app/modules/options.php` | Compatibility loader for option catalogs. New option logic belongs in focused `option_*` modules. |
| `app/modules/option_users.php` | User role helpers and cached editable position-template lookup, labels, permissions, access level, and default department. |
| `app/modules/option_suppliers.php` | Supplier type options and labels, including custom `Other` display. |
| `app/modules/option_workflows.php` | Request, handover, purchase, and stocktake status labels/badge helpers. |
| `app/modules/option_movements.php` | Movement type options and movement permission filtering. |
| `app/modules/option_assets.php` | Asset status, condition, tone, and event/action labels. |
| `app/modules/option_items.php` | Item units, barcode requirement, manual restock setting, and scan-code helpers. |
| `app/modules/option_reports.php` | Report access helper based on export permissions. |
| `app/modules/auth.php` | Compatibility loader for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists focused auth modules directly. |
| `app/modules/auth_request.php` | Request IP/user-agent helpers, login throttling, password reset throttling, and login attempt audit writes. |
| `app/modules/auth_password_resets.php` | Password reset token hashing, token creation, token lookup, and reset email dispatch. |
| `app/modules/auth_pages.php` | Setup, login, forgot-password, and reset-password page render handlers. |
| `app/modules/auth_actions.php` | Setup submit, login submit, logout, forgot-password submit, and reset-password submit handlers. |
| `app/modules/users.php` | Compatibility loader for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists focused user modules directly. |
| `app/modules/user_permissions.php` | User permission persistence and Auth permission cache reset after updates. |
| `app/modules/user_queries.php` | User list data, active user selectors, active staff selectors, and permission-scoped user selectors. |
| `app/modules/user_pages.php` | User index/create/edit page render handlers and form payload setup. |
| `app/modules/user_actions.php` | User create, update, disable/restore, and admin-triggered password reset submit handlers. |
| `app/modules/position_template_support.php` | Position code normalization, payload validation, protected-owner rule, and normalized permission persistence. |
| `app/modules/position_template_pages.php` | Position-template directory and create/edit page handlers. |
| `app/modules/position_template_actions.php` | Audited position-template create, update, archive, and recover actions. |
| `app/modules/item_support.php` | Compatibility loader for item/catalog helpers. Primary loading comes from the focused item modules below. |
| `app/modules/item_filters.php` | Item list filters, item SQL where clauses, filtered storage quantity selects, and displayed quantity selection. |
| `app/modules/item_lookup.php` | Active item SKU/barcode lookup, copy-source lookup, and item detail lookup/404 handling. |
| `app/modules/item_history.php` | Item movement metrics, latest movement, storage balances, balance map, and AJAX response payloads. |
| `app/modules/item_uploads.php` | Item image upload normalization before persistence handlers store or duplicate images. |
| `app/modules/item_storage_assignments.php` | Storage assignment validation, item-location balance records, preferred storage selection, and assignment creation. |
| `app/modules/item_form_payloads.php` | Item create/edit form default payloads. |
| `app/modules/item_pages.php` | Item index/create/show/edit page render handlers. |
| `app/modules/items.php` | Item create/edit persistence handlers. |
| `app/modules/item_actions.php` | Item archive/recover and item-location removal handlers. |
| `app/modules/item_movements.php` | Item detail movement submit handler for usage, restock, adjustment, and transfer. |
| `app/modules/inventory.php` | Compatibility shim for older direct includes. New code should use `item_support.php` and `items.php`. |
| `app/modules/storage_support.php` | Compatibility loader for storage/location helpers. New storage logic belongs in the focused storage modules below. |
| `app/modules/storage_profiles.php` | Storage usage-profile normalization, labels, descriptions, and profile lookup. |
| `app/modules/storage_filters.php` | Storage list filters and shared storage SQL where clauses. |
| `app/modules/storage_ownership.php` | Global-owner checks, multi-owner/member storage assignments, assigned/default storage scope, co-owner management authority, and storage selector helpers. |
| `app/modules/team_access.php` | Staff-to-manager reporting lines, cycle prevention, direct-report scope, workflow observer routing, and deduplicated manager/storage-owner/global-owner notifications. |
| `app/modules/team_hierarchy.php` | Searchable employee directory, transactional bulk manager assignment, and optional audited reporting tree at `/users/hierarchy`. |
| `app/modules/storage_lookup.php` | Storage detail lookup/404 handling and summary metrics for one storage. |
| `app/modules/storage_inventory.php` | Storage item rows and storage summary list metrics. |
| `app/modules/storage_form_payloads.php` | Storage create/edit form default payloads. |
| `app/modules/storage_pages.php` | Storage index, detail, create, and edit page render handlers. |
| `app/modules/storages.php` | Storage create, edit, archive, and recover persistence handlers. |
| `app/modules/inventory_stock.php` | Stock movement posting, item storage balance writes, item quantity snapshot sync, and storage inventory clone helpers. |
| `app/modules/item_packages.php` | Item package preset labels, package conversion presets, and package preset save/delete handlers. |
| `app/modules/movements.php` | Compatibility loader for movement-log helpers and page handlers. |
| `app/modules/movement_filters.php` | Movement-log query filters and shared movement SQL where clauses. |
| `app/modules/movement_scope.php` | Location-scoped movement quantity and balance display helpers. |
| `app/modules/movement_pages.php` | Movement-log index page route handler and render payload. |
| `app/modules/dashboard.php` | Dashboard page route orchestration and final render call. |
| `app/modules/dashboard_filters.php` | Dashboard date/storage filter parsing, selected storage lookup, movement scope SQL, and filter labels. |
| `app/modules/dashboard_metrics.php` | Dashboard usage trend, storage value breakdown, workflow queues, purchase queue metrics, stocktake queue, and reorder pressure snapshot. |
| `app/modules/dashboard_payloads.php` | Dashboard staff payload, summary cards, recent movements, top usage, and low-stock item query builders. |
| `app/modules/exports.php` | Compatibility shim for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists the focused export modules directly. |
| `app/modules/export_items.php` | Item CSV/XLSX exports, optional thumbnails, barcode text/images, and filtered item export rows. |
| `app/modules/export_movements.php` | Movement-log CSV/XLSX exports, location/type/date filters, thumbnails, and barcode output. |
| `app/modules/export_daily_summary.php` | Compatibility loader for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists focused daily-summary export modules directly. |
| `app/modules/export_daily_summary_csv.php` | Daily operations summary CSV export handler and flat section rows. |
| `app/modules/export_daily_summary_xlsx_rows.php` | Daily operations XLSX row normalization, usage-by-reason text, barcode values, scan codes, and image paths. |
| `app/modules/export_daily_summary_xlsx_sheet.php` | Daily operations XLSX worksheet XML, headers, column widths, row heights, and image drawing hook. |
| `app/modules/export_daily_summary_xlsx_payload.php` | Daily operations XLSX ZIP package builder with thumbnails and workbook metadata. |
| `app/modules/export_daily_summary_xlsx_handler.php` | Daily operations XLSX route handler, permission check, and Website Control thumbnail guard. |
| `app/modules/export_storages.php` | Storage CSV/XLSX exports, storage item rows, values, thumbnails, and barcode output. |
| `app/modules/export_workflows.php` | User, handover, purchase, and supplier CSV exports. |
| `app/modules/suppliers.php` | Compatibility loader for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists focused supplier modules directly. |
| `app/modules/supplier_queries.php` | Supplier filters, list summaries, detail lookups, purchase history, and active-name duplicate checks. |
| `app/modules/supplier_forms.php` | Supplier form payload hydration and supplier create/edit validation. |
| `app/modules/supplier_pages.php` | Supplier index, create, show, and edit page render handlers. |
| `app/modules/supplier_actions.php` | Supplier create, update, archive, and recover submit handlers. |
| `app/modules/scan_payload.php` | Scan Center item response payloads, package presets, balances, and refreshed manual-add item payloads. |
| `app/modules/scan_pages.php` | Scan Center page rendering, manual stock-add page, and scan/manual restock access guards. |
| `app/modules/scan_lookup.php` | Barcode/SKU/name/reference lookup for items, assets, and workflow references. |
| `app/modules/scan_manual_restock.php` | Manual stock-add and batch manual restock actions through immutable inventory movements. |
| `app/modules/reports.php` | Compatibility shim for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists the focused report modules directly. |
| `app/modules/report_summary.php` | Compatibility loader for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists focused report summary modules directly. |
| `app/modules/report_summary_filters.php` | Daily report date/storage/type/status filters and report display labels. |
| `app/modules/report_summary_data.php` | Daily operations summary cards, usage-by-item/reason, user breakdown, and movement timeline queries. |
| `app/modules/report_summary_cards.php` | Built-in report shortcut cards grouped by inventory, workflow, finance, and control areas. |
| `app/modules/report_summary_pages.php` | Reports page render handler and summary payload assembly. |
| `app/modules/report_presets.php` | Compatibility loader for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists focused report preset modules directly. |
| `app/modules/report_preset_definitions.php` | Saved report preset type definitions, default filters, and view/export permission checks. |
| `app/modules/report_preset_urls.php` | Saved preset filter parsing and source/export URL generation. |
| `app/modules/report_preset_queries.php` | Permission-safe saved preset list query for the reports page. |
| `app/modules/report_preset_pages.php` | Dedicated saved report management page. The daily Reports page only links to it and never embeds its editor. |
| `app/modules/report_preset_actions.php` | Saved preset create, update, duplicate, and archive submit handlers. |
| `app/modules/notifications.php` | Compatibility shim for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists the focused notification modules directly. |
| `app/modules/notifications_dispatch.php` | Notification creation, permission-based fan-out, and optional workflow email-copy dispatch. |
| `app/modules/notifications_queries.php` | Notification feed data, unread counts, list filters, type options, and entity labels. |
| `app/modules/notifications_reads.php` | Mark-all, mark-entity, and mark-entity-type read-state helpers. |
| `app/modules/notifications_pages.php` | Notifications index page and JSON feed handlers. |
| `app/modules/notifications_actions.php` | Notification read-all submit handler. |
| `app/modules/search.php` | Compatibility shim for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists the focused search modules directly. |
| `app/modules/search_helpers.php` | Global search query normalization, SQL LIKE escaping, result payload formatting, text matching, and fallback URLs. |
| `app/modules/search_reference.php` | Scanned reference normalization, reference target lookup, exact reference redirects, and smart open routing for QR/barcode references. |
| `app/modules/search_pages.php` | Searchable page, settings, and documentation result builders. |
| `app/modules/search_results.php` | Global search aggregation across items, storages, movements, requests, handovers, purchases, suppliers, files, stocktakes, reorder, users, audit, and email logs. |
| `app/modules/search_handlers.php` | Global search JSON endpoint and exact workflow reference open handler. |
| `app/modules/handover_usage_reasons.php` | Usage reason options, normalization, labels, expected/actual summaries, and variance summaries. |
| `app/modules/handover_usage_breakdowns.php` | Handover expected/actual usage breakdown queries and line hydration helpers. |
| `app/modules/handover_usage_inputs.php` | Handover expected usage and actual usage split form input parsing. |
| `app/modules/handover_receipt_updates.php` | Handover active received quantity helper and receipt update validation builder. |
| `app/modules/handover_closeout_updates.php` | Handover returned-first closeout and owner approval update builders. |
| `app/modules/handover_usage_persistence.php` | Handover expected and actual usage breakdown persistence. |
| `app/modules/handover_reconciliation.php` | Handover-level operational reconciliation by unit, including physical used, operational used, difference, discrepancy validation, and approval values. |
| `app/modules/handover_queries.php` | Handover filters, detail queries, line queries, destination storage lists, and storage-transfer detection helpers. |
| `app/modules/handover_status.php` | Handover recovery, owner status override rules, closed-handover reversal, and receipt shortage inventory correction. |
| `app/modules/handover_permissions.php` | Handover approval, edit, cancel, receipt, and closeout permission guards. |
| `app/modules/workflow_system.php` | System workflow storages, storage owner lookup, and staff handover visibility scope. |
| `app/modules/workflow_inputs.php` | Shared workflow date normalization, storage/item picker payloads, storage metadata, and line parsing. |
| `app/modules/workflow_identity.php` | Workflow reference number generation and absolute workflow URL helpers. |
| `app/modules/workflow_stock_impact.php` | Request/handover stock impact calculation, neutral-impact checks, and audited void safety rules. |
| `app/modules/workflow_core.php` | Compatibility shim for older direct includes. New shared workflow logic belongs in the focused workflow modules above. |
| `app/modules/workflow_filters.php` | Shared SQL filter builders for purchases, files, stocktakes, suppliers, audit logs, and email logs. |
| `app/modules/handover_inventory.php` | Handover stock reservation, staff-use finalization, and storage-transfer buffer/source/destination movement logic. |
| `app/modules/handover_custody_support.php` | Long-term staff-custody purpose checks, held-quantity calculations, quarantine storage helpers, return/proof queries, and stock-position summaries. |
| `app/modules/handover_custody_pages.php` | Long-term custody report, protected return review, quarantine management, and custody CSV export pages. |
| `app/modules/handover_custody_actions.php` | Custody return draft/submit/reject/approve actions, replacement requests, and audited quarantine return-to-service/disposal actions. |
| `app/modules/handover_request_decisions.php` | Handover request approval/rejection handlers and notifications. |
| `app/modules/handover_cancellations.php` | Handover cancellation and audited void handlers. |
| `app/modules/handover_decisions.php` | Handover recovery and owner status override handlers. |
| `app/modules/signoff.php` | Loader-only module for signoff files. Do not put business logic here. |
| `app/modules/signoff_documents.php` | Workflow document labels and workflow document asset registration. |
| `app/modules/signoff_data.php` | Loader-only compatibility module for signoff data preparation. Do not put business logic here. |
| `app/modules/signoff_text.php` | PDF-safe text escaping and wrapping helpers used by signoff renderers. |
| `app/modules/signoff_meta.php` | Signoff header metadata and storage-transfer detection helpers. |
| `app/modules/signoff_rows.php` | Request/handover line normalization into renderer-ready signoff rows. |
| `app/modules/signoff_quantities.php` | Grouped quantity totals, quantity formatting, single-unit detection, and quantity sums. |
| `app/modules/signoff_usage_totals.php` | Expected/actual usage reason totals, variance summaries, and usage reconciliation rows. |
| `app/modules/signoff_reconciliation.php` | Bottom reconciliation table rows and accounting/transfer difference totals. |
| `app/modules/signoff_totals.php` | Final signoff totals payload used by PDF/XLSX renderers. |
| `app/modules/signoff_assets.php` | Loader-only compatibility module for generated signoff asset helpers. Do not put business logic here. |
| `app/modules/signoff_images.php` | Item thumbnails, official logo assets, and image processing for signoff files. |
| `app/modules/signoff_barcodes.php` | Code 128 and Code 39 barcode generation for PDF/XLSX signoff files. |
| `app/modules/signoff_qr.php` | QR matrix, PDF QR rendering, and PNG QR generation for workflow references. |
| `app/modules/signoff_xlsx.php` | Loader-only compatibility module for XLSX signoff generation. Do not put business logic here. |
| `app/modules/signoff_xlsx_cells.php` | XLSX escaping, column names, text/number/formula cells, and workbook styles. |
| `app/modules/signoff_xlsx_drawing.php` | XLSX image assets, drawing XML, drawing relationships, content types, and image placement checks. |
| `app/modules/signoff_xlsx_sheet.php` | XLSX worksheet layout, signoff rows, formulas, signatures, and reconciliation table XML. |
| `app/modules/signoff_xlsx_payload.php` | XLSX ZIP workbook payload builder, logo/QR/item image insertion, and workbook metadata. |
| `app/modules/signoff_pdf.php` | Loader-only compatibility module for PDF signoff generation. Do not put business logic here. |
| `app/modules/signoff_pdf_primitives.php` | Low-level PDF text, rectangle, line, and document builder helpers. |
| `app/modules/signoff_pdf_payload.php` | PDF signoff payload renderer, including item rows, reconciliation, signatures, logo, QR, and barcodes. |
| `app/modules/signoff_revision.php` | Signoff data and settings revision timestamp detection used to decide when generated files must be rebuilt. |
| `app/modules/signoff_persistence.php` | Public signoff persistence helpers, including `ensure_workflow_signoff_pdf()` and proof upload document registration. |
| `app/modules/requests.php` | Compatibility shim for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists the focused request modules directly. |
| `app/modules/request_support.php` | Compatibility loader for older direct includes. Primary loading comes from the focused request helper modules below. |
| `app/modules/request_filters.php` | Request destination-storage options, visibility scope, filter parsing, and SQL where-clause construction. |
| `app/modules/request_lookup.php` | Request detail lookup with visibility scope enforcement. |
| `app/modules/request_queries.php` | Request line queries and request summary rows. |
| `app/modules/request_guards.php` | Request approval, receipt, cancel, recovery, and draft-submission guard rules. |
| `app/modules/request_inventory.php` | Request transit issue, receipt update parsing, and receipt-confirmation stock movements. |
| `app/modules/request_pages.php` | Request index/create/show page handlers. |
| `app/modules/request_create.php` | Request create and draft submit handlers. |
| `app/modules/request_decisions.php` | Request approval and rejection handlers. |
| `app/modules/request_receipts.php` | Request receipt report and receipt confirmation handlers. |
| `app/modules/request_status.php` | Request cancellation, recovery, and void handlers. |
| `app/modules/request_exports.php` | Request CSV export handler. |
| `app/modules/handovers.php` | Compatibility shim for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists the focused handover modules directly. |
| `app/modules/handover_pages.php` | Handover index/create/show page handlers. |
| `app/modules/handover_create.php` | Handover create submit handler for staff-use and storage-transfer handovers. |
| `app/modules/handover_line_edits.php` | Requested handover line-edit submit handler before approval. |
| `app/modules/handover_receipts.php` | Handover receipt confirmation and shortage confirmation handlers. |
| `app/modules/handover_closeout.php` | Returned-first closeout submit and owner final approval handlers. |
| `app/modules/wristband_support.php` | Wristband code normalization/hashing, integration authentication, evidence visibility, and reconciliation helpers. |
| `app/modules/wristband_registry.php` | CSV/XLSX registry imports, code-to-item mapping, uniqueness, state counts, and registry queries. |
| `app/modules/wristband_sessions.php` | Temporary-handover API Audit session lifecycle, pause periods, manual fallback, evidence totals, and session guards. |
| `app/modules/wristband_api.php` | HTTPS check-in endpoint, API-key/IP/rate validation, idempotency, code matching, evidence events, and paused acknowledgements. |
| `app/modules/wristband_pages.php` | Wristband registry, imports, sessions, exceptions, and integration page handlers. |
| `app/modules/wristband_actions.php` | Owner/storage-owner actions for integrations, imports, sessions, event resolution, and audited code reversal. |
| `app/modules/ocr_parser.php` | Purchase OCR text cleanup, Arabic/English parsing helpers, parsed result normalization, confidence flags, and catalog matching. |
| `app/modules/ocr.php` | OCR extraction, purchase OCR preview handler, browser OCR payload handling, optional OpenAI fallback orchestration, and OCR logs. |
| `app/modules/purchase_documents.php` | Purchase document type labels, purchase document queries, protected document download/delete handlers, and purchase document persistence/asset registration. |
| `app/modules/purchase_persistence.php` | Compatibility shim for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists the focused purchase persistence modules directly. |
| `app/modules/purchase_lookup.php` | Purchase detail lookup with supplier, storage, requester, approver, receiver, and completion context. |
| `app/modules/purchase_line_inputs.php` | Purchase line normalization for manual draft forms and OCR/import review forms. |
| `app/modules/purchase_supplier_persistence.php` | Supplier lookup/create behavior used while saving purchase drafts. |
| `app/modules/purchase_drafts.php` | Purchase draft create/update, line persistence, document attachment, and submit-for-approval behavior. |
| `app/modules/purchase_item_creation.php` | Catalog item creation from approved purchase lines. |
| `app/modules/purchase_lifecycle.php` | Compatibility shim for older direct includes. Primary loading comes from `app/module_manifest.php`, which loads the focused purchase lifecycle modules through this shim. |
| `app/modules/purchase_decision_rules.php` | Purchase approval and final-receipt guard rules, including self-approval blocking. |
| `app/modules/purchase_approval_actions.php` | Purchase approval and rejection submit handlers. |
| `app/modules/purchase_receiving_actions.php` | Purchase received-quantity reporting and receipt-review transition. |
| `app/modules/purchase_completion_actions.php` | Purchase final receipt confirmation, restock movement posting, and weighted-average cost update. |
| `app/modules/purchase_cancellation_actions.php` | Purchase cancellation handler for draft, pending approval, and approved purchases before stock posting. |
| `app/modules/purchases.php` | Purchase create/edit/show/submit route handlers and purchase history helpers for item/storage detail pages. |
| `app/modules/files.php` | Compatibility shim for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists the focused file modules directly. |
| `app/modules/file_library.php` | Protected file library pages, workflow document access/download/view handlers, and file CSV export. |
| `app/modules/file_uploads.php` | Compatibility shim for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists the focused upload modules directly. |
| `app/modules/upload_inputs.php` | Generic PHP upload array normalization helpers for single, multi, and indexed uploads. |
| `app/modules/purchase_file_uploads.php` | Purchase document MIME validation, protected purchase document storage, paths, and cleanup hooks. |
| `app/modules/workflow_file_uploads.php` | Workflow proof image validation, generated PDF/XLSX signoff storage, workflow document paths, and cleanup hooks. |
| `app/modules/item_image_uploads.php` | Item image validation, upload storage, duplication, and deletion. |
| `app/modules/asset_file_uploads.php` | Asset image storage/duplication/deletion and protected asset document validation/storage. |
| `app/modules/file_asset_meta.php` | File library permissions, groups/status labels, file paths, previews, context labels, and size/mime helpers. |
| `app/modules/file_asset_registry.php` | File asset registration for item images, asset files, purchase documents, workflow signoffs, and deleted-file markers. |
| `app/modules/file_media_settings.php` | Item/asset image URL helpers and export media setting checks for thumbnails/barcodes. |
| `app/modules/stocktakes.php` | Compatibility shim for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists the focused stocktake modules directly. |
| `app/modules/stocktake_support.php` | Stocktake status options, filters, summary queries, stocktake lookup, and count-line lookup helpers. |
| `app/modules/stocktake_pages.php` | Stocktake index, create, and detail page handlers. |
| `app/modules/stocktake_actions.php` | Stocktake create/count/approve/cancel actions, variance movement posting, notifications, and audit hooks. |
| `app/modules/stocktake_exports.php` | Stocktake CSV export handler and export row formatting. |
| `app/modules/suppliers.php` | Supplier CRUD, required Saudi business fields, custom supplier type, search, archive/recover, exports, and purchase linkage. |
| `app/modules/reorder.php` | Compatibility shim for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists the focused reorder modules directly. |
| `app/modules/reorder_support.php` | Reorder filters and low-stock suggestion query helpers. |
| `app/modules/reorder_pages.php` | Reorder center page handler. |
| `app/modules/reorder_actions.php` | Purchase draft creation from reorder suggestions. |
| `app/modules/reorder_exports.php` | Reorder CSV export handler. |
| `app/modules/audit.php` | Compatibility shim for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists the focused audit and email-log modules directly. |
| `app/modules/audit_activity.php` | Audit activity persistence, audit filters, and audit row queries. |
| `app/modules/audit_pages.php` | Audit log page handler. |
| `app/modules/audit_exports.php` | Audit CSV export handler. |
| `app/modules/email_log_support.php` | Email delivery log filters, queries, status labels, status counts, type options, and linked-entity URLs. |
| `app/modules/email_log_pages.php` | Email delivery log page handler. |
| `app/modules/email_log_exports.php` | Email delivery log CSV export handler. |
| `app/modules/labels.php` | Compatibility shim for older direct includes. Primary loading comes from `app/module_manifest.php`, which lists the focused label modules directly. |
| `app/modules/label_support.php` | Label filters, item/storage label queries, barcode/SKU scan codes, thumbnail URLs, and printable row payloads. |
| `app/modules/label_pages.php` | Label page handler. |
| `app/modules/documentation_guides.php` | Documentation landing cards and department-specific guidance content. |
| `app/modules/documentation_content.php` | In-app documentation page sections and workflow explanations. |
| `app/modules/documentation.php` | Documentation page handler, screenshot lookup, and visual-helper payloads. |
| `app/modules/asset_support.php` | Compatibility loader for older direct includes. Primary loading comes from this loader plus the focused asset helper modules below. |
| `app/modules/asset_filters.php` | Asset list filter parsing and SQL where-clause construction. |
| `app/modules/asset_queries.php` | Asset list/detail queries, counts, visibility checks, and not-found handling. |
| `app/modules/asset_forms.php` | Asset create/edit form payload assembly. |
| `app/modules/asset_identity.php` | Asset number prefixes, generated numbers, scan codes, and daily sequence helpers. |
| `app/modules/asset_financials.php` | Asset book value SQL, straight-line depreciation, warranty status, and financial summary helpers. |
| `app/modules/asset_uploads.php` | Asset image upload input detection. |
| `app/modules/asset_selects.php` | Active users, suppliers, and purchases for asset form select inputs. |
| `app/modules/asset_events.php` | Asset event timeline, maintenance records, pending custody actions, and asset file lookups. |
| `app/modules/asset_category_support.php` | Compatibility loader for older direct includes. Primary loading comes from this loader plus the focused asset-category helper modules below. |
| `app/modules/asset_category_permissions.php` | Asset category permission checks. |
| `app/modules/asset_category_filters.php` | Asset category filter parsing and category-code normalization. |
| `app/modules/asset_category_queries.php` | Asset category list, select-list, lookup, and parent-filter query helpers. |
| `app/modules/asset_category_tree.php` | Asset category tree building, path labels, display labels, and descendant lookup. |
| `app/modules/asset_category_guards.php` | Asset category not-found guard, sort-order helper, and parent-cycle prevention. |
| `app/modules/asset_category_payloads.php` | Asset category create/edit payload validation and normalization. |
| `app/modules/asset_categories.php` | Asset category index/create/edit/archive/recover/reorder handlers. |
| `app/modules/assets.php` | Fixed asset index/create/show/edit pages, asset create/edit persistence, archive/recover entry points, and form payload handling. |
| `app/modules/asset_lifecycle.php` | Compatibility loader for older direct includes. Primary loading comes from this loader plus the focused asset lifecycle modules below. |
| `app/modules/asset_status_actions.php` | Asset archive/recover and owner status override handlers. |
| `app/modules/asset_custody_actions.php` | Asset assignment, receipt confirmation, return request, and return confirmation handlers. |
| `app/modules/asset_maintenance_actions.php` | Asset maintenance ticket creation and completion handlers. |
| `app/modules/asset_document_actions.php` | Asset protected document upload handler. |
| `app/modules/asset_exports.php` | Asset CSV/XLSX export rows, thumbnail/barcode image helpers, and asset export handlers. |
| `app/modules/asset_signoff.php` | Asset custody signoff PDF/XLSX payload generation and asset signoff download handlers. |
| `app/support/permissions.php` | Permission catalog, role defaults, position defaults, and permission input sanitizing. Loaded during bootstrap through `app/helpers.php`. |
| `app/support/http.php` | Request path, URL, asset URL, security headers, download headers, redirects, flash/old input, CSRF, JSON responses, and error page helpers. Loaded during bootstrap through `app/helpers.php`. |
| `app/support/branding.php` | Brand mark/logo helpers, upload/storage directories, UI theme options, export thumbnail sizing, and signoff template/image sizing. Loaded during bootstrap through `app/helpers.php`. |
| `app/support/settings.php` | Website Control setting schema, stored setting accessors, OpenAI OCR setting helpers, grouped settings for forms, and absolute URL helper. Loaded during bootstrap through `app/helpers.php` after `app_config()` is available. |
| `app/support/presentation.php` | Formatting, UI icon SVGs, active-route helpers, initials, truncation, stock value, and Code39 barcode rendering. Loaded during bootstrap through `app/helpers.php`. |
| `app/maintenance/MaintenanceBoot.php` | Boot trait for upload-directory setup and schema sync entrypoint used by `app/Maintenance.php`. |
| `app/maintenance/MaintenanceSchemaHelpers.php` | Schema/bootstrap helper trait for setting writes, table/column checks, indexes, and foreign-key checks used by `app/Maintenance.php`. |
| `app/maintenance/MaintenanceSchemaState.php` | Schema version and current-state inspection trait used by `app/Maintenance.php` to decide whether bootstrapping can be skipped safely. |
| `app/maintenance/MaintenancePlatformSchemas.php` | Platform table setup for permissions, app settings, report presets, login attempts, password reset tokens, and email delivery logs. |
| `app/maintenance/MaintenanceAccessTemplateSchemas.php` | Editable position-template tables plus idempotent company department and least-privilege position seeds. |
| `app/maintenance/MaintenanceInventorySchemas.php` | Storage, item barcode/image/location, item package preset, storage owner fallback, and item storage balance schema setup used by `app/Maintenance.php`. Keep inventory bootstrap changes here and stock behavior in `app/modules/inventory_stock.php`. |
| `app/maintenance/MaintenanceFileWorkflowSchemas.php` | File-library and workflow-document table setup used by `app/Maintenance.php`. Keep proof/signoff document schema changes here instead of bloating `syncSchema()`. |
| `app/maintenance/MaintenanceNotificationSchemas.php` | Notification table setup and legacy actor-column/index repair used by `app/Maintenance.php`. Keep notification schema changes here instead of bloating `syncSchema()`. |
| `app/maintenance/MaintenanceBackfills.php` | One-time/repair backfill trait for missing storage balances and file asset registration. |
| `app/maintenance/MaintenancePermissionSeeds.php` | Permission seed trait for owner/admin/staff defaults and module-specific permission grants. |

## 4. Stock Rules

Stock correctness is the highest priority.

Source of truth:

- `item_storage_balances` is the live stock source by item and storage.
- Inventory movements are the immutable history.
- Item total quantity is synchronized from storage balances.

Rules:

- Usage subtracts from a storage balance.
- Restock adds to a storage balance.
- Transfer moves quantity between locations.
- Handovers reserve/issue stock, then final usage/return posts only after owner approval.
- Purchases add stock only after final receipt confirmation.
- Stocktakes create adjustment movements after approval.
- Assets do not affect inventory stock.

Critical handover stock split:

- Staff handovers are temporary-use workflows. They can create usage and return movements after owner approval.
- Long-term staff-custody handovers keep interchangeable inventory assigned to one employee for weeks or months. Partial return events classify stock as serviceable, damaged, consumed, or lost; unresolved quantity remains held in the buffer.
- Storage-owner handovers are stock relocation workflows. They never use usage reasons and they close by moving confirmed receipt from the handover buffer into the destination storage.
- The handover buffer is an accountability location. It proves stock left the source but has not yet been finalized as used, returned, quarantined, or received by the destination.
- `Damaged / Quarantine` is a hidden system location. Quarantined inventory is physically present but excluded from active availability and reorder calculations until an owner returns it to service or disposes of it.

## 5. Major Workflow Cycles

### Browser Authentication

Email/password remains the primary web login. `Keep me logged in` is enabled by default and uses a 30-day random selector/validator token, never a stored password. Only the selector and validator hash are persisted server-side. The cookie is Secure, HttpOnly, SameSite=Lax, rotates after automatic restoration, and the PHP session ID is regenerated.

Logout revokes the presented persistent token. Password reset/change, account disablement, and the admin `Revoke Saved Logins` action revoke every persistent login for that user. Keep these invalidation calls when changing user or authentication handlers; a convenient login that survives account disablement is a security bug, not a feature.

### Items And Storages

Items can have SKU, barcode, image, unit, reorder level, cost, package presets, and storage assignments. Storages hold item balances. An item can exist in many storages with different quantities.

Package presets use one fixed normalized type: Individual, Pack, Box, Bag, Bottle, Container, Roll, Bundle, Carton, or Other. Predefined types show only the conversion (`One Box contains ...`); Other additionally requires a custom display label. Existing legacy labels remain readable, and API clients may continue using label/conversion while newer clients also consume `package_type`. Employees select presets but never submit a trusted conversion rate.

Zero quantity does not remove an item from a storage. It stays visible so teams know it needs refill.

### Movement Log

Every stock change is recorded as movement history. Movement rows should not be deleted just because an item or workflow is archived. The log exists to explain stock later.

### Requests

Requests cover user/admin item requests. The normal cycle is create, approve/reject, receive, confirm mismatch if needed, complete. Self-approval is blocked where it matters. Cancel/recover/void flows keep audit history.

### Handovers

Handovers have three purposes:

- Staff / temporary use: items are issued to a person or team, then returned quantity and usage reasons are reported.
- Long-term staff custody: interchangeable items remain assigned to an employee until one or more reviewed return events resolve every held unit.
- Storage transfer: items move from one storage to another storage owner, then the destination owner confirms what actually arrived.

Staff-use cycle:

1. Admin/storage owner creates the handover with source storage, staff recipient, items, and issued quantities. New handovers use `operational_summary`; they do not require an expected-usage forecast.
2. Receiver reports the exact quantity received.
3. If every received quantity matches what was issued, the handover becomes Delivered immediately and the receiver can start usage reporting.
4. If any quantity differs, the handover enters Receipt Review. The source issuer corrects or confirms the reported quantities before it becomes Delivered.
5. Receiver enters returned quantity first.
6. System calculates physical used quantity as `confirmed received - returned`.
7. Receiver completes one operational reconciliation for each unit used in the handover: Online, Walk-in, Event, Sport, Damage, Complimentary, No Show, and Other.
8. Operational used is calculated as `Online - No Show + Walk-in + Event + Sport + Damage + Complimentary + Other`.
9. Difference is calculated as `physical used - operational used`. No Show cannot exceed Online.
10. A zero Difference is reconciled. A positive Difference requires a receiver discrepancy note and an audited issuer variance reason. A negative Difference is blocked because reported activity exceeds physical stock.
11. The source issuer performs the final editable review and can correct returned quantities and operational totals before approval.
12. Usage and return movements post only at issuer approval, then the PDF/XLSX signoff is regenerated with simple item rows and a bottom reconciliation table.

Legacy staff handovers created before the operational-summary release keep `legacy_per_item` and continue using their historical per-item expected/actual reason records. Do not migrate or invent reason allocations for those records.

#### Wristband API Audit

Wristband API Audit extends a normal temporary-use handover with hidden KONA check-in evidence. It is not a stock workflow and must never call inventory movement functions.

1. An owner selects a storage validation context, searches active count-based items assigned there (including zero-quantity assignments), and imports unique codes permanently mapped to the item. Storage is not part of code identity, so transfers do not break tracking.
2. A storage integration authenticates `/api/v1/integrations/kona/wristband-checkins` with a hashed, rotatable API key and optional IP allowlist.
3. The issuer may start an API Audit session while creating a temporary-use handover.
4. Accepted distinct scans mark registry codes Used and increment session evidence only. They do not deduct stock or change handover status.
5. Global disable, storage disable, session pause, or no active session returns `202 integration_paused`, records an exception, and leaves code/stock/status unchanged.
6. After resuming, selected paused events can be accepted manually or discarded with an audit reason. Nothing replays automatically.
7. Staff report receipt, returns, and operational usage normally without seeing hidden evidence before submission.
8. Owner Final Review compares physical usage, staff reporting, API check-ins, paused periods, exceptions, and variance. Existing handover approval remains the only stock-posting point.

Manual Only is the permanent fallback for a session. Switching modes never cancels or closes the handover. Storage transfers and long-term custody never use Wristband API Audit. See `docs/wristband-api.md` for the operator guide and `docs/openapi/wristband-api-v1.yaml` for the machine-readable integration contract.

Registry imports support selected-item `code` files and `code,sku` files. The import page provides CSV/XLSX examples and a mandatory preflight separating valid rows, duplicates, invalid codes, unknown SKUs, and conflicts. Import-only actions never change stock.

The web manual-restock workflow may attach one optional code file per eligible wristband line. Valid unique codes must exactly equal the converted whole-unit restock quantity. All batch lines and files are validated before posting; stock movements and strict registry imports then share one outer database transaction. Never split that transaction. A partial restock with missing registry codes would make physical wristbands impossible to reconcile.

Storage-transfer cycle:

1. Source storage owner creates a handover with target `Transfer to Storage Owner`.
2. Stock moves from source storage into the handover buffer.
3. Destination storage owner confirms received quantities.
4. If receipt is exact, stock moves from buffer to destination storage and the handover closes.
5. If receipt is short, received stock waits in the buffer until the source owner approves the shortage; then received stock moves to destination and missing stock returns to source.

Receiver cancellation after delivery is intentionally restricted. The receiver reports issues; the storage owner decides final stock action.

Long-term staff-custody cycle:

1. Source issuer selects `Long-Term Staff Custody`, the employee, item quantities, issue condition, and a review/return date.
2. Stock moves from the source storage to the handover buffer; the employee confirms the exact receipt.
3. The handover remains Delivered while stock is held. The employee can submit multiple partial return events.
4. Each return line classifies quantity as Serviceable, Damaged, Consumed/Worn Out, or Lost/Missing. Still-held quantity is derived from confirmed receipt minus all approved outcomes.
5. Damaged quantity requires a protected proof image. Lost quantity requires an explanation.
6. The source issuer approves or rejects each event. Rejection changes no stock.
7. Approval returns serviceable quantity to the source, moves damaged quantity to `Damaged / Quarantine`, writes consumed/lost quantity off through audited usage movements, and leaves unresolved quantity in the buffer.
8. The custody handover closes only when held quantity reaches zero.
9. Approved damaged/lost returns can create a linked replacement handover request. The request requires normal approval and does not issue stock automatically.
10. Owner-only quarantine actions can return repaired quantity to a selected active storage or dispose/write it off with a mandatory reason.

Custody stock positions shown on item pages:

- Available in active storages: usable stock in non-system locations.
- Held by staff: stock currently assigned through active staff handovers.
- Damaged/quarantined: stock physically retained in the hidden quarantine location.
- Total physical quantity: all location balances, including held and quarantined stock.

Temporary handover reconciliation data:

- `handovers.usage_reporting_mode` selects `operational_summary` for new staff handovers and `legacy_per_item` for historical handovers.
- `handover_reconciliations` stores one submitted/approved reconciliation header per handover and unit.
- `handover_reconciliation_entries` stores operational reason quantities linked to the reconciliation header.
- Operational reasons describe the handover as a whole, not a fabricated reason allocation for each SKU.
- Item and movement reports remain the source for exact SKU quantities; reconciliation reports are the source for Online, Walk-in, Event, Sport, Damage, Complimentary, No Show, Other, and Difference.

### Purchases And Suppliers

Purchases handle supplier quotes, receipts, price lists, OCR review, approval, receiving, protected files, and final stock posting. OCR only fills drafts. It never changes stock directly.

### Assets

Assets are durable company property: laptops, radios, tools, equipment. They are separate from inventory items. Assets track individual records, custody, category/subcategory, condition, barcode, serial, purchase cost, depreciation, warranty, files, maintenance, and exports.

### Reports

Reports summarize daily activity, usage by item, usage by reason, users, transfers, stock movement, purchases, and assets. Filters must match export scope. Saved filter management is intentionally separated at `/reports/presets`; do not put the management editor back into the operational `/reports` page.

## 6. Permissions And Roles

Owner has full access. Admin access is controlled by permission flags and position defaults. Staff sees only the workflows assigned to them where applicable. CFO/accountant-style positions can be granted finance, report, purchase, file, and asset visibility without giving broad stock-control power.

`/users/positions` manages reusable business-position templates. Each template has an immutable code, editable label/description, recommended admin/staff access level, default department, and normalized permission rows. Applying a template copies defaults to one user; later template edits or archive/recover actions never mutate that user's role, department, or permissions. Archived positions cannot be assigned to new users but remain readable on existing records. The protected owner template cannot be assigned to another account. Disabling or archiving a department moves affected template defaults to Unassigned. Only Owner or a user with `users.permissions` can manage templates, and crafted user-update requests cannot change permission rows without that permission.

The seeded departments are Management, Operations, Housekeeping & Cleaning, Inventory & Stores, Finance, Information Technology, Maintenance, Guest Services, and Beach Operations. The seeded positions cover operations management, cleaning staff/supervision, stores, maintenance staff/supervision, finance manager/officer, IT support, guest services, beach operations, office administration, and general staff. These are editable defaults, not hard-coded job titles.

Position templates do not assign storage ownership, manager routing, or mobile capabilities. Those controls stay explicit because they grant real stock scope, approval routing, or device access. The **Mobile App Eligibility** permission (`mobile.access`) in a template only satisfies one prerequisite; `/mobile-access` must still enable mobile sign-in and choose capabilities and storage scope.

Status override must stay limited to owner/super admin because it can change workflow state outside the normal cycle.

### Team Routing, Shared Storage Ownership, And Owner Resolution

The reporting line and stock authority are deliberately separate:

- `users.manager_user_id` assigns one active owner/admin as the employee's direct manager. Manager loops and self-management are rejected.
- `/users/hierarchy` opens with a searchable employee directory. Authorized users can filter by manager, department, and mobile access; inspect who manages and is managed by every user; select visible employees; and assign as many as 500 people to one manager in a single transaction. Edit User exposes the same service through a Team & Reporting panel with manager assignment, direct-report removal, employee search, and bulk add. The optional compact tree retains desktop drag-and-drop and per-person selectors. Every path calls the same audited, cycle-safe server action.
- Managers can open direct-report requests and handovers and receive notifications for their staff's web/mobile actions when they have the relevant view permission.
- Manager visibility is observational. It does not grant request approval, handover approval, receipt confirmation, or stock authority unless that manager is also an owner of the affected source/destination storage.
- `user_storage_assignments.access_role` is the storage access authority. `owner` can manage/approve for that storage when the matching permission exists; `member` can see/use only the assigned storage within their permissions.
- A storage can have several co-owners and several staff members. `storages.owner_user_id` remains the compatibility primary owner, but it is not the complete ownership list.
- Staff catalog, quantity, Scan Center, request, handover, and mobile API scopes are restricted to assigned storages. The default storage must also be assigned.
- Item list/detail/edit/copy routes, direct movement entry, selectors, AJAX payloads, and CSV/XLSX exports enforce the same assigned-storage boundary. Direct item ids outside that boundary return `404`, and visible quantities are recalculated from assigned balances rather than `items.current_quantity`.
- Workflow notifications are deduplicated and routed to direct participants, the acting employee's manager, relevant storage co-owners, and all active global Owners. This includes committed mobile operations and web Scan Center usage/refill batches. The actor is excluded from their own alert.
- New requests, handovers, and mobile operations snapshot `manager_user_id` so the historical routing remains explainable if the employee's manager later changes.

Global Owner resolution is not a raw status dropdown. Owner-only recovery, reopen, close, cancel, and void actions must call the purpose-aware stock service, preserve movements/files, write an audit entry, notify affected users, and refuse any transition that would make a location negative. Regular admins never receive these controls through a permission checkbox.

Relevant permissions:

- `storages.view_all`: see every active storage instead of only assignments.
- `storages.assign_users`: manage storage co-owners and members.
- `team.view`: see assigned direct reports.
- `team.activity.view`: see direct-report workflow/mobile activity.
- `team.manage`: assign or change reporting lines.

The hierarchy row links directly to Team & Reporting, account/storage assignments, and Mobile Access controls. Edit User keeps reporting changes in separate forms so saving profile or permission fields cannot overwrite a manager changed through the hierarchy service. These remain separate authorities by design: changing a manager changes routing and visibility, while changing a storage assignment changes where the employee may read or mutate stock.

The maintained implementation checklist and authorization chain are in [`docs/team-routing-and-owner-resolution.md`](team-routing-and-owner-resolution.md). Update that contract whenever a new workflow, mobile action, approval route, export, or realtime payload is added.

Default admin purchase boundaries are intentional:

- A default admin without `purchases.files` cannot delete protected purchase documents.
- A default admin without `purchases.cancel` cannot cancel a purchase draft.
- Owner accounts can perform both actions, and the regression suite verifies the denied and allowed paths separately.

## 7. Local Setup

1. Copy `.env.example` to `.env`.
2. Fill database credentials.
3. Start the app:

```bash
php -S 127.0.0.1:8080 router.php
```

4. Open `http://127.0.0.1:8080`.

If the local DB is unavailable, do not assume stock tests are clean. Run stock invariant checks on live after a backup.

## 8. Test Commands

The Step 1-2 aggregate gate must run against an isolated MariaDB restore and loopback web server. It executes the static contracts and live workflows twice, then proves that every database table and required durable path returned to its exact starting state:

```bash
NODE_BINARY=/path/to/node php tests/safety_baseline.php \
  --base-url=http://127.0.0.1:8080 \
  --passes=2
```

Characterization fixtures are reviewed contracts. Regenerate them only for an approved behavior change:

```bash
php tests/generate_characterization_fixtures.php --write
```

Static checks:

```bash
php -l index.php
find app views scripts tests -name '*.php' -print0 | xargs -0 -n1 php -l
node --check assets/app.js
find assets/js -name '*.js' -print0 | xargs -0 -n1 node --check
php tests/module_boundaries.php
php tests/frontend_assets.php
php tests/position_templates_regression.php --base-url=http://127.0.0.1:8080
php tests/backup_archive.php
php tests/persistent_package_wristband_contract.php
php tests/wristband_api_contract.php
php tests/wristband_code_performance.php
php tests/wristband_workflow.php
git diff --check
```

Regression checks:

```bash
php tests/full_regression.php
php tests/stock_invariants.php
```

Responsive browser matrix:

```bash
NODE_PATH=/path/to/node_modules \
BASE_URL=https://inventory.ahmaddalao.com \
INVENTORY_EMAIL=owner@example.com \
INVENTORY_PASSWORD='password' \
CAPTURE_SCREENSHOTS=1 \
OUTPUT_DIR=storage/test-screenshots/responsive \
node tests/responsive_ui_smoke.js
```

This checks 21 authenticated pages at 390px, 430px, 768px, 1024px, 1440px, and 1920px. It fails on page-level horizontal overflow, clipped visible controls, broken same-origin resources, browser console errors, and an unusable mobile sidebar. Dense tables are allowed to scroll inside their own wrapper; the page itself is not.

Module boundary check:

```bash
php tests/module_boundaries.php
```

This confirms the old aggregate files are still compatibility loaders only, every file listed in `app/module_manifest.php` exists, and shim modules have not started defining business logic again.

Live workflow testing should use temporary prefixed records and must be done only after backup.

## 9. Deployment Flow

Safe deployment flow:

1. Confirm `main`, its remote tracking state, and the exact commit intended for deployment.
2. Run local static checks, the aggregate gate twice, and Flutter checks.
3. Create an encrypted off-server recovery set and pass isolated restore verification with no warnings.
4. Review and secret-scan the staged diff, then commit and push.
5. Confirm the retained local recovery set is current and restore-verified. Keep only one local set; remove superseded sets and temporary server copies after verification.
6. Deploy only the reviewed commit using access details held outside Git.
7. Run live PHP lint, the approved regression command, and stock invariants.
8. Smoke-check login, protected downloads, exports, and key routes.
9. Confirm the deployed marker, checked-out commit, and application files agree.

Never deploy a stock workflow refactor without a backup and a live invariant check.

## 10. Backup And Rollback

Backups are encrypted recovery sets, not loose SQL files. The password file must be private to its owner, and database credentials stay outside the repository. `--output-dir` is mandatory, absolute, off-server, and outside the application root:

```bash
php scripts/backup.php \
  --password-file=/secure/path/recovery-key \
  --output-dir=/off-server/inventory-backups

php scripts/restore_verify.php \
  --manifest=/off-server/inventory-backups/inventory-backup-YYYYMMDD-HHMMSS.manifest.json \
  --password-file=/secure/path/recovery-key \
  --restore-root=/isolated/empty/web-root \
  --database=inventory_restore_YYYYMMDD \
  --db-user=local_restore_user
```

Each set contains encrypted database and full-files archives, a manifest, and SHA-256 checksums. Coverage includes application source/configuration plus `uploads/`, `assets/brand/uploads/`, `storage/assets`, `storage/purchases`, `storage/workflows`, `storage/files`, `storage/audit`, and `storage/reports`. Any warning, missing active file, checksum mismatch, import/schema mismatch, boot failure, protected-download failure, or stock-invariant failure is a hard stop.

Retention policy (2026-12-03): keep one verified set in one local backup folder, not a new folder for every phase. If server-side staging is needed to capture production consistently, delete it after the local copy passes restoration. No permanent server backup copies. Git/GitHub covers committed code, not the database, uploads, or private configuration.

If a deployed source tree does not contain `.git`, pass its independently verified full SHA with `--source-commit=40_CHAR_SHA`. The script rejects a missing or malformed identity and rejects an explicit SHA that disagrees with an available Git checkout.

Rollback is simple if the database did not change:

1. Restore the backed-up app files.
2. Re-run PHP lint.
3. Smoke-check login/dashboard.
4. Run stock invariants.

If the database changed, restore both encrypted archives from the same manifest. Do not mix old files with a newer schema unless the migration plan explicitly says it is safe.

## 11. How To Add A Feature Safely

1. Put backend logic in the right `app/modules/*.php` domain file.
2. Keep public URLs stable unless a route change is intentional.
3. Add UI under `views/`.
4. If stock moves, use the existing movement/balance functions.
5. Add audit/notification hooks when a user should know about the change.
6. Add export support if the data is operationally important.
7. Run lint, JS check, regression, and stock invariants.

Do not bypass `item_storage_balances`. That is how inventory systems become fiction.

Database bootstrapping belongs in `app/Maintenance.php`, but boot setup, reusable schema helpers, schema-current checks, platform schemas, file/workflow document schemas, backfills, and seed routines belong in `app/maintenance/`. Workflow behavior does not belong in maintenance files.

## 12. Current Refactor Boundary

This pass split backend PHP route/workflow code into domain modules and shrank the old monoliths into compatibility loaders. `app/controllers.php`, `app/workflows.php`, `app/company_assets.php`, and `app/report_presets.php` now only load `app/modules.php`.

Latest split checkpoint:

- Asset lifecycle support is split under `app/modules/asset_*_actions.php`, with `app/modules/asset_lifecycle.php` kept as the compatibility loader.
- Asset list filters live in `app/modules/asset_filters.php`.
- Asset query/detail helpers live in `app/modules/asset_queries.php`.
- Asset form payloads live in `app/modules/asset_forms.php`.
- Asset identity and scan-code helpers live in `app/modules/asset_identity.php`.
- Asset depreciation, warranty, and book-value helpers live in `app/modules/asset_financials.php`.
- Asset upload, select-list, event, maintenance, and file lookup helpers live in `app/modules/asset_uploads.php`, `app/modules/asset_selects.php`, `app/modules/asset_events.php`, and `app/modules/asset_maintenance_actions.php`.
- Asset category support is split under `app/modules/asset_category_*.php`, with `app/modules/asset_category_support.php` kept as the compatibility loader.
- Request filters/scope live in `app/modules/request_filters.php`.
- Request detail lookup lives in `app/modules/request_lookup.php`.
- Request line and list queries live in `app/modules/request_queries.php`.
- Request lifecycle guard rules live in `app/modules/request_guards.php`.
- Team reporting and workflow observer routing live in `app/modules/team_access.php`.
- Multi-owner/member storage authority and assigned-storage scope live in `app/modules/storage_ownership.php`.
- Request transit and receipt stock movement helpers live in `app/modules/request_inventory.php`.
- Documentation landing cards and department guides live in `app/modules/documentation_guides.php`.
- Long documentation page sections live in `app/modules/documentation_content.php`.
- OCR parsing helpers live in `app/modules/ocr_parser.php`.
- Scanned reference lookup lives in `app/modules/search_reference.php`.
- Permissions/settings/report preset/auth/email log schema setup lives in `app/maintenance/MaintenancePlatformSchemas.php`.
- Storage/item inventory schema setup lives in `app/maintenance/MaintenanceInventorySchemas.php`.
- File-library and workflow-document schema setup lives in `app/maintenance/MaintenanceFileWorkflowSchemas.php`.
- Notification schema setup lives in `app/maintenance/MaintenanceNotificationSchemas.php`.
- `app/modules/assets.php`, `app/modules/documentation.php`, `app/modules/ocr.php`, and the focused `search_*` modules now stay focused on route/page orchestration, engine orchestration, or global result composition.

`app/module_manifest.php` now lists the focused module files by domain group, and `app/modules.php` only loads that manifest. The aggregate module files `app/modules/requests.php`, `app/modules/handovers.php`, `app/modules/files.php`, `app/modules/file_uploads.php`, `app/modules/exports.php`, `app/modules/reports.php`, and `app/modules/search.php` remain only for older direct includes. They are not the place for new business logic.

The report module was split because daily summaries, shortcut cards, saved preset definitions, saved preset CRUD, and daily-summary export rendering are different responsibilities. Use `report_summary_filters.php` for filter parsing and labels, `report_summary_data.php` for daily summary queries, `report_summary_cards.php` for built-in shortcuts, `report_summary_pages.php` for page rendering, `report_preset_definitions.php` for preset types and permissions, `report_preset_urls.php` for filter and URL serialization, `report_preset_queries.php` for listing presets, and `report_preset_actions.php` for create/update/duplicate/archive actions. Daily summary exports are also split: CSV rows in `export_daily_summary_csv.php`, XLSX data rows in `export_daily_summary_xlsx_rows.php`, worksheet XML in `export_daily_summary_xlsx_sheet.php`, XLSX package generation in `export_daily_summary_xlsx_payload.php`, and the route handler in `export_daily_summary_xlsx_handler.php`.

Shared workflow helpers were split out of `app/modules/workflow_core.php`. Put form parsing and picker payload changes in `workflow_inputs.php`, stock impact checks in `workflow_stock_impact.php`, system storage helpers in `workflow_system.php`, reference/URL helpers in `workflow_identity.php`, and cross-module SQL filter changes in `workflow_filters.php`.

Purchase document storage and protected file actions were moved out of the purchase lifecycle and workflow core. Put purchase document query/download/delete/persistence changes in `app/modules/purchase_documents.php`; purchase draft persistence in `purchase_drafts.php`; line parsing in `purchase_line_inputs.php`; supplier save/link behavior in `purchase_supplier_persistence.php`; catalog item creation from lines in `purchase_item_creation.php`; guard-rule changes in `purchase_decision_rules.php`; approval/rejection handlers in `purchase_approval_actions.php`; receiving reports in `purchase_receiving_actions.php`; final stock posting and weighted-average cost changes in `purchase_completion_actions.php`; and cancellation changes in `purchase_cancellation_actions.php`.

Support helpers were separated into:

- `app/support/permissions.php`
- `app/support/http.php`
- `app/support/branding.php`
- `app/support/settings.php`
- `app/support/presentation.php`

Domain logic now lives under `app/modules/`. Keep it that way.

The signoff module was split further because PDF/XLSX generation had become too large for safe edits. `app/modules/signoff.php` loads the signoff domain and `app/modules/signoff_data.php` loads the focused data-preparation files. Public persistence helpers live in `app/modules/signoff_persistence.php`.

Frontend assets now load through `app/modules/frontend_assets.php`. `views/layout.php` reads that registry instead of hard-coding assets. CSS is fully organized into the strict cascade documented above; the retired compatibility stylesheet and temporary theme passes are gone. JavaScript is split into core, shared UI, and domain modules, while `assets/app.js` remains a small native-module bootstrap. New frontend behavior must follow the registry contract rather than growing the entry file again.

## 13. Responsive Layout Contract

Responsive behavior is intentionally split into six viewport classes in `assets/css/mobile.css`:

| Viewport | Width | Expected behavior |
|---|---:|---|
| Compact phone | Up to 430px | Tight shell/panel spacing, single-column workflow controls, full-width primary actions where needed. |
| Phone | 431px to 760px | Single-column field workflow with slightly wider gutters. |
| Tablet | 761px to 1024px | Two-column form/filter grids where readable; action rows wrap instead of clipping. |
| Compact desktop | 1025px to 1360px | Desktop information density with controlled gutters and drawer navigation where required. |
| Standard desktop | 1361px to 1599px | Full desktop navigation and balanced content spacing. |
| Wide desktop | 1600px and above | Content is centered and capped at 1840px so cards and forms do not stretch into nonsense. |

Rules that must remain true:

- `body`, `.app-shell`, `.main-panel`, and `.content` must not create page-level horizontal overflow.
- Operational data tables remain real tables at every width. Below 1361px their own wrapper provides touch-friendly horizontal scrolling.
- Sidebar navigation scrolls inside the viewport when its links exceed the available height.
- Search/combobox panels and action menus overlay content; opening one must not increase the surrounding row height.
- Closed notification and account popovers must use `display: none`; otherwise they remain rendered off-canvas and silently widen phone pages.
- New responsive rules belong in `assets/css/mobile.css`, which remains last in the stylesheet registry.
- Any new route with authenticated UI must be added to `tests/responsive_ui_smoke.js`.

## 14. Future KONA URL And Domain Cutover

Moving from `https://inventory.ahmaddalao.com` to a KONA-owned URL is an infrastructure/configuration cutover, not a rewrite. Public route paths and database records should stay unchanged.

### Required changes

1. Create the KONA domain or subdomain in Hostinger and point its DNS to the production host.
2. Configure its document root to the deployed application folder, or deploy a verified copy of the same Git commit to the new document root.
3. Issue and verify HTTPS before login credentials or protected documents are used.
4. Change `APP_URL` in production `.env` to the final HTTPS URL. `config/app.php` derives the application base path from this value.
5. If the folder path changes, update Hostinger cron commands for `scripts/backup.php` and `scripts/daily_report.php`.
6. Preserve the production database and the complete `storage/`/upload tree together. Protected purchase, handover, asset, and file-library documents depend on those files and permissions.
7. In Website Control, update sender/reply-to email, SMTP identity, logo/branding, and any text that still names the old inventory domain.
8. Review hard-coded fallback identities in `app/modules/email_settings.php`, `app/modules/email_smtp.php`, `app/modules/workflow_identity.php`, and `app/support/settings_schema.php`. Normal requests use the configured host, but fallbacks should match the KONA domain before the old host is retired.
9. Update `.env.example`, `README.md`, production-readiness commands, monitoring links, saved bookmarks, and external documentation after the cutover succeeds.
10. Run login, password reset, global search/reference open, protected document download, PDF/XLSX generation, exports, OCR, email test, responsive matrix, full regression, and stock invariants on the new URL.
11. Keep the old URL available during validation. Add a permanent redirect only after the new domain passes all tests and current sessions have been considered.

### Do not change

- Do not rename routes such as `/items`, `/handovers`, `/requests`, `/purchases`, `/company-assets`, or `/reports`.
- Do not change SKU, barcode, handover, request, purchase, or asset references. QR codes store stable references rather than domain-bound URLs.
- Do not create a second live database unless an intentional data migration is planned. Two writable databases would split stock history.
- Do not copy only application code and forget protected uploads or generated signoff files.
- Do not change stock movement logic, permissions, or workflow statuses as part of the domain move.

### Cutover verification commands

```bash
php -l index.php
php tests/frontend_assets.php
php tests/module_boundaries.php
php tests/full_regression.php --base-url=https://NEW-KONA-DOMAIN --allow-live --prefix=ZZDOMAINYYYYMMDD
php tests/stock_invariants.php
```

Create a complete backup before cutover and retain the old app path until the new host has passed the same checks.

## 15. Verification Notes

Verified production responsive checkpoint on July 21, 2026:

- Application checkpoint: `44de744` (`Harden responsive layouts across viewport classes`), deployed from `main`.
- Backup SQL: `storage/backups/inventory-backup-20260721-141450.sql`.
- Backup manifest: `storage/backups/inventory-backup-20260721-141450.manifest.json`.
- Backup files archive: `storage/backups/inventory-backup-20260721-141450.files.zip`.
- Backup files archive size: approximately 1.6 GB; SQL size: approximately 1.7 MB.
- PHP lint passed across 348 PHP files. Every JavaScript module syntax check, `git diff --check`, module boundaries, and frontend asset tests passed.
- Responsive smoke passed 21 authenticated routes across six viewport sizes: 126 page/viewport combinations with zero page-level horizontal overflow.
- Live regression prefixes `ZZRESPBASE20260721` and `ZZRESPAFTER20260721` passed and cleaned their temporary records.
- Stock invariants passed before the live regression and again after cleanup.
- The live regression covered auth, users, permissions, settings, dashboard, inventory, scan/manual stock, requests, staff handovers, storage-transfer handovers, exact staff receipt flow, issuer final review, purchases, protected documents, suppliers, OCR, reorder, assets, stocktakes, labels, files, reports, exports, audit, and email logs.
- Responsive screenshots are stored under `storage/test-screenshots/responsive-after-20260721/` for compact phone, large phone, tablet portrait, tablet landscape, desktop, and wide desktop.

Verified production long-term custody checkpoint on July 28, 2026:

- Application checkpoint: `69542db` (`Fix custody return completion regression`), deployed from `main`.
- Feature commits: `27f1571` (custody workflow), `3e4661a` (PHP 7.4 compatibility), and `69542db` (return completion regression).
- Backup SQL: `storage/backups/inventory-backup-20260728-154527.sql`.
- Matching manifest and files archive were created in the same backup set; the archive covered 16,418 files and completed without warnings.
- PHP lint passed after deployment.
- The live full regression completed and cleaned temporary data.
- Stock invariants passed after regression and cleanup.
- Verified custody behavior: exact receipt, multiple partial returns, damaged-proof enforcement, lost explanation enforcement, issuer approval/rejection, serviceable return, quarantine transfer, consumed/lost write-off, linked replacement request, return-to-service, disposal, and close only when no stock remains held.
- Existing temporary-use handovers and storage-transfer handovers remained unchanged.

Use this verification sequence for the next deployment:

```bash
php -l index.php
find app views scripts tests -name '*.php' -print0 | xargs -0 -n1 php -l
node --check assets/app.js
find assets/js -name '*.js' -print0 | xargs -0 -n1 node --check
php tests/module_boundaries.php
php tests/frontend_assets.php
php tests/backup_archive.php
NODE_PATH=/path/to/node_modules BASE_URL=https://inventory.ahmaddalao.com INVENTORY_EMAIL=owner@example.com INVENTORY_PASSWORD='password' node tests/responsive_ui_smoke.js
php tests/full_regression.php --base-url=https://inventory.ahmaddalao.com --allow-live --prefix=ZZMODULARYYYYMMDD
php tests/stock_invariants.php
```

If the full regression runs on live, run `php scripts/backup.php` first and use a unique prefix. The regression creates users, storages, items, handovers, purchases, assets, stocktakes, and exports, then cleans them up.

## 16. Mobile API And Flutter Application

The cross-platform app lives in `mobile/`, is pinned to Flutter `3.44.9`, has application version `1.3.6+13`, and uses bundle ID `com.konajeddah.inventory`. It is a thin operational client: the website's PHP services, `item_storage_balances`, database locks, movement history, and permission checks remain authoritative.

### Backend ownership

- `app/modules/mobile_api_support.php`: JSON envelope, errors, rate limits, token/session validation, idempotency, and operation ledger.
- `app/modules/mobile_api_auth.php`: login, rotating refresh, logout, device registration, and revocation checks.
- `app/modules/mobile_usage_reasons.php`: storage-profile reason catalogs, immutable reason codes, owner-controlled labels/order/active state, legacy-code normalization, and Other-description validation.
- `app/modules/mobile_api_inventory.php`: bootstrap, sync cursors/tombstones, assigned storages, item lookup, and balances.
- `app/modules/team_access.php`: direct-manager identity and manager/owner observer notification routing shared by web and mobile workflows.
- `app/modules/storage_ownership.php`: assigned-storage visibility plus member/co-owner access roles returned to mobile clients.
- `app/modules/inventory_events.php`: monotonic stock/workflow change ledger used by mobile and browser synchronization.
- `app/modules/web_realtime.php`: permission-safe browser differential sync payloads.
- `app/modules/mobile_api_movements.php`: usage, privileged restock, atomic batches, protected proofs, and balance conflicts.
- `app/modules/mobile_api_handovers.php`: staff handovers, storage transfers, custody, receipt differences, closeout, approval, and proof routes.
- `app/modules/mobile_admin.php`: owner Mobile Access page, unified employee setup, manager routing, user/storage grants, default storage, prerequisite permissions, capabilities, devices, operations, and minimum version.
- `app/maintenance/MaintenanceMobileSchemas.php`: access, assignment, device-session, idempotency-operation, and direct-usage detail tables.

The API contract is `docs/openapi/mobile-api-v1.yaml`; human notes are in `docs/mobile-api.md`. Routes are under `/api/v1`. Responses always use `data`, `meta`, and `error`.

`GET /operations/mine` powers the employee Sync Center activity feed. It is scoped by the authenticated user and returns safe operation summaries only; the owner-only Mobile Access audit remains the place for cross-user diagnostics and raw failure context.

### Safety contract

- Mobile API access is globally disabled by default and enabled from Website Control only for a pilot.
- Effective mobile access is the intersection of the current website permission, the matching Mobile Access capability, an assigned storage, an active employee account, an active mobile grant, an unrevoked device session, and the supported app version. Mobile Access may narrow website permissions; it can never expand them.
- Owners configure this intersection from `/mobile-access`. Each employee card contains manager, mobile enablement, capabilities, storage memberships, default storage, and prerequisite website permissions. Enabling staff without a manager or storage is rejected; disabling mobile access revokes existing device sessions.
- `/me`, `/bootstrap`, and `/sync` call the same inventory-scope resolver. Incomplete setup returns `mobile_setup_incomplete` with actionable fields instead of silently returning zero storages.
- Read endpoints require `items.view` or `handovers.view` as applicable. Mutation endpoints recheck their exact website permission, capability, assigned storage, workflow status, and record relationship on every request.
- Handover responses include server-computed `allowed_actions`. Flutter uses these for navigation and buttons, but the API remains authoritative and rejects stale screens, direct URLs, and replayed actions after access changes.
- Permission and storage changes take effect on the next API request. Flutter refreshes bootstrap data when it resumes and before protected submissions; UI visibility is not treated as security.
- Access tokens expire after 15 minutes; rotating refresh tokens expire after 30 days and are stored hashed.
- Refresh-token reuse revokes the complete device session. Persisted Flutter sessions store tokens in the platform secure store, never passwords.
- `inventory_change_events` is appended in the same transaction as stock/workflow changes. Visible Flutter and browser clients read it every five seconds; hidden clients stop polling.
- Mutation responses contain authoritative changed balances and the latest event cursor. Flutter applies those values immediately rather than calculating stock locally.
- `GET /api/v1/sync?after=<event_id>` is cursor based. An expired cursor triggers a safe full bootstrap.
- Every mutation requires `client_operation_id`. Duplicate submissions return the original result.
- Offline mode caches reads and stores drafts only. Stock never posts offline.
- A stale draft receives `409 balance_changed` and must be reconfirmed against the latest server quantity.
- Batch stock operations are transactional. A failed line rolls back the whole operation.
- Every storage has a `usage_profile`: `wristband` or `general`. Existing storages migrated to `wristband` to preserve behavior; newly created storages default to `general` unless changed explicitly.
- Usage reason codes are server-owned. Flutter reads `settings.usage_reason_catalogs`, selects the catalog for the active storage profile, and must never introduce a private hard-coded list. `settings.usage_reasons` remains a temporary wristband fallback for older APKs.
- The API validates the reason against the source storage profile on every usage mutation. Hiding an option in Flutter is convenience; the PHP check is the security and reporting boundary.
- `Other` requires `custom_reason`; proof requirements are checked before the transaction posts any line.
- Item package conversion multipliers come from each item's API payload. The client must not guess bag, box, or package sizes.
- Financial and supplier fields stay out of mobile payloads unless separately authorized.

### Flutter ownership

Flutter feature modules live under `mobile/lib/features/`; shared API, repository, Drift, secure-session, theme, routing, and logic code lives under `mobile/lib/core/`. `mobile/README.md` documents mock mode, production configuration, signing, builds, testing, and rollback.

The clickable acceptance baseline is stored in `docs/mobile/mockups/`. Run it without production access:

```bash
cd mobile
flutter run -d chrome --dart-define=MOCK_MODE=true --dart-define=APP_VERSION=1.3.6
```

Production-connected builds use:

```bash
flutter build apk --release \
  --dart-define=MOCK_MODE=false \
  --dart-define=API_BASE_URL=https://inventory.ahmaddalao.com/api/v1 \
  --dart-define=APP_VERSION=1.3.6
```

Never commit `mobile/android/key.properties`, `.jks`, `.keystore`, tokens, or passwords. Preserve the upload key in the owner's password manager.

### Deploying mobile backend changes

1. Create and restore-verify an encrypted off-server recovery set with `scripts/backup.php` and `scripts/restore_verify.php`.
2. Deploy API, maintenance schema, Mobile Access view, and route changes while the API switch remains off.
3. Run PHP lint, `php tests/mobile_usage_reasons.php`, `php tests/mobile_api_contract.php`, `php tests/ocr_parser_contract.php`, module-boundary/frontend-asset tests, full regression, and stock invariants.
4. Verify disabled API login returns `503 mobile_disabled`.
5. After the backup, run `php tests/mobile_api_live.php --base-url=https://inventory.ahmaddalao.com --allow-live --prefix=ZZMOBILEAPIYYYYMMDD`; confirm cleanup restores the disabled API state.
6. Enable one to three pilot employees, assign storages, and install the signed internal APK.
7. Watch failed/conflicted/duplicate operations on `/mobile-access`.
8. Disable the API and revoke affected devices before rollback if a stock anomaly appears.

### Adding a mobile feature safely

Add the server endpoint and OpenAPI contract first. Reuse existing stock/workflow functions rather than reproducing stock math in Dart. Then add repository method, mock fixture, screen/state, offline-draft representation if applicable, API contract test, Flutter unit/widget test, and physical-device acceptance case. A mobile screen is not complete until retries are idempotent and permissions are enforced on the server.

The next mobile scope remains intentionally narrow: guided blind stocktakes and FCM/APNs reference-only alerts. Measured inventory must complete its pilot first.

### Mobile 1.2 release checkpoint

Mobile `1.2.0+5` adds server-confirmed near-realtime balances, foreground-only five-second differential sync, cursor expiry recovery, machine-readable stale-balance conflicts, permission/access fingerprint refresh, secure keep-signed-in, optional biometric cold-start unlock, refresh-token reuse detection, stronger rate limits, and complete mobile operation/event logging. The release APK and checksum are under `output/mobile/`; exact backup, live regression, stock-invariant, signature, checksum, and emulator evidence is maintained in `docs/mobile/release-1.2.0.md`.

Mobile `1.2.1+6` fixes staff/storage administration and assigned-storage discovery. The owner now configures manager, storage memberships, default storage, capabilities, and required website permissions from one Mobile Access card. Flutter lists every assigned storage and can open Quantity Check pre-scoped to the selected location. The API reports incomplete setup explicitly instead of returning an empty storage collection. Release evidence is maintained in `docs/mobile/release-1.2.1.md`.

### Measured inventory release checkpoint

Mobile `1.3.0+7` adds measured usage and refill carts. The invariant is strict: every item has one canonical unit and compatible dimension; package presets only convert employee input into that canonical quantity. Never trust a client-supplied multiplier.

Mobile `1.3.1+8` closes the session-persistence reauthentication gap. Initial login requires the employee password, and enabling Keep Signed In later must call `POST /api/v1/me/verify-password` before the active rotating session can be copied to secure storage. Never store the password and never replace this endpoint with a client-only confirmation dialog.

- `app/modules/measurements.php` owns conversion, compatibility, department/manager snapshots, proof policy, and movement measurement metadata.
- `app/modules/scan_movements.php` owns atomic web Scan Center/manual batches.
- `app/maintenance/MaintenanceMeasurementSchemas.php` owns the backward-compatible schema upgrade.
- `inventory_movement_measurement_details` preserves entered quantity, package, conversion, canonical quantity/unit, reason, department, and manager.
- `inventory_movement_documents` links protected proof files to accepted movements.
- Managed `departments` plus `users.department_id` provide immutable historical attribution; `Unassigned` is the safe default.

The web and mobile paths must call the same measurement helpers. Balances, locks, reorder calculations, and stock invariants always use canonical quantities. Reports may display `2 x 1 L = 2,000 mL`, but they must never add `bottles` and `mL` as separate stocks. Dashboard totals are grouped by compatible unit.

Storage detail owns `Manage Owners & Staff`. Use the existing storage assignment service for owner/member changes; do not create another access table. API bootstrap, lookup, sync, and mutations all consume that scope. Flutter hides unavailable actions and PHP rejects them independently.

Verification for this release adds:

```bash
php tests/measured_inventory.php
php tests/mobile_api_contract.php
cd mobile && flutter analyze && flutter test
```

After production backup and migration, run full regression and stock invariants on the server before enabling pilot users. Release evidence is maintained in `docs/mobile/release-1.3.0.md`.

### Persistent login, package, and wristband import checkpoint

The August 24, 2026 release adds rotating 30-day browser persistent login, fixed normalized package types, storage-scoped searchable wristband imports, downloadable samples/preflight, and optional atomic code import during manual restock. The mobile API addition is backward compatible: old clients keep using preset labels/conversions while updated clients may also consume `package_type`. Wristband spreadsheet import remains web/admin-only.

Verification for this release adds:

```bash
php tests/persistent_package_wristband_contract.php
php tests/wristband_api_contract.php
php tests/measured_inventory.php
php tests/stock_invariants.php
```

The August 22, 2026 release backup set is:

- SQL: `storage/backups/inventory-backup-20260822-071221.sql`
- Manifest: `storage/backups/inventory-backup-20260822-071221.manifest.json`
- Protected files: `storage/backups/inventory-backup-20260822-071221.files.zip`
- Signed APK SHA-256: `d909ab81125c34137054619680ea5ffffe15078a3c8ce6d737f41bf8e4ca46da`
- Production web PHP: `8.3.30`; the SSH shell PHP is older and must not be used as evidence for web-runtime syntax compatibility.

The measured inventory release adds these maintained boundaries:

- `app/modules/departments.php`: department administration and user assignment.
- `app/modules/measurements.php`: canonical dimensions, package conversion, proof policy, and movement snapshots.
- `app/modules/scan_movements.php`: transactional measured usage/refill for web field workflows.
- `app/maintenance/MaintenanceMeasurementSchemas.php`: backward-compatible measurement, department, and proof-link schema.
- `mobile/lib/features/movements/measured_cart_support.dart`: shared Flutter package and canonical-quantity calculations for previews only.
- `mobile/lib/features/movements/refill_cart_screen.dart`: privileged refill review cart.

Do not calculate authoritative conversion in JavaScript or Dart. Clients may preview the result, but PHP must resolve the preset, validate its item/dimension/active state, enforce proof and storage access, and return the accepted canonical quantity.

The realtime contract is documented in `docs/realtime-data-flow.md`. Security controls, credential rotation, and incident response are documented in `docs/security.md`.

The production API deployment is backward compatible. Automated tests restore the prior global mobile-switch value instead of deciding it; verify the current value in Mobile Access before each pilot. Only selected pilot employees should remain enabled. A physical-device pilot remains mandatory even though the Pixel 7 API 36 emulator, Flutter suite, authenticated live API cycle, full regression, and production stock invariants passed.

## 17. Next Technical Improvements

Delivery Step 3 is intentionally blocked until the Step 1-2 safety-baseline commit is reviewed. Do not begin domain, component, route, Quick Stock, or Flutter migration work from this handover alone.

Recommended order:

1. Continue mobile field-work polish for handover, scan/manual stock add, assets, and movement tables without changing the intentional mobile table-scroll rule.
2. Keep extending export/filter parity tests whenever a filter or export changes.
3. Harden OCR review for Arabic scanned PDFs with confidence warnings and optional OpenAI fallback.
4. Exercise saved report presets with real daily operations, finance, storage-owner, purchase, and asset workflows.
5. Keep CSS and JavaScript modules focused; split a domain file again when it starts owning unrelated behavior rather than waiting for another monolith.
