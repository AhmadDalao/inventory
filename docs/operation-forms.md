# Operating Forms

Implemented: 2026-12-03. Deployment and live verification are separate gates.

## Operator Workflow

1. Open **Forms → Issue DJ Operating Form**.
2. Choose the operating date (today by default). The system assigns the order number on save; it is never an editable input.
3. Optionally fill coordinator name, ID / Iqama, operating time from/to, and daily rate. All other parts of the supplied two-page Arabic form remain blank for handwriting.
4. Optionally choose **Return assigned to**. This is an internal employee assignment, not printed on the form. Leave it empty if the issuer will upload the signed scan.
5. Choose **Save & Download Word**. The saved list provides **View / Print** and Word download. **Print / Save PDF** uses a two-page A4 browser preview.
6. The issuer or assigned recipient uploads the completed signed PDF/image. The issuer receives an in-app notification. Earlier uploads remain available.

The operating date and all printed values are immutable after issuance. To change anything, issue a new order. Signed copies are append-only evidence, not cryptographically verified signatures.

## Access

- `forms.view`: see issued/assigned forms and return a signed copy when participating in that form.
- `forms.create`: issue orders; also requires `forms.view`.
- `forms.view_all`: see every form; also requires `forms.view`. This permission alone does not grant upload rights for other people's forms.
- Owner retains all access. No existing non-owner role automatically gains these permissions.
- Grant recipient access through **Edit User → Permissions → Forms** before selecting them. Inactive employees cannot be assigned.
- Only the issuer, assigned recipient, and Owner can upload a signed copy. No anonymous/public sharing link exists.
- The separate Forms download routes check record visibility, including signed-document ownership. Files never use public upload URLs or grant staff central file-library access.

## Implementation

- `app/modules/operation_forms.php`: validation, permission-scoped list, issuance, detail, signed-return lifecycle.
- `app/modules/operation_form_documents.php`: native DOCX template filling, protected document persistence and download.
- `app/templates/forms/dj-operating.docx`: untouched source template. Only the first table is filled using PHP DOM/ZipArchive; no new dependency or server-side Office installation is required.
- `assets/images/forms/dj-operating-1.png` and `dj-operating-2.png`: rendered blank source pages for the faithful browser print view.
- `assets/css/domains/forms.css` and `assets/js/domains/forms.js`: scoped preview/print rules, print action, and one-time post-save Word download.
- `operation_forms`: immutable values, creator/recipient, unique system order number and submission token.
- `operation_form_documents`: original Word snapshot plus append-only signed files and uploader/time metadata.
- Forms setup creates only these two missing tables before the existing maintenance fast path. It deliberately preserves the baseline schema marker so an older production deployment is not forced through unrelated migrations.
- Stored files live in protected `storage/workflows`, already covered by database/files recovery sets. The template is under `app` and included with source backups. Signed documents deliberately do not enter the broader central file library.
- Backup and restore validation check every Forms document path/size and reject issued records without an original Word copy. Restore smoke checks also deny anonymous Form downloads.
- Audit actions: `operation_form.issued` and `operation_form.signed`; notifications use the same event names. No stock movement is created.
- Issuance and document registration share a transaction; failed writes remove the new physical file. Repeating a successful submission returns the original order rather than issuing another.
- The Word copy is generated once and downloaded unchanged. The browser preview uses this version's fixed template assets; introduce explicit template versioning before adding another form design. Do not replace historical template assets in place.

## Routes

| Method | Route | Purpose |
|---|---|---|
| GET | `/forms` | Searchable, paginated saved list |
| GET / POST | `/forms/create` | New order / issue and download |
| GET | `/forms/{id}` | Read-only detail, print preview, signed returns |
| GET | `/forms/{id}/download` | Original Word snapshot |
| POST | `/forms/{id}/signed` | Submit signed PDF/JPG/PNG/WebP (15 MB maximum) |
| GET | `/forms/{id}/documents/{document_id}` | Protected signed preview; `?download=1` downloads |

## Verification And Deployment

```bash
php tests/operation_forms_contract.php
php tests/operation_forms_regression.php --base-url=http://127.0.0.1:8080
NODE_BINARY=/path/to/node php tests/safety_baseline.php --base-url=http://127.0.0.1:8080 --passes=2
```

The HTTP regression refuses non-loopback targets and cleans its prefixed test records and files. Template tests verify optional fields, XML escaping, unchanged manual sections and every embedded package part. Browser QA checks phone/tablet/desktop layouts and two A4 print pages.

Local verification results and remaining release gates: [Forms verification](release-2026-12-03-forms.md).

Follow the existing verified-backup, restore-test, reviewed-diff and approval gates before deploying. This addition has two new tables and seven appended web routes; existing routes/API v1, inventory workflows, and Flutter remain unchanged. Reverting application code leaves the new tables and protected evidence intact; never drop them as part of a routine rollback.
