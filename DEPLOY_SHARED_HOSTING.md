# Deploying the Kidspare API on shared hosting (cPanel)

This guide puts the Laravel API on **`https://api.kidspare.shop`** and keeps the Nuxt storefront on
**`https://kidspare.shop`**. It is written for a typical cPanel shared host (File Manager, MySQL Databases,
MultiPHP Manager, AutoSSL, and ideally **Terminal / SSH**).

```
kidspare.shop        →  /home/kidspare/public_html                  (Nuxt static build: index.html, _nuxt/…)
api.kidspare.shop    →  /home/kidspare/kidspare-api/public     (Laravel's public/ folder ONLY)
                        /home/kidspare/kidspare-api/           (rest of the Laravel app — NOT web-accessible)
```

> Best: point the subdomain at `kidspare-api/public`, so only `public/` is web-accessible.
> If your host forces the document root to `kidspare-api`, the project's root `.htaccess` blocks `.env`,
> `vendor/`, `storage/` etc. and routes everything into `public/` — check it with test 5 in §10.

---

## Quick deploy (release zip + script)

The project ships with everything needed for `/home/kidspare/kidspare-api`:

| File | Purpose |
|---|---|
| `kidspare-api-release.zip` (built next to the project folder) | the app **with `vendor/` already installed** (no dev packages, no `.env`, no local uploads) |
| `.env.production.example` | production settings for kidspare.shop / api.kidspare.shop — copy to `.env` |
| `deploy.sh` | installs / updates: checks PHP 8.3, permissions, app key, migrations, caches |
| `.htaccess` (project root) | makes the API safe even if the subdomain points at `kidspare-api` instead of `kidspare-api/public` |

1. cPanel → **Domains**: `api.kidspare.shop` → document root `kidspare-api/public` (preferred) or `kidspare-api`.
2. cPanel → **MultiPHP Manager**: PHP **8.3** for `api.kidspare.shop`.
3. cPanel → **MySQL Database Wizard**: create the database + user (§5).
4. File Manager → upload `kidspare-api-release.zip` into `/home/kidspare/kidspare-api/` → **Extract**.
   *Updating?* Extracting over the old files keeps your `.env`, `storage/` and `public/images/` (the zip contains none of them).
5. Terminal:

   ```bash
   cd ~/kidspare-api
   cp -n .env.production.example .env     # first install only
   nano .env                              # fill in every CHANGE_ME (DB, mail, admin password)
   bash deploy.sh --seed                  # first install (creates the admin)
   # later updates:  bash deploy.sh
   ```

   If `php -v` shows < 8.3: `PHP=/opt/cpanel/ea-php83/root/usr/bin/php bash deploy.sh --seed`
6. Run **AutoSSL** for `api.kidspare.shop` (§8) and test (§10).

The rest of this guide explains each step in detail.

---

## 0. Before you start (on your PC)

1. **Make sure the code is clean.** A previous merge left conflict markers in some files (that is what caused
   `Parse error: syntax error, unexpected token "<<"`). From the project folder run:

   ```powershell
   git grep -n -E "^(<<<<<<<|=======|>>>>>>>)( |$)"
   ```

   It must print nothing (it currently still finds `.gitignore`: delete the `<<<<<<<`, `=======`, `>>>>>>>`
   lines and keep one copy of `public/images/*` and `!public/images/.gitkeep`).

2. **Run the tests** — everything must pass before you upload:

   ```powershell
   php artisan test
   ```

3. Commit and push (if you deploy with Git), or keep the folder ready to zip (if you upload files).

---

## 1. Requirements on the server

