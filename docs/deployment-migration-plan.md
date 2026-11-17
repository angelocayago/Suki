# Deployment migration plan — integration → `skeleton` (production)

Do not run any step against production without a fresh backup and an explicit
go-ahead. Nothing in this plan has been run against production.

## 1. What differs from `skeleton`

`skeleton` (`72354d0`) has 106 migration files; the integration branch has 116.
These 10 exist only on the integration branch:

| Migration | Effect | Data risk |
|---|---|---|
| `2026_11_06_000001_create_logistics_sorting_zones` | 2 new tables; nullable `sorting_zone_id`, `logistics_hub_id` on `shipments` | None (additive) |
| `2026_11_08_000001_add_barangay_hub_transfer_workflow` | New `shipment_assignments`; `riders.active_assignment_capacity` (default 5); nullable hub columns + index on `shipments`, `logistics_providers` | None |
| `2026_11_13_000001_add_hub_return_workflow_fields` | Nullable hub/return columns, unique nullable `return_reference`, `stock_restored` default false on `return_refund_workflows` | None |
| `2026_11_14_000001_add_cod_hub_settlement_fields` | Nullable hub/settlement columns on `rider_cod_remittances`, `logistics_cod_remittances`, `payouts`, `return_refund_accounting` | None |
| `2026_11_15_000001_add_return_pickup_assignments` | New `return_pickup_assignments`; nullable pickup columns, `virtual_shipping_fee_minor` default 0 | None |
| `2026_11_15_000001_create_catalog_cleanup_audits_table` | New table | None |
| `2026_11_16_000001_create_presentation_import_records_table` | New table | None |
| `2026_11_17_000001_create_shopping_assistant_conversations_table` | 2 new tables | None |
| `2026_11_18_000001_create_shipment_sms_notifications_table` | New table | None |
| `2026_11_19_000001_create_policy_acceptances_table` | New append-only consent table | None |

Every `up()` only creates tables or adds nullable/defaulted columns, so the
currently deployed `skeleton` code keeps working after they are applied. No
drops, renames, type changes or data rewrites. Three `down()` methods refuse to
roll back (audit data); recovery is by restoring the backup.

All use Laravel schema-builder calls supported by PostgreSQL (`after()` is
ignored on PostgreSQL). Each migration runs in its own transaction there.

## 2. Ledger findings (from the manually inspected Supabase ledger)

* **Logistics sorting zones — batch 13** is an *integration-only* migration.
  Production has therefore already received at least one integration
  migration. Do not assume which of the others are applied.
* Return/refund workflow (14–15), return waybills (15), buyer wallet
  foundation (16) and Sanctum tokens (11) are on both branches.
* `skeleton`'s `2026_11_15_000000`–`000005` (COD uniqueness, custody sources,
  simulation settlement/refund approval/wallet backings, academic wallet
  payments) were not in the recorded list. If they are pending, note that
  `..._000005_create_academic_wallet_payments` aborts unless the five
  prerequisites are recorded first; involve Lance before running them.
* A ledger row does not prove the schema is correct. Verify columns (step 3).

## 3. Read-only verification (with production credentials, outside chat/git)

```bash
git checkout c54f3fe   # or the approved deployment commit
php artisan migrate:status          # read-only list of Ran / Pending
php artisan migrate --pretend       # prints SQL only, executes nothing
```

Spot-check that recorded migrations really exist in the schema (read-only):

```sql
select table_name from information_schema.tables
 where table_schema='public' and table_name in
 ('logistics_sorting_zones','logistics_sorting_zone_areas','shipment_assignments',
  'return_pickup_assignments','shipment_sms_notifications','policy_acceptances');
select column_name from information_schema.columns
 where table_name='shipments' and column_name in
 ('sorting_zone_id','logistics_hub_id','destination_hub_id','routing_exception_reason');
```

## 4. Apply (only after approval)

1. Back up: Supabase dashboard backup or
   `pg_dump "<DATABASE_URL>" -Fc -f suki-pre-deploy.dump` (keep the URL private).
2. `php artisan migrate --force` from the approved commit.
3. `php artisan migrate:status` — confirm nothing from the table above is Pending.
4. Only then: `git push origin <approved-sha>:refs/heads/skeleton` (no force).

Applying migrations **before** the push avoids any window where new code
queries missing tables (for example `/rider/deliveries` reads
`return_pickup_assignments` without a guard).

## 5. Hosting prerequisites (Render, Docker)

* **Persistent media.** Add a Render persistent disk mounted at
  `/var/www/html/storage/app/public`. Without it, every redeploy deletes seller
  product photos and avatars (verified: live seller products already show
  placeholders). `docker/start.sh` creates the folders, fixes ownership and
  links `public/storage` at container start.
* Private files (`storage/app/private`: IDs, documents, delivery proofs,
  return evidence) need the same persistence; mount a second disk at
  `/var/www/html/storage/app/private` or move them to private object storage.
* Sellers whose photos were lost must re-upload them (the edit form now marks
  missing files and allows removal).
* `APP_URL` must be the public `https://` origin; public image URLs are built
  from it.

## 6. Post-deploy smoke checks

`/up`, `/`, `/shop`, a product page with an uploaded photo (image returns
200 `image/*`), `/login`, Buyer orders, Seller products, `/rider/deliveries`,
Logistics Shipment Scanner, a return request and its waybill, Admin dashboard
and `/admin/applications`, `/api/products`, `/api/v1/products`.
