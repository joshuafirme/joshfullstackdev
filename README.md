# Joshua Firme - Portfolio & Content Studio

Laravel 13, Vue 3 Composition API, Inertia 3, Tailwind 4, Lucide, locally bundled Manrope/JetBrains Mono, Vite client/SSR builds and MySQL 8.4 in production. The local MySQL database is initialized; automated tests use isolated SQLite.

## Local development

Requirements: PHP 8.3+ with PDO MySQL/SQLite, GD/WebP, intl, mbstring, fileinfo, DOM, curl and zip; Composer 2; Node 22+ and npm.

    composer install
    npm install

Copy .env.example to .env only for a new installation; preserve any existing app key. Run php artisan key:generate on a new installation.

Configure MySQL using DB_CONNECTION=mysql, DB_HOST=127.0.0.1, DB_DATABASE=portfolio and your own local credentials. Create an empty database first. For isolated SQLite preview, use DB_CONNECTION=sqlite, remove DB_DATABASE and create database/database.sqlite.

    php artisan migrate --seed
    php artisan portfolio:admin joshuafirme1@gmail.com
    npm run build

The administrator command prompts for a password and confirmation without displaying them. No admin is seeded and public registration is disabled.

Run these in separate terminals:

    php artisan serve
    npm run ssr

Open the URL printed by Artisan and /admin. Use npm run dev for live editing. For full SSR verification, stop Vite, remove any stale public/hot file, rebuild and run npm run ssr. On Windows with restricted PowerShell scripts, use npm.cmd. Local HTTP requires SESSION_SECURE_COOKIE=false.

## Content workflow

- Dashboard: real project counts, unread inquiries, recent projects and audit log. Visitor numbers are never fabricated.
- Profile: hero copy, biography, highlights, contact email, location, social links, portrait, CV and AI workflow statement.
- Projects: complete case studies, drafts/publication, categories, technology relationships, featured status, search, sorting, drag ordering with keyboard move controls, rich text, galleries, SEO, trash and restoration.
- Preview displays the latest saved version. Save before previewing.
- Empty case-study sections are omitted. Check section-visibility options to hide populated sections. Homepage section visibility is configured in Website settings.
- Manage categories, skills/icons, employment, education and certifications through their content modules. Each supports display ordering.
- Upload files through the media library or any media picker. Reuse assets across content. Gallery rows support drag/drop and keyboard move controls.
- Images are decoded, resized to a maximum of 2400 pixels, and re-encoded as WebP. Limits: 10 MB/file, 10 files/request and 24 megapixels/image. JPEG, PNG, WebP and PDF are accepted; SVG, HTML and executable formats are rejected.
- Files live in storage/app/private/media. No public storage symlink is needed. Access-controlled routes expose only referenced public assets. Unused files and draft-only media require administrator authentication. PDFs download as attachments.
- Media deletion is blocked while content references it, including trashed projects.
- Inquiries support search, read/unread states, archiving and deletion. Reply by email opens your email client. No automatic outgoing mail is configured.
- Plausible tracking is optional: add its script URL and site domain under Website settings. Visitor reports stay in your Plausible dashboard.
- Maintenance mode returns HTTP 503 to visitors while keeping administrator login available.
- Change the administrator password under Account & security after confirming the existing password. Password recovery is a trusted server-console operation.

Initial content comes from the brief and supplied CV. The original PDF is retained at database/assets/Joshua_Firme_CV.pdf and copied to private media storage during seeding. No portrait or screenshots were provided; clearly labeled original conceptual illustrations fill those slots until approved assets are uploaded. No testimonials, business metrics, private endpoints or invented results are included.

Seeding is additive and preserves CMS edits. Back up before importing revised seed data. Month-only dates use the first day internally and display month/year.

## Verification

    php artisan test --compact
    npm run build
    php vendor/bin/pint --format agent
    php artisan route:list --except-vendor
    php artisan inertia:check-ssr

Tests use an isolated in-memory SQLite database. They cover authentication/throttling, authorization, passwords, project CRUD/publication/restoration/ordering, HTML sanitization, draft privacy, contact validation/spam protection/throttling, safe uploads, media reference protection, public page props, CV download, sitemap and maintenance mode.

