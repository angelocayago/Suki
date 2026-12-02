# SUKI SHOP

A Philippine multi-vendor marketplace with **Cash on Delivery** checkout, its own logistics network and rider app. One platform, six roles: **Buyer, Seller, Logistics (hub operator), Rider, Admin, Superadmin**.

- `PROJECT_AUDIT.md`: what was found and what changed
- `TEST_REPORT.md`: test results
- `API_DOCUMENTATION.md`: endpoints, permissions, order state machine

## Technology stack

| Layer | Technology |
|---|---|
| Backend | Laravel 12 (PHP 8.2+, Docker image PHP 8.3 + Apache) |
| Views | Blade, Alpine.js 3, Tailwind CSS 4 (via Vite 7), Lucide icons |
| Database | PostgreSQL on Supabase (direct connection from Laravel). SQLite for tests |
| Auth | Session login, Laravel Sanctum (mobile API), Laravel Socialite (Google), 6-digit email OTP, password reset |
| Mail | Any SMTP (configured for Brevo) |
| Maps | Leaflet 1.9.4 + OpenStreetMap tiles + OSRM routing (no API key needed) |
| Hosting | Render, Docker (`Dockerfile`, port 10000) |

## Run it locally (Windows / PowerShell)

Requirements: PHP 8.2+ with `pdo_pgsql`, `pdo_sqlite`, `gd`, `zip`, `intl`; Composer 2; Node 20+.

```powershell
# 1. Dependencies (node_modules and vendor are not in the ZIP)
composer install
npm install

# 2. Environment
Copy-Item .env.example .env
php artisan key:generate
#    Then edit .env. See "Environment configuration" below.

# 3. Database (local only). For a quick start use SQLite:
#    in .env set DB_CONNECTION=sqlite and remove DB_HOST/DB_PORT/DB_DATABASE/DB_USERNAME/DB_PASSWORD
New-Item -ItemType File database\database.sqlite -Force
php artisan migrate
php artisan db:seed                                   # roles + categories
php artisan db:seed --class=TestAccountsSeeder        # buyer@test.com / seller@test.com / logistics@test.com / rider@test.com, password "password"

# 4. Run
npm run build        # or: npm run dev (keep it running in a second terminal)
php artisan serve
```
Open http://127.0.0.1:8000.

> If pages show no styling, delete `public/hot` (left behind by an interrupted `npm run dev`) or start `npm run dev`.

## Environment configuration

Copy `.env.example`. **Never commit `.env`.** Production values go in Render → *Environment*.

| Variable | Notes |
|---|---|
| `APP_URL` | Exact public URL, e.g. `https://suki-shop.onrender.com` |
| `APP_ENV=production`, `APP_DEBUG=false` | On Render |
| `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE=require` | Supabase: *Project Settings → Database → Connection string*. The session pooler works with Laravel |
| `SESSION_SECURE_COOKIE=true` | On Render (HTTPS) |
| `MAIL_*` | See "Email" below |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | See "Google sign-in" below |
| `MAP_TILE_URL`, `MAP_ROUTING_URL`, `MAP_ROUTING_ENABLED` | Optional. Defaults work without a key |
| `SMS_DRIVER=http`, `SMS_API_URL`, `SMS_API_TOKEN` | Optional. Riders can verify by SMS. Buyers and sellers use email |

### Email (registration codes, password reset)
The code path works: a verification code is stored only after the SMTP server accepts the email. If emails don't arrive, the cause is configuration:

1. In Brevo, go to **Senders, Domains & Dedicated IPs** and verify the exact address in `MAIL_FROM_ADDRESS`. Brevo rejects or suppresses mail from unverified senders.
2. Prefer a sender on a domain you own, authenticated with Brevo's SPF and DKIM records. A `@gmail.com` "From" address sent through Brevo often fails DMARC alignment and lands in spam.
3. Set `MAIL_HOST=smtp-relay.brevo.com`, `MAIL_PORT=587`, `MAIL_USERNAME=<Brevo SMTP login>`, `MAIL_PASSWORD=<Brevo SMTP key>` (not your Brevo account password).
4. Check delivery in Brevo under **Transactional → Logs**. Failures are also logged as `Verification code delivery failed` / `Password reset email delivery failed` in `storage/logs/laravel.log`.
5. Local testing without SMTP: `MAIL_MAILER=log`. The code appears in the log file.

