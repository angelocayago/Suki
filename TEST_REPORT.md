# SUKI SHOP — Test Report

_Run on 2026-12-01 in a Linux sandbox (PHP 8.3.6, SQLite in-memory, Node 22). Nothing was run against the production Supabase database._

## 1. Summary

| Suite | Before (original ZIP code) | After |
|---|---|---|
| PHP (PHPUnit), with the required test environment | 1,392 tests · 1,326 pass · **66 fail** | 1,451 tests · 1,418 pass · **33 fail** |
| JavaScript (`node --test tests/JavaScript`) | 269 tests · all pass | 274 tests · **all pass** |
| New tests added | — | 59 PHP + 5 JS |
| Failures introduced by this work | — | **0** (every remaining failure also fails on the original code) |
| `php artisan route:cache` | **Crashed** (duplicate route names) | Works |
| Frontend build (`npm run build`) | Not verifiable here (see §4) | Not verifiable here (see §4) |

Run commands: `scripts/run-tests.ps1` (Windows) or `scripts/run-tests.sh`. Plain `php artisan test` reports about 100 extra failures because many suites require disposable temp-storage environment variables. Those are not app bugs.

## 2. Tests performed

### Authentication (`tests/Feature/Auth/AuthHardeningTest.php` + existing suites)
| Test | Expected | Actual | Result |
|---|---|---|---|
| Login page links to "Forgot password" | Link present | Present | PASS |
| Reset link for existing email (case/space-insensitive) | Reset notification sent | Sent | PASS |
| Unknown email | Same message as a known email, no mail sent | Identical, none sent | PASS |
| Suspended account requests reset | No mail | None | PASS |
| Valid token resets password; token reuse | New password works; second use rejected | As expected; login with new password succeeds | PASS |
| Invalid token / weak password | Rejected, password unchanged | Rejected | PASS |
| Reset on a pending (unapproved) seller | Login still blocked | Blocked | PASS |
| 6th rapid login attempt | HTTP 429 | 429 | PASS |
| Success flash shown on login page | Message visible | Visible | PASS |
| Role home routing (admin > logistics > rider > seller > buyer) | Correct dashboard per role | Correct | PASS |
| Pivot-only buyer recognised; role cache refresh | Recognised after cache clear | As expected | PASS |
| Google redirect with missing config | Clean error + log entry | As expected | PASS |
| Google state mismatch | Clear message; log has hosts, no secrets | As expected | PASS |
| Google "Cancel" | "Google sign-in was cancelled", Google not called | As expected | PASS |
| Existing suites: OTP verification, Google onboarding/linking, rider dual-channel OTP, buyer registration | Unchanged behaviour | All pass | PASS |

### Security / permissions
| Test | Expected | Actual | Result |
|---|---|---|---|
| 15 mutating routes with no route-level auth (admin approve/reject buyer, legacy checkout, seller store profile/promotions, buyer account/addresses) × guest | Refused, no DB writes | Refused, no writes | PASS (30 cases) |
| Same routes as wrong-role user (rider) | Refused, target unchanged | Refused | PASS |
| Seller category approve by seller / other seller / guest | 403 / 403 / redirect to login; request stays pending | As expected | PASS |
| Rider map for unassigned rider / buyer | 404 / 403 | As expected | PASS |
| Buyer tracking of another buyer's order | 404 | 404 (existing test) | PASS |
| Existing ownership suites (orders, returns, complaints, messages, waybills, COD remittance) | Pass | Pass | PASS |

### Buyer
| Test | Expected | Actual | Result |
|---|---|---|---|
| Address list / edit / set default / delete (web) | 200 / redirect | **Were HTTP 500**, now pass (71 tests) | FIXED |
| Address pin save; outside PH rejected; one coordinate only rejected; clearing pin | As specified | As specified | PASS |
| Order snapshot keeps delivery pin after address edit | Unchanged | Unchanged | PASS |
| Cart, COD checkout, cancellation, buy-again, returns/refunds, vouchers (existing suites) | Pass | Pass, except pre-existing items in §3 | PASS* |
| Wallet checkout refused (COD-only) | Refused | Refused (existing tests) | PASS |

### Seller
| Test | Expected | Actual | Result |
|---|---|---|---|
| Request 2nd main category → admin approves → can list in its subcategories; still one account | As specified | As specified | PASS |
| Pending request grants nothing | Not allowed | Not allowed | PASS |
| Reject requires reason; re-request allowed | As specified | As specified | PASS |
| Subcategory / already-approved / duplicate pending requests | Validation errors | Errors | PASS |
| Legacy pivot row without status | Grants nothing | Nothing | PASS |
| Admin assign primary + extras; removal → `revoked` | As specified | As specified | PASS |
| Max 5 main categories | Enforced (admin and seller) | Enforced | PASS |

