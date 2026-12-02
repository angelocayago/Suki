# SUKI SHOP — Project Audit

_Audit date: 2026-12-01. Status: **audit complete, fixes applied** (see §6). Nothing pushed, deployed, or run against production._

## 0. Source of truth & safety

| Item | Finding |
|---|---|
| Original ZIP | `Suki-group-work (7).zip` — kept unmodified as a backup; all work is on a separate extracted copy. |
| Branch in ZIP | `integration/skeleton-remote-20261112` |
| vs `origin/skeleton` (fetched live 2026-12-01) | `origin/skeleton` = `72354d0` (2026-11-16). It is **fully contained** in the ZIP's HEAD. No teammate commits on `skeleton` are missing from the ZIP. |
| Unpushed local work in ZIP | **7 commits** (2026-11-16 → 11-20): wallet-flow merge, seller-first return/refund, policy pages, buyer return/wallet/voucher redesign, rider/COD-remittance crash fixes. These exist only in the ZIP. |
| Other remote branches | `main` (contained). `group-work`, `integrate-suki-main` are older divergent lines. `suki-mobile` is a separate Flutter app (not part of the web app). |
| Untracked folder `Suki-seller-registration/` | A stale **git worktree** of an older version (broken Windows worktree pointer). Not used by the app. Excluded from delivery. |
| `public/hot` | Present in ZIP (points to `http://[::1]:5173`). Git-ignored, so Render never gets it, but a local copy with this file renders pages without CSS unless `npm run dev` is running. Excluded from delivery. |
| Secrets | `.env` and `.env.backup` contain real credentials (Supabase DB, Brevo SMTP, Google OAuth). Both git-ignored. **Not read into reports, not included in delivery.** |

## 1. Technology stack (verified from source)

- **Backend:** Laravel 12 (PHP ^8.2; Docker image uses PHP 8.3 + Apache), Blade server-rendered views.
- **Auth:** Session auth (web) + Laravel Sanctum (mobile/API `api/v1`), Laravel Socialite (Google OAuth). Custom 6-digit OTP verification (email; SMS optional) — not Laravel's link-based `MustVerifyEmail`.
- **Frontend:** Blade + Alpine.js 3 + Tailwind CSS v4 (via `@tailwindcss/vite`) + Vite 7. Font: Poppins. No icon library (inline SVGs + some text glyphs).
- **Database:** PostgreSQL on Supabase (`pdo_pgsql`). Accessed **directly by Laravel**; Supabase Auth, Realtime and RLS are **not used** by the app. 115 migrations, ~93 tables.
- **Maps:** MapLibre GL 4.7 from unpkg CDN + MapTiler style (`MAPTILER_STYLE_URL`), buyer tracking page only. Rider shares GPS via `navigator.geolocation.watchPosition`; last ping stored on `shipments.current_latitude/longitude`.
- **Mail:** SMTP via Brevo (`smtp-relay.brevo.com`). Sent **synchronously** (not queued).
- **Other:** endroid/qr-code, picqer barcode (waybills), S3-compatible storage option, HTTP SMS driver (optional).
- **Deployment:** Render, **Docker** (`Dockerfile`: Node build stage → php:8.3-apache, port 10000). No `render.yaml`. **Container CMD does not run migrations** — schema changes must be applied separately.
- **Tests:** PHPUnit 11, SQLite in-memory. 155 test files, **1,392 tests**.

## 2. Inventory (summary)

- **Routes:** 506 total (admin 86, superadmin 74, seller 68, logistics 65, rider 45, api 46, buyer/cart/orders/account ~60). `routes/web.php` is **5,770 lines**, mostly closures.
- **Roles:** `buyer`, `seller`, `logistics` (logistics provider / hub operator), `rider`, `admin`, `superadmin`.
- **Models:** 70. **Services:** 53. **Controllers:** ~77. **Blade views:** 271.
- **Order lifecycle:** `App\Enums\OrderStatus` — PLACED → CONFIRMED → PREPARING → READY_FOR_PICKUP → PICKED_UP → AT_SORTING_CENTER → SORTED → IN_TRANSIT_TO_HUB → AT_DESTINATION_HUB → ASSIGNED_TO_RIDER → OUT_FOR_DELIVERY → DELIVERED → COMPLETED, plus DELIVERY_FAILED and RTS_* (return-to-sender). Enforced in `OrderWorkflowService`.
- **Checkout:** COD-only is enforced server-side in `CheckoutService` (wallet is rejected with a message). ✅ matches requirement.

