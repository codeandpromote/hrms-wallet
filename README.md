# Wallet — v1

A small wallet/financial management web app with two portals:

- **Admin portal** — create users & other admins, manage their wallets, credit any wallet, view a global transaction log.
- **User portal** — edit profile, manage multiple USD wallets (auto-generated 16-digit numbers), view per-wallet transaction history.

Built to run on **Hostinger shared hosting** (vanilla PHP 8, no Composer, no Node build step).

---

## Tech stack

- PHP 8.2+, MySQL/MariaDB
- Tailwind CSS via CDN, Alpine.js for interactivity
- ApexCharts via CDN for the admin dashboard
- No frameworks, no Composer, no `npm install` — drag-and-drop deploy

## Project structure

```
wallet/
├── app/
│   ├── bootstrap.php            # Autoloader, env, sessions, error handler
│   ├── routes.php               # All HTTP routes
│   ├── Controllers/             # Admin/, User/, Auth/, Install, Home
│   ├── Core/                    # Router, Database, Session, Csrf, Auth, Validator, Mailer, AuditLogger, Env, helpers
│   ├── Models/                  # User, Wallet, Transaction, LoginAttempt, EmailChangeToken, AppMeta
│   └── Views/                   # layouts/, partials/, admin/, user/, auth/, install/, errors/
├── config/                      # (reserved for future config files)
├── database/
│   └── schema.sql               # Run once via phpMyAdmin
├── public/                      # Web document root
│   ├── index.php                # Front controller
│   ├── .htaccess                # URL rewrites + security headers
│   └── assets/css/app.css
├── storage/logs/                # PHP error log (auto-created)
├── .env.example                 # Copy to .env and fill in
└── .htaccess                    # Fallback: redirects root traffic into /public
```

## Local development (Mac or Windows)

You need PHP 8.2+ and MySQL.

1. **Create a database and import the schema:**
   ```sql
   CREATE DATABASE wallet CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   Then import `database/schema.sql` (via phpMyAdmin or `mysql -u root -p wallet < database/schema.sql`).

2. **Configure the environment:**
   ```bash
   cp .env.example .env
   ```
   Edit `.env` and set `DB_*` credentials. Leave the `MAIL_*` block empty for now — email-verification links will be shown on screen instead of sent.

3. **Run the built-in PHP server pointed at `/public`:**
   ```bash
   php -S 127.0.0.1:8000 -t public
   ```

4. **Open the app:**
   - Visit http://127.0.0.1:8000/install
   - Create the first admin (your email + password). The page locks itself afterwards.
   - You're now logged in as admin. From the **Users** tab you can create regular users, who can then create wallets and you can credit them.

## Deploying to Hostinger shared hosting

> Tested mental model: Hostinger Single shared. No SSH, no Composer, no cron required for v1.

1. **Create a MySQL database** via hPanel → "Databases" → "MySQL Databases". Note the database name, user, password, and host (often `localhost` on Hostinger).

2. **Import the schema** via hPanel → "phpMyAdmin" → select your database → Import → upload `database/schema.sql` → Go.

3. **Upload the project files** via hPanel → "File Manager" or via FTP.
   - Upload everything to your account's `public_html/` directory (or a subfolder for a subdomain).
   - The intended layout is:
     ```
     public_html/
       ├── app/        (private code)
       ├── config/
       ├── database/
       ├── storage/
       ├── .env
       └── public/     ← document root should point here
     ```
   - **Best option:** set your domain's document root to `public_html/public/` via hPanel → "Domains" → "Manage" → change Public_html path. (This is the recommended setup.)
   - **If you cannot change the document root** on the Single plan: the root `.htaccess` already handles the fallback — it transparently rewrites all requests into `/public/`. Just upload the entire project to `public_html/` as-is.

4. **Create your `.env`** in the project root (next to `app/`). Copy `.env.example`, fill in DB credentials, set `APP_URL=https://yourdomain.com` and `APP_DEBUG=false`. For email verification later, fill in Hostinger SMTP settings (hPanel → "Email Accounts" gives you the server + credentials).

5. **Make `storage/logs/` writable.** Right-click in File Manager → Permissions → 0775 (or whatever Hostinger requires).

6. **Open `https://yourdomain.com/install`** in a browser, create the first admin, and you're live.

## Security defaults

- `password_hash()` with `PASSWORD_BCRYPT` (cost 12)
- PDO prepared statements throughout — no string concat in SQL
- CSRF token verified on every POST
- Session cookie: `HttpOnly`, `Secure` (when HTTPS), `SameSite=Lax`, ID regenerated on login
- Login brute-force throttle: 5 failed attempts per email+IP in 15 minutes
- All money math uses `DECIMAL(19,4)` in the DB and `bcmath` in PHP — never float
- Credit operations wrapped in DB transactions with `SELECT … FOR UPDATE` on the wallet row
- `app/`, `config/`, `storage/`, `database/` blocked from direct web access via `.htaccess`
- Avatar upload directory has PHP execution disabled
- Audit log records every admin write action (actor, IP, UA, payload)

## What's NOT in v1 (intentionally)

- User-to-user transfers
- Withdrawals
- Multi-currency (schema is ready though — `wallets.currency` column exists)
- 2FA
- KYC / identity verification
- Email verification on signup (only on email *change*)
- Statements, exports, reporting beyond the dashboard

These are the natural next steps when you're ready to extend.

## Common tasks

**Reset the install lock** (e.g. to recreate the first admin during development):
```sql
DELETE FROM app_meta WHERE meta_key = 'installed';
```

**Promote a user to admin via SQL** (if you ever lock yourself out):
```sql
UPDATE users SET role = 'admin' WHERE email = 'you@example.com';
```

**View the audit log:**
```sql
SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 50;
```

## Default routes

Public:
- `GET /install` — one-time admin setup
- `GET /login`, `POST /login`, `POST /logout`
- `GET /verify-email/{token}` — confirm email change

Admin (`/admin/*`):
- `/admin` — dashboard
- `/admin/users`, `/admin/users/new`, `/admin/users/{id}`, `/admin/users/{id}/edit`
- `/admin/wallets/{id}` (open any wallet, credit it)
- `/admin/transactions` — global log

User (`/app/*`):
- `/app` — dashboard
- `/app/wallets`, `/app/wallets/{id}`
- `/app/profile` — profile + password + email change + avatar