### Rider / logistics / tracking
| Test | Expected | Actual | Result |
|---|---|---|---|
| GPS ping stored with accuracy/heading; near-duplicate within 10 s ignored; heading > 360 rejected | As specified | As specified | PASS |
| Ping history capped at 500 per shipment | 500 | 500 | PASS |
| Buyer map payload: destination, trail, heading; **no pickup location** | As specified | As specified | PASS |
| Fix older than 120 s reported as not live | `live=false` | false | PASS |
| Trail hidden after delivery | Empty | Empty | PASS |
| Rider map page/data for assigned rider | 200 with drop-off, pickup, "Start sharing" | As expected | PASS |
| JS: glide follows road only between two real fixes, never backwards, never off the path | As specified | As specified | PASS |
| JS: truck does not move without a new fix; badge says "Last seen 7 min ago" for stale fix | As specified | As specified | PASS |
| JS: without Leaflet shows text fallback, no invented positions | As specified | As specified | PASS |
| JS: rider share throttle (≥8 s and ≥15 m, 30 s heartbeat, drop accuracy > 100 m) | ≤ 7.5 posts/min | As specified | PASS |
| Existing logistics/rider suites (hub queue, assignment, pickup/delivery, proof, COD remittance, return pickups) | Pass | Pass | PASS |

### Admin
Existing admin suites (user/buyer/seller management, approvals, product moderation, complaints, compliance, reports, settings): pass, except pre-existing items in §3.

### Visual checks (headless Chrome, SQLite preview data)
| Page | Widths | Result |
|---|---|---|
| Login | 1280, 390 | PASS after fixes (Google button styling; "Back to SUKI SHOP" overlapped the heading on phones) |
| Forgot password | 1280 | PASS |
| Landing | 1280 | PASS |
| Seller → Store Categories | 1280 | PASS |
| Rider delivery map | 1280, 390 | PASS (layout). The map tiles themselves could not load in the sandbox (no internet), so the honest text fallback was shown. |
No JavaScript errors were reported on any of these pages.

## 3. Remaining failures (all pre-existing, not caused by this work)

| Suite (count) | Cause | Classification |
|---|---|---|
| SellerWalletPageTest (9), SellerProfilesTest (3), BuyerShopVouchersTest (2), PhaseTwoSellerFulfillmentTest (1) | Assert exact markup or navigation that the Nov 20 redesign commits changed; some use hand-built test schemas missing newer tables (e.g. `vouchers`) | Stale tests after redesign |
| PhaseThreeProductModerationTest (5), PhaseTwoASellerProductEnforcementTest (1) | Fixtures create products in a bare root category or without an image; current rules require a subcategory and a stored image before approval | Stale fixtures |
| BuyerProductDetailsWishlistTest (4), BuyerActionFeedbackTest (3), MergeBuyerApiIntegrationTest (1) | Fixture products are hidden by current catalog visibility rules (404 / "no longer available") | Stale fixtures (needs a team decision) |
| PhaseOneVariantCartContractTest (1), BuyerSelectiveCheckoutTest (1) | Wishlist ↔ cart row transfer leaves the cart row | **Possible real bug**: needs the cart owner to confirm the intended behaviour |
| SellerInventoryFunctionsTest (1) | Storefront presenter returns no row for the fixture | Needs investigation |
| SellerReportsDashboardTest (1) | Microsecond boundary (`23:59:59.999999`) compared as text in SQLite. Postgres stores whole seconds, so the scenario differs there | Test-database specific |


## 3b. Found during the on-laptop run

| Issue | Fix |
|---|---|
| Registering the new login rate limiters in `AppServiceProvider::boot()` resolved the cache store, which with `CACHE_STORE=database` opened a DB connection on every boot. `php artisan key:generate` failed on a fresh install, and `package:discover` during the Render Docker build could have failed without database access. | Limiters are now registered lazily (`afterResolving`). Verified: `key:generate` works with no database, and `package:discover` exits 0 with an unreachable Postgres host. Auth tests still pass. |

## 4. Not verified here (and why)

| Item | Reason | How to verify |
|---|---|---|
| `npm run build` | **Verified afterwards on the owner's Windows laptop: build succeeded (Vite, 29.7 s).** | — |
| Real email delivery (Brevo) | No SMTP credentials used; tests use a fake mailer | Register a test buyer, then check Brevo → Transactional → Logs |
| Real Google OAuth | Needs your Google Cloud client | Follow README "Google sign-in", then try both intents |
| Migrations on Supabase Postgres | **Applied 2026-12-01** with `php artisan migrate --force`. **Verified 2026-12-02 with `php artisan migrate:status`** (read-only): every migration shows Ran, including both `2026_12_01_*` migrations; none Pending | Click through seller categories and the rider/buyer maps on the live site |
| Map tiles, routing, phone GPS | Sandbox has no internet or GPS | Open `/rider/shipments/{id}/map` on a phone and tap **Start sharing**; watch the buyer tracking page |
| `scripts/run-tests.ps1` | No PowerShell in the sandbox (the bash version was run) | Run it once on Windows |
| Logistics/admin/buyer dashboards after the typography change | Only the pages above were screenshotted | Click through each portal after `npm run build` |

**This project is not "100% functional".** The core flows pass automated tests, but the items in §3 and §4 still need your confirmation.