## 3. Test baseline (actually executed)

| Run | Result |
|---|---|
| Plain `phpunit` | 1,392 tests — 154 failures, 9 errors. ~97 of these are **not app bugs**: suites require disposable `/tmp` storage env vars that weren't set. |
| With the required isolated-storage env (`scripts/run-tests.sh`) | **1,326 pass / 66 fail** (57 failures, 9 errors). |
| Frontend build (`npm run build`) | **Not verifiable in this sandbox**: `node_modules` in the ZIP was installed on Windows (Windows-only rollup/tailwind native binaries) and the npm registry is unreachable here. Must be verified on your machine or by Render's Docker build. |

## 4. Findings

### 4.1 Broken (confirmed by tests)

| # | Area | Problem | Evidence |
|---|---|---|---|
| B1 | **Buyer addresses** | List, edit, set-default and delete addresses return **HTTP 500**. `web.php` closures call `AccountController` methods without the `BuyerAddressService` argument added in commit `cdb2267`. Regression exists in the ZIP/integration branch, **not** on deployed `skeleton`. | `ArgumentCountError` / `TypeError` in 8 tests |
| B2 | Seller product category | Product creation tests rejected with "selected category is outside your assigned category" (5 tests) — category tree authority vs. seeder data. Needs investigation. | PhaseThreeProductModerationTest |
| B3 | Buy-again / cart / wishlist | Several cart/wishlist contract tests fail (exact-variant transfer, quantity feedback text). | ~10 tests |
| B4 | Seller wallet / inbox / profile pages | Expected markup not found after redesign commits (likely stale tests or removed elements). | ~16 tests |
| B5 | Seller reports | Manila day-boundary revenue off by half (8000 vs 16000). | SellerReportsDashboardTest |
| B6 | Product detail / API | Some product slugs return 404 in tests. | 6 tests |
| B7 | Landing `/` test | `ExampleTest` hits DB without migrating (test bug). | 1 test |
| B8 | Message photo uploads | 14 tests depend on PHP `upload_max_filesize` of the runtime (environment-specific). | MessageAttachmentsTest |

### 4.2 Authentication

| # | Finding | Severity |
|---|---|---|
| A1 | **Google OAuth code is structurally sound**: requires Google's `email_verified`, links by provider id, blocks linking to a different identity, blocks riders/suspended users, respects buyer/seller/logistics intent, regenerates session, trusts Render proxy (`trustProxies('*')`), session cookie `SameSite=Lax`. | OK |
| A2 | Google callback **swallows the exception** (`catch (Throwable)`) without logging, so state mismatch / bad client secret / redirect-URI mismatch are invisible. This is why the failure can't be diagnosed. | High (diagnosability) |
| A3 | `GOOGLE_REDIRECT_URI` in local `.env` is `http://127.0.0.1:8000/auth/google/callback`. On Render it must be `https://<your-render-domain>/auth/google/callback` **and** be listed in Google Cloud Console → Authorized redirect URIs. Cannot verify the Render/Google Console values from here. | Config — needs you |
| A4 | Google-linked **admin** would be redirected to the logistics dashboard (fallback branch in redirect). | Low |
| A5 | **Registration email:** code path is correct (email-only OTP for buyer/seller/logistics; code is stored only after the mail transport accepts it). Delivery depends entirely on SMTP config. Sender is a `@gmail.com` address sent through Brevo: Brevo requires that sender to be verified in the Brevo account, and mail "from gmail.com" sent by a third party commonly lands in spam. Most likely real cause of "registration emails not arriving". | Config — needs you |
| A6 | `AccountVerificationService::sendUnified()` (email **and** SMS) is dead code; if it were used, the unset `SMS_DRIVER` would make every send fail. | Cleanup |
| A7 | **No "forgot password" / password-reset flow exists** (route list has only logged-in password change for buyer and seller). Users who forget their password are locked out. | High — missing feature |
| A8 | `User::hasRole()` runs two `Schema::hasTable()` calls + a query **on every miss**; on Supabase this adds network round-trips to almost every request. | Performance |

### 4.3 Roles & permissions