Client and SSR bundles are compiled by npm run build. The checked-in production Compose configuration currently disables Inertia SSR and does not run an SSR service; do not assume production pages are pre-rendered. Local SSR can be run with npm run ssr. Metadata includes titles, descriptions, canonical URLs, Open Graph and Person structured data. Replace the generated Open Graph image with an approved asset through Website settings when needed.

## Docker production deployment

The current Dockerfile compiles assets with Node 22 and runs PHP 8.3 with Apache. Compose pulls the application image from GHCR and runs Caddy for HTTPS. MySQL is an existing external service, reachable as db on the external myapp_network network. This repository does not provision that database, an SSR service, a queue worker, or a scheduler. The workspace uses ordinary HTTPS requests and adds no containers.

1. Preserve the existing production environment, database, APP_KEY, and storage. For a new installation, use .env.production.example as a reference and align its legacy defaults with compose.yaml. Configure APP_ENV=production, APP_DEBUG=false, APP_KEY, DB_DATABASE, DB_USERNAME, DB_PASSWORD, and the actual TRUSTED_PROXIES CIDRs. The Compose service supplies DB_HOST=db and disables SSR. Never regenerate an existing encryption key.
2. Ensure the existing MySQL service belongs to myapp_network with the db network alias. Keep its credentials and backup lifecycle outside this Compose file.
3. After reviewing and publishing the intended image through the existing GitHub Actions workflow, a server operator can update it:

    docker compose pull app
    docker compose up -d app caddy
    docker compose exec app php artisan migrate --force
    docker compose exec app php artisan config:cache

4. Only for a new installation, seed the verified portfolio content and create the initial administrator interactively:

    docker compose exec app php artisan db:seed --force
    docker compose exec app php artisan portfolio:admin joshuafirme1@gmail.com

5. Caddy owns ports 80 and 443 and forwards to app:80. Keep Apache private. Set TRUSTED_PROXIES to Caddy's actual address/CIDRs so Laravel accepts its HTTPS forwarding header. Do not trust arbitrary internet clients. If a platform supplies the TLS proxy instead, review that platform's networking and avoid competing public listeners.
6. Verify /up, /admin, public navigation, media/CV downloads, contact submission, and /admin/workspace. Check docker compose logs --tail=100. Confirm the workspace API accepts HTTPS through the trusted proxy and refuses direct production HTTP.

Do not run migrate:fresh or remove persistent volumes in production. Startup does not automatically migrate or seed. Automatic workspace archiving is optional and requires an existing host scheduler running Laravel schedule:run; it adds no permanent-deletion job. Configure a worker separately only if application jobs require one. This implementation does not push or deploy changes automatically.

## Persistence, backup and recovery

Preserve the external MySQL service and its data volume, plus this Compose application's app_storage, caddy_data and caddy_config volumes. Never run docker compose down -v on a live deployment.

Back up MySQL using a scheduled authenticated mysqldump --single-transaction operation, with a protected MySQL option file or platform secret injection. Do not put passwords in command history. Store dumps outside application volumes. Snapshot app_storage using the platform's volume backup feature. Retain the exact deployed source/image revision and an encrypted secret backup, especially APP_KEY. Contact inquiries are private.

For a consistent backup, enable maintenance and stop queue/scheduler while capturing the database and file snapshots, then resume. Encrypt backups, restrict access, define retention and rehearse restores to an isolated environment.

Recovery: provision fresh volumes, restore SQL and storage, restore the original app key/database settings, deploy the matching image, run later migrations and start services. Verify sign-in, media/CV downloads, project counts, contact form and SSR before disabling maintenance. Changing APP_KEY invalidates existing sessions.

## Operational limits

Production deployment, DNS and HTTPS require your hosting account and secrets. Docker must be installed on the deployment host. Analytics and outgoing notifications are optional and initially disabled. Review client-facing project copy and replace illustrations with approved screenshots when available.


## Private Developer Workspace

The private module lives at /admin/workspace and reuses the existing administrator login. It adds Dev Projects, approved Codex conversation archives, a knowledge base, reviewed handoffs, lightweight list/Kanban tasks, device pairing/grants, sync logs, and privacy settings. Public portfolio projects and routes are separate.

