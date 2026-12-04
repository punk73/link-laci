# LinkLaci

A personal library of Shopee Indonesia affiliate links. Paste links, find them fast, copy or share them in one tap.
Mobile-first, UI in Bahasa Indonesia.

**Stack:** Laravel 13 (PHP 8.3+), Vue 3 + Inertia 3, Tailwind CSS 4, PostgreSQL in production (SQLite locally).
Laravel 11 from the original brief is out of security support, so the app runs on Laravel 13.

## Run locally

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
composer run dev        # or: php artisan serve + npm run dev
```

Open http://localhost:8000 and tap **Coba dulu tanpa login**.

Tests (SQLite in memory):

```bash
php artisan test
```

Composer is pinned to `platform.php = 8.3.0`, so the lock file stays installable on the PHP 8.3 Docker image even
when you develop on PHP 8.4.

## Deploy to Render (free tier)

1. Create a free PostgreSQL database on **Neon** or **Supabase** (not Render's free Postgres, which expires after 30
   days). Copy a *direct* or *session-mode* connection string with `sslmode=require`; transaction poolers break
   prepared statements.
2. Push this repo to GitHub and create a **Blueprint** in Render from `render.yaml` (web service, Singapore, Docker).
3. Fill in the env vars Render asks for:
   - `APP_KEY`: output of `php artisan key:generate --show`
   - `APP_URL`: `https://<app>.onrender.com`
   - `DATABASE_URL`: the Neon/Supabase URL
   - `CRON_SECRET` is generated for you.
4. Deploy. The container caches config and runs `php artisan migrate --force` on every start.

### Maintenance cron

Render's free tier has no workers or scheduler. Point a free external cron (e.g. cron-job.org) at:

```
POST https://<app>.onrender.com/internal/maintenance
Header: X-Cron-Secret: <CRON_SECRET>
```

once a day. It empties the 30-day trash, deletes guest accounts idle for 180 days with no products, and prunes old
sessions and device tokens. Without the right header it answers 404.

## How guest mode works

- "Coba dulu tanpa login" creates a guest user and a random 256-bit device token. The browser gets it as an httpOnly,
  Secure, SameSite=Lax cookie (2 years) and a copy in localStorage; the database stores only its SHA-256 hash.
- Every request resolves the user: session → device-token cookie. If the cookie is gone but localStorage still has the
  token, the welcome screen restores the session silently.
- Every product, collection and tag belongs to a user. A global scope filters all queries to the signed-in user (and
  returns nothing for an HTTP request without one), and policies check ownership again.

## Project map

| Area | Files |
| --- | --- |
| Device tokens, user resolution | `app/Services/DeviceTokens.php`, `app/Http/Middleware/ResolveDeviceUser.php`, `app/Http/Controllers/AuthController.php` |
| Per-user isolation | `app/Models/Concerns/BelongsToUser.php`, `app/Policies/ProductPolicy.php` |
| Shopee URL rules, link extraction from messy text | `app/Support/ShopeeLink.php` |
| Bulk paste: preview, duplicate checks, save | `app/Services/LinkBatch.php`, `app/Http/Controllers/LinkBatchController.php` |
| Search, tabs, sort | `app/Services/ProductSearch.php` (pg_trgm on Postgres, LIKE fallback on SQLite) |
| Screens | `resources/js/Pages/` (`Welcome`, `Library`, `Products/Paste`, `Products/Show`, `Trash`, `Settings`, `Legal/*`) |
| Deploy | `Dockerfile`, `docker/`, `render.yaml` |