- Two role systems coexist: legacy `users.role` column **and** `roles`/`role_user` pivot. `hasRole()` checks both. Works, but confusing; a user's "primary" role is ambiguous.
- Admin vs superadmin: `/admin/*` and `/superadmin/*` both exist (86 + 74 routes).
- 39 mutating routes have no route-level auth middleware. **Probed with a new security test (30 cases): all refuse guests and wrong-role users with no data writes** — protection lives inside closures. Safe today, fragile to maintain.
- Supabase RLS: not applicable to the current architecture (the app connects as a single DB user, so RLS would not see app users). Authorization is enforced in Laravel. Enabling RLS with no policies on the Supabase API would be a hardening step for the **PostgREST** surface only.

### 4.4 Seller ↔ category model

- One `sellers` row per user with a **single root `category_id`**; products may only use descendants of that root (`SellerCategoryService`). A legacy `category_seller` pivot exists but is "intentionally not an authority".
- Consequence: a seller selling in two root categories (e.g. Electronics + Fashion) would need a second account. This is the "fragmentation" you described. Fix needs your decision (see plan).

### 4.5 Rider / map

- Rider shares GPS from the deliveries page; **no map on the rider side**.
- Buyer tracking shows a MapLibre map with the last rider point (requires `MAPTILER_STYLE_URL`).
- **No coordinates are stored for buyer addresses, sellers or hubs** — so a route line or "truck along the route" is impossible without first capturing destination coordinates.
- Only the latest point is stored (no ping history), so there's no trail.

### 4.6 UI/UX

- Poppins everywhere; Tailwind v4 tokens partly defined. No icon library; inline SVG of mixed styles. Very large closure-rendered views. Recent commits already introduced shared buyer UI components.

## 5. Implementation plan (priority order)

1. **Fix confirmed breakages** (B1 first), triage all 66 failing tests into real bug vs stale test, fix real bugs.
2. **Auth hardening:** log OAuth failures with reason, admin redirect, role lookup caching, password reset (if missing), clear `.env.example` + SMTP/Google setup guide.
3. **Roles:** single helper for "primary role → dashboard", keep both storage systems (no destructive change), add security regression tests per role.
4. **Seller categories:** per your decision.
5. **Rider map:** additive migration (address coordinates + location ping history), rider map page, route line, truck marker animated between real pings, honest "no live GPS" state.
6. **Design system + key page redesigns** (tokens, typography, icon component, motion with `prefers-reduced-motion`).
7. Tests, docs (`README`, `TEST_REPORT`, `API_DOCUMENTATION`), clean ZIP.

## 6. What was corrected / added

| # | Finding | Change | Verified by |
|---|---|---|---|
| B1 | Buyer address pages HTTP 500 | `web.php` closures replaced by controller routes with `auth`+`role:buyer` middleware; dead placeholder code ("Juan Dela Cruz" session data) removed | 71 address tests |
| A2 | Google OAuth failures invisible | Callback logs state mismatch (hosts only), token-exchange errors (class + message, no secrets), "Cancel", and missing config | AuthHardeningTest |
| A4 | Google-linked admin sent to logistics | New `App\Support\RoleHome` decides every portal redirect | AuthHardeningTest |
| A7 | No forgot-password flow | `/forgot-password` → email link → `/reset-password`; no account enumeration; throttled; 60-min single-use token; does not bypass verification/approval | 6 tests |
| new | Web/admin login had no brute-force limit | `throttle:web-login` (5/min per account+IP, 30/min per IP) | test |
| new | Login page never displayed success messages (e.g. "account verified") | Success banner added | test + screenshot |
| new | Buyer login branch used only legacy `users.role`, so pivot-only buyers fell through | Uses `isBuyer()` | test |
| A8 | `hasRole()` did 2 schema queries + 1 query per check | Role names loaded once per user instance; table-existence check cached (`SchemaFlags`) | full suite |
| new | Duplicate route names (web vs `api/v1`) crashed `php artisan route:cache` | API names prefixed `api.v1.` (URLs unchanged) | test |
| 4.4 | Seller locked to one root category (needed extra accounts) | One account, up to 5 admin-approved main categories; seller request page; admin approve/decline/assign; legacy pivot rows still grant nothing | 7 tests |
| 4.5 | No rider map; no destination coordinates; only last point stored | Additive migration (address pins, order pin snapshot, ping history); rider map page with Start/Stop sharing, Call, Navigate; buyer map with route, trail and truck animated only between real GPS fixes; honest "Last seen" state; text fallback | 7 PHP + 5 JS tests |
| new | Rider page asked for GPS on page load and posted every GPS event (could exceed the 30/min limit) | Sharing starts on an explicit tap; client throttle; low-accuracy fixes dropped | JS tests |
| new | Map CSS initially duplicated the existing `.suki-btn` (caught during review) | Reused existing button variants | screenshots |
| UI | Body copy in Poppins (wide, tiring at small sizes); landing page in Inter/Georgia, off-brand | Source Sans 3 body + Poppins headings across all layouts; shared `public/css/suki-system.css` (focus ring, reduced motion, one page entrance, flash animation, skeleton loader, money accent) | screenshots |
| UI | Google button was a plain "G" text link; "Back to SUKI SHOP" overlapped the heading on phones | Branded button; mobile spacing fixed | screenshots |
| tests | ~100 tests failed without undocumented temp-dir env vars; several stale assertions | `scripts/run-tests.{sh,ps1}`; 4 stale tests updated with reasons | §TEST_REPORT |

