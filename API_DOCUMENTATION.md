# SUKI SHOP — API Documentation

SUKI SHOP is mostly a server-rendered Laravel app. It exposes two kinds of HTTP interface:

1. **JSON API for the mobile buyer app** — `/api/v1/*` (current) and `/api/*` (legacy, same controllers). Token auth with Laravel Sanctum.
2. **Web routes** — session (cookie) auth with CSRF, used by the Blade pages. Some return JSON for in-page updates (tracking, rider location, cart).

All money values ending in `_minor` are **centavos** (₱1.00 = `100`).
Checkout is **Cash on Delivery only**; `payment_method` other than `cod` is rejected.

---

## 1. Authentication

### 1.1 Mobile / API (Sanctum bearer token)

`POST /api/v1/login` — throttled 10/min per IP.

Request:
```json
{ "login": "buyer@example.com or 09171234567", "password": "secret" }
```
Responses:
| Status | Body |
|---|---|
| 200 | `{ "success": true, "token": "<plain text token>", "user": { ...profile } }` |
| 401 | `{ "success": false, "message": "The email/phone or password is incorrect." }` |
| 403 | Not a buyer, suspended, not approved, or email not verified |
| 422 | Validation errors |

Send the token on later calls: `Authorization: Bearer <token>`, `Accept: application/json`.

- `GET /api/v1/user` — current buyer profile.
- `POST /api/v1/logout` — revokes the current token.

Only **buyer** accounts can use the API (`EnsureBuyerApi` middleware). Seller, logistics, rider and admin work is web-only.

### 1.2 Web (session)

| Method | Path | Purpose | Notes |
|---|---|---|---|
| GET/POST | `/login` | Sign in (email or PH mobile) | **New:** throttled — 5/min per account+IP, 30/min per IP |
| POST | `/logout` | Sign out | |
| GET/POST | `/admin/login` | Admin sign in | **New:** same throttle |
| GET/POST | `/rider/login` | Rider sign in | throttled 10/min |
| GET | `/auth/google/redirect?intent=buyer\|seller\|logistics` | Start Google sign-in | Refuses cleanly (and logs) if Google env vars are missing |
| GET | `/auth/google/callback` | Google return URL | **New:** logs state mismatch / token errors; handles "Cancel" |
| GET/POST | `/verify-contact`, `/verify-contact/resend` | 6-digit email code (riders: email or SMS) | codes expire in 5 min, 5 attempts, 60 s resend cooldown |
| GET | `/forgot-password` | **New.** Request reset link | |
| POST | `/forgot-password` | **New.** `{ email }` → always the same message (no account enumeration) | throttled 3/min per email+IP, 20/h per IP |
| GET | `/reset-password/{token}?email=` | **New.** Reset form | link valid 60 min, single use |
| POST | `/reset-password` | **New.** `{ token, email, password, password_confirmation }` | password ≥ 8 chars with letters and numbers; does not bypass verification/approval/suspension |

After sign-in every account lands on its portal via `App\Support\RoleHome`:
superadmin/admin → `/admin`, logistics → `/logistics`, rider → `/rider/dashboard`, seller → `/seller`, buyer → `/home`.

---

## 2. Buyer JSON API (`/api/v1`, Sanctum + buyer)