| Item | Needed |
|---|---|
| PHP | **8.3 or newer** (Laravel 13 refuses to run on 8.2 — this is the most common cause of a blank 500 error) |
| PHP extensions | `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `bcmath`, `ctype`, `tokenizer`, `xml`, `curl`, `zip` |
| Database | MySQL 8 or MariaDB 10.6+ |
| Composer | Usually available in Terminal as `composer` (if not, see §4 Option B) |
| Access | cPanel; **Terminal or SSH strongly recommended** |

---

## 2. Create the subdomain with the right document root

cPanel → **Domains** (or *Subdomains*) → **Create A New Domain**

| Field | Value |
|---|---|
| Domain | `api.kidspare.shop` |
| Share document root with kidspare.shop | **untick** |
| Document Root | `kidspare-api/public` |

If the subdomain already exists with another document root, edit it (Domains → *Manage*) and change the
document root to `kidspare-api/public`.

> **If your host does not let you choose the document root:** keep the app in `/home/kidspare/kidspare-api`
> and copy the **contents** of its `public/` folder into the subdomain's folder. Then edit the copied
> `index.php` and change the two paths to point at the app, e.g.
> `__DIR__.'/../kidspare-api/vendor/autoload.php'` and `__DIR__.'/../kidspare-api/bootstrap/app.php'`.
> (Uploaded images will then live in the subdomain folder's `images/` directory.)

---

## 3. PHP version and settings

1. cPanel → **MultiPHP Manager** → tick `api.kidspare.shop` → set **PHP 8.3** (or 8.4) → *Apply*.
2. cPanel → **Select PHP Version** / *PHP Extensions* (CloudLinux hosts): make sure the extensions from §1 are ticked.
3. cPanel → **MultiPHP INI Editor** → `api.kidspare.shop`:

   | Setting | Value |
   |---|---|
   | `memory_limit` | `256M` |
   | `upload_max_filesize` | `20M` |
   | `post_max_size` | `25M` |
   | `max_execution_time` | `60` |

4. In Terminal check the CLI version too (it can differ from the website's):

   ```bash
   php -v
   ```

   If it shows 8.2 or lower, use the full path of the 8.3 binary in every command below, e.g.
   `/opt/cpanel/ea-php83/root/usr/bin/php artisan migrate --force` (cPanel) or
   `/opt/alt/php83/usr/bin/php` (CloudLinux). Ask your host if neither exists.

---

## 4. Upload the code

### Option A — Git + Composer on the server (recommended)

cPanel → **Git™ Version Control** → *Create* → **Clone a repository**

| Field | Value |
|---|---|
| Clone URL | your repository URL |
| Repository Path | `/home/kidspare/kidspare-api` |

(Or in Terminal: `git clone <repo-url> ~/kidspare-api` — the folder must be empty.)

Then install the PHP dependencies:

```bash
cd ~/kidspare-api
composer install --no-dev --optimize-autoloader
```

### Option B — upload a ZIP (no SSH/Composer on the server)

On your PC (with **PHP 8.3**, the same as the server):

```powershell
composer install --no-dev --optimize-autoloader
```

Zip the project **including `vendor/`** but **excluding** `.env`, `node_modules/`, `storage/logs/*.log`,
`tests/`, `.git/`. Upload the zip with cPanel **File Manager** into `/home/kidspare/kidspare-api/` and
*Extract* it there. Afterwards the folder must contain `app/`, `bootstrap/`, `public/`, `vendor/`, `artisan`, …
(not a nested `laravel-api-main/` folder — move the files up one level if needed).

---

## 5. Create the database

cPanel → **MySQL® Database Wizard**

1. Database name: e.g. `kidspare_db`
2. Database user: e.g. `kidspare_db` with a **strong generated password** (save it)
3. Privileges: **ALL PRIVILEGES**

Use these exact names (with the `kidspare_` prefix) in `.env`. `DB_HOST` is almost always `localhost`.

---

## 6. Configure `.env`

In File Manager open `/home/kidspare/kidspare-api/`, copy `.env.example` to `.env` and edit it
(File Manager → *Settings* → **Show Hidden Files** to see dot-files):

```dotenv
APP_NAME="Kidspare"
APP_ENV=production
APP_KEY=                      # generated in step 7
APP_DEBUG=false
APP_URL=https://api.kidspare.shop
FRONTEND_URL=https://kidspare.shop

# Browser origins allowed to call the API (storefront + www)
CORS_ALLOWED_ORIGINS=https://kidspare.shop,https://www.kidspare.shop
SANCTUM_STATEFUL_DOMAINS=kidspare.shop,www.kidspare.shop
SESSION_DOMAIN=.kidspare.shop
SESSION_SECURE_COOKIE=true

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=kidspare_db
DB_USERNAME=kidspare_db
DB_PASSWORD=your-strong-db-password

# Shared hosting usually has no Redis: file cache works fine for this app
CACHE_DRIVER=file
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
FILESYSTEM_DISK=local

MAIL_MAILER=smtp
MAIL_HOST=mail.kidspare.shop
MAIL_PORT=465
MAIL_USERNAME=no-reply@kidspare.shop
MAIL_PASSWORD=your-mail-password
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS="no-reply@kidspare.shop"
MAIL_FROM_NAME="${APP_NAME}"

# First admin account (created in step 7)
ADMIN_NAME=Admin
ADMIN_EMAIL=admin@kidspare.shop
ADMIN_PASSWORD=choose-a-long-password

# Google login (optional)
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=https://api.kidspare.shop/auth/google/callback
```

Notes:
- `APP_DEBUG` **must** be `false` in production (otherwise errors show your config to visitors).
- After the admin user is created you can delete `ADMIN_PASSWORD` from `.env`.
- Every time you change `.env` later, run `php artisan config:cache` again (step 7), or the change is ignored.

---

## 7. Finish the install (Terminal / SSH)

```bash
cd ~/kidspare-api

# app key (writes APP_KEY into .env)
php artisan key:generate --force

# folders Laravel and the image uploads write to
mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache public/images
chmod -R 775 storage bootstrap/cache public/images

# database tables
php artisan migrate --force

# admin account from ADMIN_EMAIL / ADMIN_PASSWORD
# (config:clear first so a stale config cache can't hide the .env values)
php artisan config:clear
php artisan db:seed --class=UserSeeder --force
# optional starter catalogue + delivery charges ("Dhaka", "Other Districts")
# php artisan db:seed --class=ProductSeeder --force

# speed: cache config and routes (re-run after every deploy / .env change)
php artisan config:cache
php artisan route:cache
```

**No Terminal at all?** Ask your host to enable Terminal/SSH (most do on request). As a last resort you can
run each command once through cPanel → **Cron Jobs** (set it to run every minute, wait a minute, check the
result, then **delete the cron job**), e.g.
`cd /home/kidspare/kidspare-api && /usr/local/bin/php artisan migrate --force >> storage/logs/deploy.log 2>&1`.
Do **not** add a web route that runs Artisan commands.

---

## 8. HTTPS

1. cPanel → **SSL/TLS Status** → select `api.kidspare.shop` (and `www.`/`kidspare.shop` for the storefront)
   → **Run AutoSSL**. Wait until it shows a valid certificate.
2. Force HTTPS for the API: open `public/.htaccess` and add these lines **right after** `RewriteEngine On`:

   ```apache
   # Force HTTPS
   RewriteCond %{HTTPS} !=on
   RewriteCond %{HTTP:X-Forwarded-Proto} !=https
   RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   ```

   Leave the existing *"Handle Authorization Header"* lines in place — the storefront logs in with Bearer
   tokens and they are needed for that.

---

## 9. Point the storefront at the API

In the Nuxt project (`kidspare_frontend`) set in `.env`:

```dotenv
NUXT_PUBLIC_API_URL=https://api.kidspare.shop/
```

Then build and upload the storefront as before (the API URL is baked in at build time):

```powershell
npm run generate
```

Upload the **contents** of `.output/public/` (plus the project's `.htaccess`) to `/home/kidspare/public_html/`.

If you use Google login, add `https://api.kidspare.shop/auth/google/callback` under
*Authorized redirect URIs* in Google Cloud Console → APIs & Services → Credentials.

---

## 10. Check that it works

```bash
# 1. API answers with JSON
curl -s https://api.kidspare.shop/api/categories | head -c 200

# 2. product search & filters
curl -s "https://api.kidspare.shop/api/products/search?per_page=2" | head -c 200
curl -s https://api.kidspare.shop/api/products/filters | head -c 200

# 3. CORS: must print "access-control-allow-origin: https://kidspare.shop"
curl -s -I -H "Origin: https://kidspare.shop" https://api.kidspare.shop/api/categories | grep -i access-control

# 4. admin login works
curl -s -X POST https://api.kidspare.shop/api/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"admin@kidspare.shop","password":"YOUR_ADMIN_PASSWORD"}' | head -c 200

# 5. the project root is NOT reachable (must be 404, never your .env)
curl -s -o /dev/null -w "%{http_code}\n" https://api.kidspare.shop/.env
```

Then on the website: open `https://kidspare.shop`, sign in, add a product to the cart, place a test order,
and open `https://kidspare.shop/admin` with the admin account.

---

## 11. Updating later

```bash
cd ~/kidspare-api
php artisan down                              # optional maintenance page
git pull                                      # or upload the new files (keep .env, storage/, public/images/)
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear                    # clears old config/route/view caches
php artisan config:cache
php artisan route:cache
php artisan up
```

When uploading files manually, **never overwrite** `.env`, `storage/` or `public/images/` (that is where
product, category and banner images live).

---

## 12. Backups

- cPanel → **Backup** (or *JetBackup*): schedule daily backups of the **database** and of
  `kidspare-api/public/images/`.
- Before every update: cPanel → **phpMyAdmin** → select the database → *Export* (SQL).

---

## 13. Troubleshooting

| Symptom | Fix |
|---|---|
| `Parse error: syntax error, unexpected token "<<"` | Leftover Git conflict markers. Run `grep -rn "<<<<<<<" app config routes database bootstrap` and remove them (§0). |
| Blank page / 500 right after upload | Check the PHP version (§3, must be ≥ 8.3) and read `storage/logs/laravel.log`. |
| `No application encryption key has been specified` | `php artisan key:generate --force` then `php artisan config:cache`. |
| `The stream or file ".../laravel.log" could not be opened` | `chmod -R 775 storage bootstrap/cache`. |
| `SQLSTATE[HY000] [1045] Access denied` | Wrong DB name/user/password — remember the `kidspare_` prefix; then `php artisan config:cache`. |
| Website says "Could not reach the server" / CORS error in browser console | `CORS_ALLOWED_ORIGINS` must contain the exact storefront URL (`https://kidspare.shop` and `https://www.kidspare.shop`); run `php artisan config:cache`. Also check the storefront was built with `NUXT_PUBLIC_API_URL=https://api.kidspare.shop/`. |
| Logged in but every request is `401 Unauthenticated` | The `Authorization` header is being stripped: keep the *Handle Authorization Header* lines in `public/.htaccess`. |
| `.env` changes have no effect | `php artisan config:cache` (config is cached). |
| Uploaded images give 404 | `public/images` must exist and be writable (`chmod 775 public/images`). |
| Image upload fails for big files | Raise `upload_max_filesize` / `post_max_size` (§3). |
| `Your requirements could not be resolved… php >=8.3` from Composer | The Terminal uses an older PHP — run Composer with the 8.3 binary: `/opt/cpanel/ea-php83/root/usr/bin/php $(which composer) install --no-dev -o`. |
| Changes to products don't show on the site for a minute | Expected: public catalogue responses are cached briefly by browsers (60–300 s). The server-side cache is cleared automatically on every change. |

---

## 14. Security checklist

- [ ] Document root is `kidspare-api/public` (and `https://api.kidspare.shop/.env` returns 404)
- [ ] `APP_ENV=production`, `APP_DEBUG=false`
- [ ] Strong `DB_PASSWORD` and admin password; `ADMIN_PASSWORD` removed from `.env` after seeding
- [ ] HTTPS certificate active and HTTPS forced
- [ ] `CORS_ALLOWED_ORIGINS` lists only your own domains
- [ ] Old helper scripts not uploaded (`deploy-oauth-fix.sh`, `Dockerfile`, `docker-compose.yml`, `tests/` are not needed on shared hosting)
- [ ] Daily backups of the database and `public/images/`