Run the additive migrations after deploying the updated image:

    docker compose exec app php artisan migrate --force
    docker compose exec app php artisan config:cache

New projects start with synchronization disabled. Pair each Windows computer separately and assign explicit project grants. No source files or undocumented Codex state are synchronized. Source code remains in Git. The standalone connector requires Node.js 22+ and uses built-in Node functionality plus Windows DPAPI; no new Composer or npm dependency is required.

    node resources/workspace-connector/cli.mjs compatibility
    node resources/workspace-connector/cli.mjs setup
    node resources/workspace-connector/cli.mjs configure
    node resources/workspace-connector/cli.mjs preview
    node resources/workspace-connector/cli.mjs sync

See [connector setup, security, limitations, tests, backup and recovery](resources/workspace-connector/README.md) and [the API contract](resources/workspace-connector/openapi.json). Preserve APP_KEY alongside secure database backups. Automatic retention only archives reversibly when explicitly enabled; permanent deletion requires an administrator action. No production deployment or remote command execution is performed by this module.

## Private Finance Management

The finance module is available under **Finance Management** in the admin sidebar at `/admin/workspace/finance`. It reuses administrator authentication and existing workspace projects. Its sidebar group expands or collapses independently of Developer Workspace. Financial records are excluded from connector payloads, public portfolio props, public media, and analytics. Navigation across the public/admin boundary loads a fresh document to clear public analytics scripts.

Run the additive migration locally after updating the code, then build the assets:

    php artisan migrate
    npm run build

For an operator-managed production update, run these commands from the directory containing compose.yaml (or supply its absolute path with docker compose -f):

    docker compose exec app php artisan migrate --force
    docker compose exec app php artisan config:cache

The migration creates workspace_clients, workspace_contracts, workspace_billings, workspace_payments, workspace_payment_allocations, workspace_financial_audit_logs, workspace_financial_imports, workspace_financial_documents, and workspace_financial_settings. Existing tables and records are preserved. FinanceSeeder provides an explicit private workbook import; no financial sample records are bundled in the repository. You can start with an empty ledger, review a workbook in the CMS, or opt into the seeder below. No dependencies or containers were added. PHP BCMath, ZIP, and SimpleXML are required and available in the existing PHP image.

### Recording financial activity

1. Create a client and select an existing workspace project when creating a contract. A project supports multiple contracts, phases, enhancements, or maintenance agreements. Draft and Proposed contracts do not count as receivables. Approved, In Progress, and Completed require a verified original approval date or explicit historical verification with an as-of date and authorization note. Historical verification leaves the unknown original approval date blank. Rejected and Cancelled are excluded. Completion never establishes payment.
2. Create fixed or percentage billing milestones. Planned schedules are reported separately from Issued billing. Scheduled amounts cannot exceed the authorized contract value. To increase that value, edit the authorized adjustment and record its authorization reason. Invoice references and supporting documents are optional; unknown dates remain blank.
3. Record actual money already received under Collections. Supply a unique reference, verified received date, amount, and method. A receipt can remain unallocated or be allocated across issued billings in the same contract. The ledger counts the receipt once. Billing settlement derives from allocations; overdue status is independent. Overpayments and unallocated credits are displayed separately.
4. Reconcile allocations with a reason. Confirmed receipt details are immutable. For an erroneous receipt, provide a reason and void it, then use **Record corrected payment** to link a replacement. Original details, allocations, recorder, and audit history remain available. Clients with contracts and financial project history cannot be deleted; archive or deactivate them. Only unused drafts/proposals and planned billing can be deleted.
5. Enter verified historical opening balances explicitly using Entry type **opening balance**, the verified as-of date, and an authorization note. An opening balance reduces contract balance but is never reported as cash received. Workbook discrepancies alone never authorize opening balances; the seeder requires separate explicit configuration.