### Google sign-in
1. Google Cloud Console → **APIs & Services → Credentials → OAuth client (Web application)**.
2. **Authorized JavaScript origins:** `https://<your-render-domain>` (and `http://127.0.0.1:8000` for local).
3. **Authorized redirect URIs:** `https://<your-render-domain>/auth/google/callback`. This must match `GOOGLE_REDIRECT_URI` exactly (scheme, host, no trailing slash).
4. OAuth consent screen: while in *Testing*, only listed test users can sign in. Publish it, or add your testers.
5. Start sign-in on the same host as `APP_URL`. Starting on another host loses the session cookie, which the app now logs as `Google OAuth state mismatch`. Token errors (`invalid_client`, `redirect_uri_mismatch`) are logged as `Google OAuth token exchange failed`.

Google accounts are linked only when Google reports the email as verified. They are not sent a second verification email.

### Maps
No setup is needed. Tiles come from OpenStreetMap and routes from the public OSRM demo server. Both are fine for a school project or demo, but they are not meant for heavy production traffic. For that, set `MAP_TILE_URL` to a provider you have an account with (for example MapTiler raster tiles: `https://api.maptiler.com/maps/streets-v2/{z}/{x}/{y}.png?key=YOUR_KEY`) and point `MAP_ROUTING_URL` at your own OSRM. If routing is unavailable, the map shows a clearly labelled straight-line guide.

## Database and migrations (production safety)

**Render does not run migrations.** The Docker `CMD` only starts Apache. This release adds two migrations. Both are **additive only**: new nullable columns and one new table, with nothing dropped or rewritten.

| Migration | Adds |
|---|---|
| `2026_12_01_000001_add_approval_state_to_category_seller_table` | approval columns on `category_seller` (multi-category sellers) |
| `2026_12_01_000002_add_delivery_tracking_coordinates` | pins on `addresses`, delivery pin snapshot on `orders`, table `shipment_location_pings` |

**Status: applied to production.** The pending migrations, including both `2026_12_01_*` migrations above, were applied to Supabase with `php artisan migrate --force` on 2026-12-01. As of 2026-12-02, `php artisan migrate:status` shows every migration as Ran, with none Pending. Multi-category sellers and delivery-map pins are now live.

The code also works on a database without these migrations: the features stay off until the schema exists, then switch on within 5 minutes (or right away after `php artisan cache:clear`).

For future migrations, use the same safe procedure (run from your PC, pointing `.env` at Supabase):
```powershell
# 1. Back up first: Supabase Dashboard → Database → Backups, or:
#    pg_dump "<Supabase connection string>" -Fc -f suki-backup-YYYYMMDD.dump
php artisan migrate:status          # confirm only the two 2026_12_01_* migrations are Pending
php artisan migrate --pretend       # review the SQL
php artisan migrate --force         # apply
```
Never run `migrate:fresh`, `db:wipe`, or `migrate:rollback` against production.

## Testing

```powershell
npm run build                                # required once: views under test need public/build/manifest.json
.\scripts\run-tests.ps1                      # full PHP suite (sets up the temp dirs the tests need)
.\scripts\run-tests.ps1 --filter AuthHardeningTest
node --test "tests/JavaScript/*.test.cjs"    # JavaScript tests (Node 22+ needs the file pattern)
```
On macOS/Linux use `scripts/run-tests.sh`. Plain `php artisan test` reports about 100 false failures because many suites require disposable storage directories. Use the script.

## Deploying to Render

The existing setup is unchanged: Render builds the `Dockerfile` (Node stage runs `npm ci && npm run build`, then PHP 8.3 + Apache on port 10000).

1. Review the changes, then commit them yourself, staging exact paths (see `CHANGED_FILES.txt`).
2. Add or verify the environment variables above in Render.
3. Push to the branch Render deploys. Then, if you want the new features, apply the migrations as described above.
4. Optional: `php artisan route:cache` now works (it used to fail because of duplicate route names).

## Project structure (main parts)

```
app/Http/Controllers/{Admin,Auth,Buyer,Seller,Logistics,Rider,Api,Messaging}
app/Services          business logic (checkout, order workflow, returns, wallet, tracking…)
app/Support           presenters and helpers (RoleHome, DeliveryMapPresenter, SchemaFlags…)
routes/web.php        web routes (large; mostly closures)
routes/api_v1.php     mobile buyer API (names prefixed api.v1.)
resources/views       Blade views per role
public/css/suki-system.css, public/js/suki-delivery-map.js   shared UI layer and delivery map (served directly, no build step)
tests/Feature, tests/JavaScript
```
