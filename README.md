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