## 7. Still requires you

1. **Brevo:** verify the sender address (ideally your own domain with SPF/DKIM). This is the most likely cause of missing registration emails.
2. **Google Cloud:** redirect URI `https://<render-domain>/auth/google/callback`, matching `GOOGLE_REDIRECT_URI` exactly; consent screen published or testers added.
3. ~~**Supabase:** back up, then `php artisan migrate` for the two additive migrations, which turns on multi-category and map features.~~ **Done:** applied to Supabase with `php artisan migrate --force` on 2026-12-01. As of 2026-12-02, `php artisan migrate:status` shows every migration as Ran, including both `2026_12_01_*` migrations. Multi-category sellers and delivery-map pins are live in production.
4. **Render env:** `SESSION_SECURE_COOKIE=true`, `APP_URL`, `DB_SSLMODE=require`; optional `MAP_*`.
5. Run `npm install && npm run build` locally and click through each portal.
6. Decide the 2 cart/wishlist behaviours listed in TEST_REPORT §3.

## 8. Recommendations (not done, to avoid breaking working code)

- `routes/web.php` (5,600+ lines of closures) should move gradually into controllers with route-level middleware. Today, protection inside closures was proven by tests but is easy to break.
- Pin `lucide@latest` (CDN) to a fixed version. An unpinned CDN can change icons or break without notice.
- Consolidate the dual role storage (`users.role` + `role_user`) once the team agrees on a migration plan.
- Supabase RLS: the app connects as one DB user, so RLS cannot protect app users. Consider enabling RLS with no policies on public tables to close the auto-generated REST API, after confirming nothing uses it.
- Teammate redesign tests (§3) should be updated by their authors.
- The untracked `Suki-seller-registration/` folder is a broken git worktree of an older version. It was excluded from the delivery.

## 9. Merge of the two team lines (laptop `805a8d6` + ZIP `9291520`)

Both lines branched from `94314f4`. The laptop line had 15 commits by dimmlz (Nov 16–17: rider mobile API, policy acceptance recording, product-media fixes, address fix, waybill A4). The ZIP line had 5 commits by lancedimaya (Nov 20: seller-first returns, policies, redesigns). Neither is on GitHub `skeleton` (`72354d0`).

| Conflict | Resolution |
|---|---|
| `CodRemittanceService::reviewRider`: laptop stored `ACCEPTED/REJECTED`, ZIP allowed only `VERIFIED/DISCREPANCY` | **Both vocabularies accepted, always stored as `VERIFIED`/`DISCREPANCY`**, because `CustodySourceService` only merges `VERIFIED` rider receipts. The tests on both sides were updated to this rule. **Team: please confirm.** |
| `return-refunds.waybill` URI (`/return-waybill` vs `/pickup-label`) | `/pickup-label` (asserted by tests) |
| Buyer return waybill view | ZIP redesign kept, plus the laptop's "Return hub" field |
| Seller/logistics/rider registration consent text | ZIP wording (matches the new policy pages) |
| Registration controllers + rider application | Kept both: laptop's `PolicyAcceptanceService::recordRegistration()` and Claude's role-cache refresh |
| Buyer address routes (both lines fixed the 500 differently) | Claude's controller routes with `auth`+`role:buyer` middleware |
| ReturnRefundService, rider deliveries | Whitespace only |
