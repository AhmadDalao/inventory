# Operating Forms

Implemented: 2026-12-03. Deployment and live verification are separate gates.

## Operator Workflow

1. Open **Forms → Issue DJ Operating Form**.
2. Choose the operating date (today by default). The system assigns the order number on save; it is never an editable input.
3. Optionally fill coordinator name, ID / Iqama, operating time from/to, and daily rate. The equipment checks, notes, signatures, and receipt/return times are filled by hand.
4. Optionally choose an active admin or an employee with Forms access to sign and return the paper. The assignment is internal, not printed. Leave it empty if the issuer will handle the return.
5. Choose **Save & Download PDF**. The PDF has three A4 pages: operating order, Yamaha guide and agreement, and equipment checks/signatures. Use **Preview / Print PDF** to open the same file in the browser's PDF viewer. The original Word snapshot is available separately.
6. The assigned recipient, issuer, or Owner uploads the signed PDF/image. The issuer receives an in-app notification. The issuer or Owner reviews and confirms the latest upload; older copies and their review history remain available.
7. Before a signed copy is returned, the issuer or Owner can **Reschedule**. This issues a linked replacement with a new date and number, the same values and assignee, and an in-app notification. The replaced order cannot be signed or returned.

Each issued order and its original Word snapshot are immutable. Confirmation verifies the paper copy by human review, not a cryptographic signature.

## Access

- `forms.view`: see issued/assigned forms and return a signed copy when participating in that form.
- `forms.create`: issue orders; also requires `forms.view`.
- `forms.view_all`: see every form; also requires `forms.view`. This permission alone does not grant upload rights for other people's forms.
- Owner retains all access. No existing non-owner role automatically gains these permissions.
- An active admin can be assigned without a general Forms grant; this grants access only to that admin's assigned orders. Other employees need **Edit User → Permissions → Forms**. Inactive employees cannot be assigned.
- Only the issuer, assigned recipient, and Owner can upload a signed copy. No anonymous/public sharing link exists.
- The separate Forms download routes check record visibility, including signed-document ownership. Files never use public upload URLs or grant staff central file-library access.

## Implementation

- `app/modules/operation_forms.php`: validation, permission-scoped list, issuance, detail, signed-return lifecycle.
- `app/modules/operation_form_documents.php`: native DOCX template filling, protected document persistence and download.
- `app/templates/forms/dj-operating-arial.docx`: the approved editable three-page template. PHP DOM/ZipArchive fills seven markers in the first table at issuance. It does not update historical Word snapshots.
- `assets/css/domains/forms.css` and `assets/js/domains/forms.js`: scoped Forms styling and one-time post-save PDF download.
- `app/templates/forms/dj-operating-pdf.php`: the corresponding signing layout with the KONA logo and Arial for Arabic and Latin text. Install `Arial.TTF` and `Arialbd.TTF` from the [Microsoft Core Fonts Arial installer](https://sourceforge.net/projects/corefonts/files/the%20fonts/final/arial32.exe/download) into protected `storage/files/operation-form-fonts` with the original installer and [license](https://corefonts.sourceforge.net/eula.htm). The fonts are not in Git. Without those files, local installations render the same layout with DejaVu Sans. mPDF serves the same layout for preview and download.
- `operation_forms`: immutable values, creator/recipient, unique system order number and submission token, and an optional successor.
- `operation_form_documents`: original Word snapshot plus append-only signed files, uploader and confirmation metadata.
- Forms setup creates only its two missing tables and adds its three nullable follow-up columns before the existing maintenance fast path. It preserves the baseline schema marker.
- Stored files live in protected `storage/workflows`, already covered by database/files recovery sets. The template is under `app` and included with source backups. Signed documents deliberately do not enter the broader central file library.
- Backup and restore validation check every Forms document path/size and reject issued records without an original Word copy. Restore smoke checks also deny anonymous Form downloads.
- Audit actions: `operation_form.issued` and `operation_form.signed`; notifications use the same event names. No stock movement is created.
- Issuance and document registration share a transaction; failed writes remove the new physical file. Repeating a successful submission returns the original order rather than issuing another.
- The Word copy and uploaded signed copies are never regenerated. Unsuperseded orders render with the current PDF layout.

## Routes

| Method | Route | Purpose |
|---|---|---|
| GET | `/forms` | Searchable, paginated saved list |
| GET / POST | `/forms/create` | New order / issue and download |
| GET | `/forms/{id}` | Read-only detail, print preview, signed returns |
| GET | `/forms/{id}/download` | Original Word snapshot |
| GET | `/forms/{id}/pdf` | Ready-to-sign PDF of a current order; `?inline=1` previews it |
| POST | `/forms/{id}/reschedule` | Issue a linked replacement before any signed return |
| POST | `/forms/{id}/signed` | Submit signed PDF/JPG/PNG/WebP (15 MB maximum) |
| GET | `/forms/{id}/documents/{document_id}` | Protected signed preview; `?download=1` downloads |
| POST | `/forms/{id}/documents/{document_id}/confirm` | Issuer/Owner confirms the latest signed copy |

## Verification And Deployment

```bash
php tests/operation_forms_contract.php
php tests/operation_forms_regression.php --base-url=http://127.0.0.1:8080
NODE_BINARY=/path/to/node php tests/safety_baseline.php --base-url=http://127.0.0.1:8080 --passes=2
```

The HTTP regression refuses non-loopback targets and cleans its prefixed test records and files. Tests check the Word snapshot, authorized PDF preview/download, three pages, the expected embedded font, and the official logo.

Local verification results and remaining release gates: [Forms verification](release-2026-12-03-forms.md).

Follow the existing verified-backup, restore-test, reviewed-diff and approval gates before deploying. Forms does not post stock. Keep the Forms tables, follow-up columns and protected evidence during a code rollback.