Dashboard filters cover year/date/client/project/contract. Backend totals drive monthly actual versus scheduled collections, monthly and annual trends, client collections, contract comparisons, project progress, recent receipts, quotations, and changes. Cash metrics cover the selected period; balances include confirmed credits through the displayed as-of date. Reports use current contract terms, lifecycle, billing status, and void decisions; this is not an event-sourced accounting close or tax ledger. List date filters use proposal dates for contracts, billing dates for billing, and received dates for payments. Private encrypted text is searched after database scope filtering; this module targets a single administrator's project ledger.

In-app reminder lead times default to 3, 7, and 14 days and can be changed on the dashboard. Upcoming and overdue billing link to their records. Maintenance reminders use entered maintenance billing dates. Automatic recurring invoice generation and outgoing email are not implemented.

### Seeding a private payment tracker

Create an administrator first with `php artisan portfolio:admin`. Keep the XLSX outside `public/` and Git. Configure your ignored local environment:

    FINANCE_SEED_WORKBOOK="C:/private/payment-tracker.xlsx"
    FINANCE_SEED_ADMIN_ID=
    FINANCE_SEED_RECEIVED_BALANCES=false
    FINANCE_SEED_OPENING_DATE=
    FINANCE_SEED_VERIFICATION_NOTE=
    FINANCE_SEED_FULLY_PAID_REFERENCES=

The administrator ID is optional when exactly one administrator exists. Then run:

    php artisan config:clear
    php artisan db:seed --class=FinanceSeeder

With a workbook path configured, normal `php artisan db:seed` also invokes FinanceSeeder after the portfolio seeder. Use the explicit class to import finance alone. Automated test database seeding always skips the real workbook; seeder tests use isolated synthetic XLSX files.

The default imports named clients, private workspace projects, and validated positive-value contracts as Draft. ALIPayGate phases share one workspace project while retaining separate contracts. New projects have synchronization disabled. Unknown contract values, incomplete billing, and incomplete receipts remain in the encrypted import review. The seeder never invents original approval dates, bank references, invoices, or cash receipt history. It prints only record counts, review IDs, and sanitized failure field names.

To carry forward owner-verified **Projects / Received** totals, set `FINANCE_SEED_RECEIVED_BALANCES=true`, an explicit `FINANCE_SEED_OPENING_DATE` in YYYY-MM-DD format, and a verification note of at least ten characters. Use the actual balance snapshot date, not a guessed original payment date. Optionally put comma-separated source **Project IDs** in `FINANCE_SEED_FULLY_PAID_REFERENCES` only when the owner confirms those contracts are fully paid; their authorized contract value becomes the target received balance even if the spreadsheet is stale. Keep those private IDs in the environment, never source code.

Eligible source contracts become historically verified with their source Approved / In Progress / Completed lifecycle. Completion and payment remain separate. Unrecognized/proposed lifecycles with received totals stay pending, unless explicitly confirmed fully paid. Existing confirmed credits through the snapshot date are deducted, and only the missing balance is posted as an **opening balance**. Project received totals and contract settlement include these credits; cash collection charts exclude them. Generated OPENING references identify internal ledger entries, not bank or official receipts. Original workbook rows remain available for reconciliation.

Identical files reuse their existing review and preserve saved edits. Posted or reconciled opening balances are processed once; rerunning never regenerates a voided opening entry. Changed contract values, cancelled/rejected contracts, excess existing credits, and missing source data require private review. Correct a posted balance through the audited ledger rather than editing the spreadsheet and rerunning it. Back up the database and APP_KEY before an operator-managed production import.

For Docker, place or mount the private workbook inside the app container (for example, under `/var/www/html/storage/app/private/imports/`) and use that container path in FINANCE_SEED_WORKBOOK. A Windows host path is not accessible inside the container. The optional variables are forwarded by compose.yaml; recreate the app after changing container environment settings, clear cached Laravel configuration before seeding, then restore `php artisan config:cache`. Never add the workbook to the image or repository. Run Compose commands from the directory containing compose.yaml, or supply `-f` with its absolute path.

### Importing the payment tracker

