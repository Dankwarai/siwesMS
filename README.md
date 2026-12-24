# SIWES Training Management System

Training management system for **S&I IT Partners** (MVC, PHP 8, MySQL) to manage SIWES students, industry supervisors (managers), workplace instructors, curriculum, attendance, progress, assessments, certificates, and reports.

## Tech Stack

- **PHP 8.2+** (custom micro-framework, no external framework; `app/`, `routes/`, `config/`)
- **MySQL 8** (utf8mb4)
- **Tailwind CSS 3** (prebuilt `public/assets/css/tailwind.css`)
- **Chart.js / Alpine-free:** Chart.js, SweetAlert2, Font Awesome used via `public/assets/vendor/`
- **Composer deps:** `dompdf/dompdf` (PDF reports & certificates), `phpoffice/phpspreadsheet` (Excel export)

## Requirements

- PHP 8.2 or newer with extensions: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`
- MySQL 8
- Composer 2 (vendored packages already committed — `composer install` optional)
- Node.js + npm (only required to *rebuild* Tailwind, not to run)

## Installation

### 1. Database

From the project root:

```bash
sudo bash database/import_db.sh
```

This creates the `siwesms` database and `siwesms_user` user, then imports `database/schema.sql` and `database/seed.sql`.

Alternatively, run the steps manually:

```bash
sudo mysql < database/db_setup.sql
mysql -u siwesms_user -p siwesms_pass_2026 siwesms < database/schema.sql
mysql -u siwesms_user -p siwesms_pass_2026 siwesms < database/seed.sql
```

> The seed file is generated from `database/seed_generator.php`. Regenerate with
> `php database/seed_generator.php > database/seed.sql` if you modify the generator, then re-import.

### 2. Vendor dependencies (optional)

```bash
composer install --no-dev --classmap-authoritative
```

### 3. Tailwind (optional — only if editing UI classes)

```bash
npm install
npx tailwindcss -i resources/css/input.css -o public/assets/css/tailwind.css --minify
```

## Running

The document root is `public/`. Do **not** point your web server at the project root.

Local development:

```bash
php -S localhost:8000 -t public router.php
# open http://localhost:8000
```

Apache/Nginx production: set the `public/` folder as the web root; `public/.htaccess` (Apache) and `public/index.php` are already configured to work in a sub-folder.

## Configuration

Environment variables (optionally set in your web server / process env):

| Variable    | Default            | Description                                  |
|-------------|--------------------|----------------------------------------------|
| `APP_ENV`   | `dev`              | `prod` disables debug output                 |
| `APP_DEBUG` | (derived from env) | `1` enables `display_errors`                 |
| `DB_HOST`   | `127.0.0.1`        | MySQL host                                   |
| `DB_PORT`   | `3306`             | MySQL port                                   |
| `DB_NAME`   | `siwesms`          | Database name                                |
| `DB_USER`   | `siwesms_user`     | Database user                                |
| `DB_PASS`   | `siwesms_pass_2026`| Database password                            |

`BASE_URL` is auto-detected (scheme + host + base path), so sub-folder installs work without config changes.

### Mail

Emails (password reset, account welcome with temporary password) are sent via PHPMailer/SMTP:

| Variable         | Default        | Description                                       |
|------------------|----------------|---------------------------------------------------|
| `MAIL_DRIVER`    | `log` (dev) / `smtp` (prod) | `smtp` sends via SMTP; `log` writes to `storage/logs/mail.log` |
| `MAIL_HOST`      | `localhost`    | SMTP host                                        |
| `MAIL_PORT`      | `587`          | SMTP port                                        |
| `MAIL_USERNAME`  | *(empty)*      | SMTP username                                    |
| `MAIL_PASSWORD`  | *(empty)*      | SMTP password                                    |
| `MAIL_ENCRYPTION`| `tls`          | `tls`, `ssl`, or empty                           |
| `MAIL_FROM`      | `no-reply@siitpartners.local` | From address                    |
| `MAIL_FROM_NAME` | `app.name` setting | From name                                   |

In `dev` mode mail defaults to `log` so nothing is actually sent. Set `MAIL_DRIVER=smtp` (or run in `prod`) to deliver real mail.

## Default Accounts (change on first login)

| Role     | Login    | Password       |
|----------|----------|----------------|
| Admin    | `admin`    | `Admin@2026`   |
| Manager  | `manager1` | `Manager@2026` |
| Student  | `student1` | `Student@2026` |

Seeded accounts are flagged `must_change_password`, so the password above is a **one-time** password — the user is forced to set a new one on first login. Newly created students/managers/instructors get a random temporary password that is emailed and shown once at creation.

## Roles & Permissions

Five roles — `super_admin`, `admin`, `manager`, `instructor`, `student` — with a `permissions` / `role_permissions` matrix administered under **Administration → Roles & Permissions**.

## Key Security Features

- CSRF tokens on all mutating forms
- Password hashing (`password_hash`) and account lockout after repeated failures
- Session fingerprinting, timeout, and ID regeneration
- Prepared statements throughout (native PDO prepares, `APP\ATTR_EMULATE_PREPARES=false`)
- RBAC middleware on every route
- Audit log of privileged actions (Administration → Audit Logs)
- Students are read-only on official records; records are soft-deleted or hard-deleted per table design

## Directory Layout

```
config/    app bootstrap, database, environment
routes/    route definitions (web.php)
app/
  Controllers/  request handlers
  Models/       data access
  Services/     auth, audit, notifications, uploads, validation
  Views/        templates
  Middleware/   auth / permission guards
database/  schema.sql, seed.sql, seed_generator.php, import_db.sh
public/    web root (index.php, assets)
resources/ tailwind source
storage/   uploads, backups, logs (web-server writable)
vendor/    composer dependencies
```

## Notes for Deploy

1. Set `APP_URL` to the public address, such as `https://siwes.example.com`. Links in emails use it.
1. Set `APP_ENV=prod`, `APP_DEBUG=0` (also set in `config/app.php` if not using env vars).
2. Ensure `storage/` (uploads, backups, logs) is writable by the web-server user.
3. Point the vhost docroot at `public/`.
4. Change default credentials and DB password.
5. PHP must expose `pdo_mysql`, `mbstring`, `gd`, `zip` for DOMDocument/PhpSpreadsheet features.
6. `storage/backups/` holds database dumps created from **Administration → Backups**.