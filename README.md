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

Public pages are pre-rendered by the Node SSR service. Production enables INERTIA_SSR_THROW_ON_ERROR=true so rendering failures are observable rather than silently returning an empty shell. Keep SSR running. Metadata includes titles, descriptions, canonical URLs, Open Graph and Person structured data. A generated PNG Open Graph image is included; replace it with an approved asset in Website settings when needed.

## Docker production deployment

The Dockerfile provides app, web and ssr targets. Compose runs PHP-FPM, Nginx, MySQL, Inertia SSR, queue worker and one scheduler. Only Nginx publishes a host port. Database and uploaded files use named volumes.

1. Back up your local .env outside the checkout. On the production host, copy .env.production.example to .env.
2. Set unique DB_PASSWORD, MYSQL_ROOT_PASSWORD and APP_KEY secrets. Generate a key with php artisan key:generate --show on a trusted installation. Never commit populated credentials.
3. Set APP_URL=https://joshfullstackdev.space and the actual trusted proxy CIDRs.
4. Build and initialize:

    docker compose build
    docker compose up -d database ssr
    docker compose run --rm app php artisan migrate --force
    docker compose run --rm app php artisan db:seed --force
    docker compose run --rm app php artisan portfolio:admin joshuafirme1@gmail.com
    docker compose up -d

5. Put a TLS reverse proxy in front of Nginx at 127.0.0.1:8080. Preserve Host and forward X-Forwarded-Proto: https. Configure DNS and TLS for the target domain. Secure cookies are enabled in production.
6. Check /up, original homepage HTML, /sitemap.xml, a real file download, contact submission and /admin. Inspect container health and docker compose logs --tail=100.

For Coolify, deploy Compose, inject secrets and attach the domain to the web service at container port 80. Coolify's proxy should join the service network; host port publishing can be removed in the deployment copy. Set TRUSTED_PROXIES to its actual CIDRs. Do not expose ports 9000, 3306 or 13714.

For later deployments: back up, build, run forward migrations and recreate services. Queue recreation reloads changed code. Run only one scheduler replica. Never run migrate:fresh in production. Startup does not automatically migrate or seed.

PHP runs as www-data; storage and bootstrap/cache are writable. Runtime logs go to stderr. Protect .env on the host. No payment credentials are needed by this portfolio.

## Persistence, backup and recovery

Keep both database_data and application_storage volumes. Never run docker compose down -v on a live deployment.

Back up MySQL using a scheduled authenticated mysqldump --single-transaction operation, with a protected MySQL option file or platform secret injection. Do not put passwords in command history. Store dumps outside application volumes. Snapshot application_storage using the platform's volume backup feature. Retain the exact deployed source/image revision and an encrypted secret backup, especially APP_KEY. Contact inquiries are private.

For a consistent backup, enable maintenance and stop queue/scheduler while capturing the database and file snapshots, then resume. Encrypt backups, restrict access, define retention and rehearse restores to an isolated environment.

Recovery: provision fresh volumes, restore SQL and storage, restore the original app key/database settings, deploy the matching image, run later migrations and start services. Verify sign-in, media/CV downloads, project counts, contact form and SSR before disabling maintenance. Changing APP_KEY invalidates existing sessions.

## Operational limits

Production deployment, DNS and HTTPS require your hosting account and secrets. Docker must be installed on the deployment host. Analytics and outgoing notifications are optional and initially disabled. Review client-facing project copy and replace illustrations with approved screenshots when available.