| Method | Path | Description |
|---|---|---|
| GET | `/buyer/home` | Home feed (public) |
| GET | `/products`, `/products/{slug}` | Catalog / product detail (public) |
| GET | `/media/products/{path}` | Product image proxy (public) |
| GET/POST | `/buyer/addresses` | List / create addresses |
| GET/PUT/PATCH/DELETE | `/buyer/addresses/{id}` | Read / update / delete own address (404 for others' addresses) |
| POST/PATCH | `/buyer/addresses/{id}/default` | Make default |
| GET | `/buyer/cart` | Cart |
| POST | `/buyer/cart/items` | Add `{ product_id or slug, variant_id, quantity }` |
| PATCH/DELETE | `/buyer/cart/items/{item}` | Change quantity / remove |
| GET/POST | `/buyer/checkout` | Checkout preview / place COD order |
| GET | `/buyer/wishlist`; POST `/buyer/wishlist/{slug}/toggle` | Wishlist |
| GET | `/buyer/orders`, `/buyer/orders/{order}` | Order history / detail (own orders only) |
| POST | `/buyer/orders/{order}/cancel` | Cancel while still PLACED/unassigned |
| POST | `/buyer/orders/{order}/received` or `/confirm-receipt` | Confirm delivery |
| POST | `/buyer/orders/{order}/buy-again` | Re-add exact variants to cart |
| GET | `/buyer/orders/{order}/tracking`, `/seller-orders/{sellerOrder}/tracking` | Tracking timeline |

Address fields (web and API): `name, phone, region, province?, municipality, barangay, street, postal_code?, label`.
**New optional fields** (only stored after migration `2026_12_01_000002`): `latitude` (4.2–21.5), `longitude` (116–127), `location_accuracy_m`. Both coordinates or neither; sending them empty clears the pin.

> Change: API route **names** are now prefixed `api.v1.` (e.g. `api.v1.buyer.home`). URLs are unchanged. The old duplicate names collided with web route names and made `php artisan route:cache` fail.

---

## 3. Delivery tracking (web JSON)

### 3.1 Rider publishes GPS — `POST /rider/shipments/{shipment}/location`
Auth: session, role `rider`, throttle 30/min. Only the **assigned delivery rider**, only while the shipment is `ASSIGNED_TO_RIDER` or `OUT_FOR_DELIVERY`, never for cancelled orders.

```json
{ "latitude": 14.6, "longitude": 121.03, "accuracy": 12, "heading": 90, "speed": 7.5 }
```
`accuracy` (m), `heading` (0–360), `speed` (m/s) are **new and optional**. A fix within 25 m of the previous one and less than 10 s later is ignored. After migration `…000002`, each accepted fix is also stored in `shipment_location_pings` (max 500 per shipment).

Response `200`: `{ "latitude", "longitude", "updated_at" }`. `403` not the assigned rider, `422` delivery not active.

### 3.2 Buyer polls — `GET /my-orders/{order}/seller-orders/{sellerOrder}/tracking-data`
Auth: session, role `buyer`, own order only (else 404), throttle 60/min. Existing fields unchanged; **new** `map` object:

```json
"map": {
  "active": true,
  "status": "OUT_FOR_DELIVERY",
  "rider": { "lat": 14.6, "lng": 121.03, "updated_at": "…", "age_seconds": 20, "live": true, "heading": 90 },
  "trail": [ { "lat": 14.59, "lng": 121.02, "t": "…", "heading": 85 } ],
  "destination": { "lat": 14.6507, "lng": 121.0494, "label": "Your delivery address" },
  "pickup": null,
  "map": { "tile_url": "…", "tile_attribution": "…", "routing_url": "…", "live_seconds": 120 }
}
```
- `live` is true only for a real fix ≤ 120 s old during an active delivery.
- `trail` (last 30 min, ≤ 60 points) is sent only while the delivery is active.
- Buyers never receive the seller's `pickup` location.
- `destination` comes from the order's checkout snapshot, so editing an address later never moves an in-flight delivery.

### 3.3 Rider map — **new**
| Method | Path | Auth | Returns |
|---|---|---|---|
| GET | `/rider/shipments/{shipment}/map` | rider assigned as delivery **or** pickup rider (else 404) | HTML page |
| GET | `/rider/shipments/{shipment}/map-data` | same, throttle 60/min | Same `map` shape as 3.2 with full drop-off address label and `pickup` |

---

## 4. Seller categories — **new**

| Method | Path | Auth | Body |
|---|---|---|---|
| GET | `/seller/categories` | approved seller | — |
| POST | `/seller/categories` | approved seller, 10/min | `{ category_id: <root category id>, note?: string ≤ 500 }` |
| PUT | `/admin/sellers/{seller}/allowed-categories` (and `/superadmin/...`) | admin | `{ primary_category: id, categories: [root ids] }` (legacy `categories[]` only still accepted; first = primary) |
| POST | `/admin/sellers/{seller}/category-requests/{category}/approve` | admin | `{ note? }` |
| POST | `/admin/sellers/{seller}/category-requests/{category}/reject` | admin | `{ note }` (required) |

Rules: max 5 main (root) categories per seller; only active root categories; products must use a **subcategory** of an approved root. Request lifecycle: `pending → approved | rejected` (re-request allowed after rejection); admin removal sets `revoked`. Legacy `category_seller` rows without a status grant nothing.

---

## 5. Role permissions (enforced server-side)

| Area | Guest | Buyer | Seller | Logistics | Rider | Admin |
|---|---|---|---|---|---|---|
| Browse catalog | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Cart, COD checkout, own orders, returns | — | ✓ own | — | — | — | read-only monitoring |
| Products, inventory, own seller orders, return decisions | — | — | ✓ own store | — | — | moderation |
| Store categories | — | — | request | — | — | approve/assign |
| Hub queue, rider assignment, COD remittance | — | — | — | ✓ own provider | — | monitoring |
| Assigned pickups/deliveries, GPS, proof of delivery | — | — | — | — | ✓ assigned only | — |
| Users, approvals, settings, reports | — | — | — | — | — | ✓ |

Enforcement layers: route middleware (`auth`, `approved`, `not_suspended`, `role:*`), controller/closure guards, and ownership checks in services (e.g. `findOrFail` scoped to the owner → 404). Security regression tests: `tests/Feature/Security/UnprotectedRouteProbeTest.php`.

## 6. Order status state machine

`App\Enums\OrderStatus`, enforced by `OrderWorkflowService` (each step validated; cancelled orders cannot advance):

```
PLACED → CONFIRMED → PREPARING → READY_FOR_PICKUP → PICKED_UP → AT_SORTING_CENTER → SORTED
  → IN_TRANSIT_TO_HUB → AT_DESTINATION_HUB → ASSIGNED_TO_RIDER → OUT_FOR_DELIVERY → DELIVERED → COMPLETED
                                                        ↘ DELIVERY_FAILED → RTS_INITIATED → RTS_RETURNING → RTS_COMPLETED
PLACED (before dispatch) → CANCELLED (buyer)
```
Who moves what: seller CONFIRMED→READY_FOR_PICKUP; logistics hub/sorting and rider assignment; rider pickup/out-for-delivery/delivered (+ proof); buyer confirms receipt (or auto-complete 3 days after delivery).

## 7. Errors

JSON endpoints return `422` with `{ "message", "errors": { field: [..] } }` for validation, `401` unauthenticated, `403` wrong role / not allowed, `404` not found **or not yours** (ownership is not revealed), `419` expired CSRF session, `429` throttled.