1. Open **Import Excel**, upload an XLSX workbook, and inspect its private staging review. Uploading never commits ledger records. Only Projects, Billing, and Payments sheets are read; Dashboard is ignored. Limits: 8 MB uploaded file, 40 MiB expanded archive, 50 columns, and 2,000 staged financial records. Macros, external links, unsafe XML, encrypted archives, and unsupported files are rejected. Formulas are never evaluated. Cached formula values are flagged for verification; formula-only template rows are ignored.
2. Expand **Column mapping**, choose each sheet's header row, and map its source columns. Standard headers are detected where possible. Unmapped fields remain empty. Applying mapping replaces unimported review edits; mapping is locked after the first committed row.
3. Inspect each staged row. Match an existing client/project or explicitly authorize creation by name. New workspace projects created during import have sync disabled. Contracts start as Draft; billing starts as Planned regardless of workbook lifecycle or paid markers. Verify original approval dates (or explicitly verify historical contracts) and issuance details before importing approved contracts or allocated receipts. Missing references, dates, methods, descriptions, and relationships require correction; they are never invented.
4. Link billing to a contract reference in the workbook or select an existing contract. A payment may link through a billing reference, a contract reference, or a selected contract. A blank billing reference keeps it unallocated. Imported allocations must fit within issued billing balances; import larger receipts unallocated and reconcile them manually when appropriate.
5. Review received-total discrepancies and zero-due entries marked paid. Compare original documents and verify missing historical receipts yourself, or record an authorized opening balance separately. In the CMS review, manual received totals and paid markers are reference material only; the separately configured seeder can carry forward explicitly verified opening balances.
6. Select only verified rows, choose **Save review and revalidate**, add a reconciliation note, acknowledge warnings, and confirm the selection in the dialog. Selected contracts, billings, and payments commit in dependency order within one database transaction. Any failure rolls back the selection. Unselected rows remain staged. Results identify each created record. Identical uploads reopen the same review; previously imported rows, unique business references, and payment duplicate checks prevent repeated ledger entries. Different revisions can be staged, but duplicate references must be reconciled rather than reimported.

Nine reports support filters, search, sorting, pagination, UTF-8 CSV export, and printing: monthly collections, annual collections, collections by client/project, contract receivables, outstanding/overdue billing, proposed contracts, and payment history. CSV exports every filtered row; Print prints the visible page. Spreadsheet formula markers in CSV cells are escaped. CSV is the supported spreadsheet export; native Excel and generated PDF invoices are future work.

### Finance privacy, backup, and verification

Client names/contact details, contract titles/scopes/notes, billing descriptions/notes, payment notes, staged workbooks, audit snapshots, and document names/storage paths use Laravel encrypted casts. Amounts and dates remain typed private database fields for exact calculations. DECIMAL(15,2) storage and integer minor-unit/BCMath operations avoid floating-point balances. Financial changes use separate encrypted audit records instead of putting client data in the general activity log. Private responses use no-store/noindex/no-referrer headers and encrypted Inertia history; validation returns to explicit finance routes without flashing financial form input into the session.

Supporting documents accept PDF, JPEG, or PNG up to 10 MB (images up to 24 megapixels). They are stored under storage/app/private/finance/documents and downloaded only through authorized finance routes. No public media-library reference or storage link exposes them. Preserve APP_KEY, the database backup, and the entire persistent app_storage volume together. Staged reviews are encrypted database records; browser test fixtures remain in ignored tmp storage. Never commit financial exports, real workbooks, database dumps, or proofs to Git. No real workbook is imported by migrations or automated tests.

    php artisan test --compact tests/Feature/FinanceTest.php tests/Feature/FinanceImportTest.php tests/Feature/FinanceSecurityTest.php tests/Feature/FinanceSeederTest.php
    php artisan test --compact
    npm run build
    php vendor/bin/pint --dirty --format agent

Finance tests use synthetic data and isolated SQLite. They cover exact arithmetic, approval/schedule rules, split/partial allocations, duplicate/retry protection, void/correction, opening balances, overpayments, overdue settlement, reports/filtering/export, private documents, authorization, connector/public isolation, workbook discrepancies, unsafe XML, transactional rollback, and repeat-import protection. Existing portfolio/workspace tests remain in the full regression suite. Production deployment, outgoing notifications, recurring generation, expenses/profitability, client portals, and generated PDF documents are outside this module's current scope. Changes are not automatically pushed or deployed.
