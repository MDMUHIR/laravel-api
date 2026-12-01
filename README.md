<<<<<<< HEAD
# Kidspare e-store API (Laravel 13 + Sanctum)

REST API for a kids e-store: categories, products with multiple variants (attributes such as Color/Size, own SKU,
price, offer price, stock and images), cart, wishlist, coupons, delivery charges, orders, blogs and banners.
See `FRONTEND-API.md` for request/response shapes and `Complete e-Commerce Project.postman_collection.json` for a Postman collection.

## Local setup

```powershell
composer install
copy .env.example .env          # then set APP_ENV=local, APP_DEBUG=true and your DB_* values
php artisan key:generate
php artisan migrate --seed      # creates tables, demo catalogue, delivery charges, admin + demo customer
php artisan serve
```

Local seed logins (non-production only): `admin@kidspare.shop` / `admin12345`, `customer@example.com` / `customer12345`.
Set `ADMIN_EMAIL`, `ADMIN_PASSWORD` in `.env` to choose your own admin.

Run the tests (SQLite in memory, no MySQL needed): `php artisan test`

## Deploying

Requirements: PHP 8.3 with `pdo_mysql, mbstring, openssl, fileinfo, bcmath`, MySQL 8 / MariaDB 10.6+, a web server pointing at `public/`.

1. `composer install --no-dev --optimize-autoloader`
2. Copy `.env.example` to `.env` and fill in: `APP_URL`, `FRONTEND_URL`, `CORS_ALLOWED_ORIGINS`, `DB_*`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`
   (keep `APP_ENV=production`, `APP_DEBUG=false`).
3. `php artisan key:generate --force`
4. `php artisan migrate --force`
5. `php artisan db:seed --class=UserSeeder --force` (creates the admin; optional `--class=ProductSeeder` for a starter catalogue)
6. `php artisan config:cache && php artisan route:cache`
7. Make `storage/`, `bootstrap/cache/` and `public/images/` writable by the web user. Uploaded product images live in `public/images`,
   so back that folder up / mount it as a persistent volume.

Docker: `docker compose up -d --build` (set `DB_PASSWORD` and the other values in `.env` first). The site is served on port 8080;
put a TLS-terminating proxy in front of it. Migrations run automatically on container start.

## Behaviour worth knowing

- **Prices are always computed on the server.** Cart prices, coupon discounts and delivery charges sent by the client are ignored.
  Delivery charge = the delivery option named by `delivery_charge_id` (or the one matching the amount the shopper saw, or the cheapest
  active option the subtotal qualifies for, using `minimum_order`).
- Stock is reserved when an order is placed and returned automatically when it is cancelled/returned (customers can cancel while `pending`
  via `POST /api/orders/{id}/cancel`).
- Products that have been ordered are never hard-deleted (they are marked `discontinued`) so order history stays intact.
- Only `active` products are visible on the public endpoints; admins see everything on `GET /api/admin/products`.
- Errors return real HTTP codes (401/403/404/422/400) with `{ status:false, message, data }`.
- Coupons support `is_active`, `expires_at`, `usage_limit`, `min_order`.
- Public registration always creates `customer` accounts; admins are created via the seeder or `POST /api/admin/users/add`.

## High-traffic notes

- Public catalogue reads (`/products`, `/products/{slug}`, `/products/search`, `/categories`, `/banners`, `/delivery-charges`) are
  cached server-side (versioned cache, invalidated automatically when products/variants/categories/banners/delivery charges change or
  stock moves) and sent with `Cache-Control: public, max-age, stale-while-revalidate`, so browsers/CDN absorb most traffic.
- Use a shared cache driver in production (`CACHE_DRIVER=redis`); the default `file` driver works but is slower under load.
  Put Cloudflare (or any CDN) in front of the API to get the most from the cache headers.
- Delivery charge names are matched to the shipping district ("Dhaka", "Sylhet", ...) with an "Other Districts" fallback.
=======
# Zero Config e-Commerce API Boilerplate with Laravel
## Setup instructions
### Clone repository
```bash
git git@github.com:Mastering-Vue-js/complete-ecommerce-laravel.git
cd complete-ecommerce-laravel
```
### Install dependency
```bash
composer install
```
### Copy `.env.example` to `.env` file
```bash
cp .env.example .env
```
### Connect Database
- Create a database in your mysql. e.g. complete-ecommerce-laravel
- Place database credentials in you `.env` file
```env
DB_DATABASE=complete-ecommerce-laravel
DB_USERNAME=<DATABASE-USER> #this is database user name
DB_PASSWORD=<DATABASE-PASSWORD> #this is database password
```
### Run database migration
Clear database first if you already setup the project
```bash
php artisan db:wipe
```
```bash
php artisan migrate --seed
```
It will create default admin and customer users.
- Admin access: `admin@gmail.com`:`admin`
- Customer access: `customer@gmail.com`:`customer`
### Generate App key
```bash
php artisan key:generate
```
### Run Application
```bash
php artisan serve
```
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
