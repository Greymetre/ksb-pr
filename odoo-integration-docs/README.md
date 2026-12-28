# Odoo → FieldKonnect Integration (internal guide)

Setup, testing and go-live steps for the Odoo push integration. The API spec for the Odoo team is in [party-prices-api.md](party-prices-api.md).

## Status

| Module | Endpoint | Status |
|---|---|---|
| Party-wise pricing | `POST/GET /api/v1/odoo/party-prices` | Built, ready for Odoo testing |
| CRM "Odoo Sync" menu | Integrations → Odoo Sync → Sync Overview (`/odoo-sync`), Category / Sub Category / Product / Primary Customer / Employee Master / Order Dispatch / Customer Outstanding / Leave Balance pages (Party Wise Pricing page removed; the push API still stores prices) | Built |
| Category Master Odoo (pull) | Odoo `product.category` / `get_fieldkonnect_category_list` → `odoo_categories` (only Column Coupler, HDPE Pipe, PVC Pipes; key `category_odoo_id`), page `/odoo-sync/categories` | Built, cron twice a day |
| Sub Category Master Odoo (pull) | Odoo `product.category` / `get_fieldkonnect_subcategory_list` (one call per synced `category_odoo_id`) → `odoo_subcategories`, page `/odoo-sync/subcategories` | Built, cron twice a day |
| Product Master Odoo (pull) | Odoo `product.product` / `get_fieldkonnect_product_list` (ID-based: `product_odoo_ids` of the products already known, 500 per call; FieldKonnect product only when category and sub-category are synced; nothing deleted; new ids via push or `odoo:sync-products --id=`) → `odoo_products`, page `/odoo-sync/products` | Built, cron twice a day |
| Primary Customer Odoo (pull) | Odoo `res.partner` / `get_fieldkonnect_customer_list` (ID-based: `party_odoo_ids` of the customers already known, 500 per call, key `odoo_parent_id`; nothing deleted; new ids via push or `odoo:sync-customers --id=`) → `odoo_customers`, page `/odoo-sync/customers` | Built, cron twice a day (06:30, 18:30) |
| Monthly attendance (Odoo reads) | `GET /api/v1/odoo/attendance` (spec: [attendance-api.md](attendance-api.md)); previous month frozen into `odoo_attendance_exports` on the 1st at 01:00 IST | Built, ready for Odoo testing |
| Employee leaves (Odoo reads) | `GET /api/v1/odoo/leaves` (spec: [leave-api.md](leave-api.md)); live from `leaves`, filters `month`, `employee_code`, `status` | Built, ready for Odoo testing |
| Orders (Odoo reads) | `GET /api/v1/odoo/orders`; live, one record per order with nested lines, incremental with `updated_since` | Built, ready for Odoo testing |
| Expenses (Odoo reads) | `GET /api/v1/odoo/expenses` (spec: [expense-api.md](expense-api.md)); live, a new expense shows up as soon as it is created, incremental with `updated_since` | Built, ready for Odoo testing |
| Expense push to Odoo | FieldKonnect calls Odoo `hr.expense` / `upsert_fieldkonnect_expense` once for every **Checked** expense dated from 1 Jan 2027 (`odoo:push-expenses`, every 5 minutes) | Built, off until `ODOO_EXPENSE_PUSH=true` |
| Product push from Odoo | `POST /api/v1/fieldkonnect/products` (spec: [master-push-api.md](master-push-api.md)); Odoo's "Sync to FieldKonnect" button, one product per call → `odoo_products` (+ FieldKonnect product when its category/sub-category is synced), same save as the pull | Built, ready for Odoo testing |
| Customer / distributor push from Odoo | `POST /api/v1/fieldkonnect/parties` (spec: [master-push-api.md](master-push-api.md)); one party per call, can be pushed again to update → `odoo_customers`, same save as the pull | Built, ready for Odoo testing |
| Employee push / pull from Odoo | `POST /api/v1/fieldkonnect/employees` (spec: [master-push-api.md](master-push-api.md)) and `odoo:sync-employees --id=` (ID-based `get_fieldkonnect_employee_list`) → `odoo_employees`, linked to `users` (`odoo_employee_id`, `odoo_employee_code`) by Odoo id, code or work email; never creates or edits users otherwise | Built, ready for testing with 2–3 mapped employees |
| Order Dispatch Odoo (pull) | Odoo `sale.order` / `get_fieldkonnect_order_dispatches` (`only_fieldkonnect_orders`, delta by `updated_since`) → `odoo_order_dispatches` (one row per sale order, dispatches + lines as JSON), linked to `orders` by `fieldkonnect_order_no` = `orders.orderno`; `odoo:sync-dispatches [--full]`, page `/odoo-sync/dispatches` | Built, cron twice a day (06:40, 18:40); needs Odoo to store our order no in `client_order_ref` |
| Customer Outstanding Odoo (pull) | Odoo `account.move` / `get_fieldkonnect_customer_outstandings` (full snapshot; settled items removed) → `odoo_customer_outstandings`, linked to `customers` through `odoo_customers` / `sap_code`; `odoo:sync-outstandings`, page `/odoo-sync/outstandings` | Built, cron twice a day (06:45, 18:45) |
| Leave Balance Odoo (pull) | Odoo `hr.employee` / `get_fieldkonnect_leave_balances` (full snapshot) → `odoo_leave_balances`, linked to `users` by `odoo_employee_id`; shown only, FieldKonnect leave balances unchanged; `odoo:sync-leave-balances`, page `/odoo-sync/leave-balances` | Built, cron twice a day (06:50, 18:50) |
| Sale order push to Odoo | FieldKonnect calls Odoo `sale.order` / `upsert_fieldkonnect_sale_order` for every **approved primary** order dated from 1 Jan 2027 (`odoo:push-orders`, every 5 minutes); new Approve button on the order screen | Built, off until `ODOO_ORDER_PUSH=true` |
| Invoices | — | Not started |

## How it works

Rate limit: the `v1/odoo` and `v1/fieldkonnect` groups use limiter `odoo` (600 requests a minute per IP, `RouteServiceProvider`) instead of the default `api` limiter (60 a minute); over it, HTTP 429 `RATE_LIMITED`.

Odoo **pushes** data to FieldKonnect. We do not call Odoo.

```
Odoo ──POST──► /api/v1/odoo/party-prices   (same URL for testing and production)
                        │
                 X-API-Key header
                 ┌──────┴──────┐
            test key        live key
                 ▼              ▼
   odoo_stg_party_prices   party_product_prices
   (testing only,          (real prices, used by
    app never reads it)     the app after go-live)
```

- We do not run a separate UAT server. Testing happens on the live server, and data sent with the **test key** only goes into `odoo_stg_party_prices`.
- Going live means giving Odoo a **live key**. The URL, payload and Odoo code stay the same.
- Party and product codes are only **read** from live tables (`customers`, `master_distributors`, `products`) to link prices. Nothing in those tables is changed.

## Files

| File | Purpose |
|---|---|
| `database/migrations/2026_09_21_100000_create_odoo_integration_tables.php` | Creates the 4 tables below |
| `app/Models/OdooApiClient.php` | API key model (only a SHA-256 hash of the key is stored) |
| `app/Http/Middleware/VerifyOdooApiKey.php` | `odoo.key` middleware: checks `X-API-Key` (or `Authorization: Bearer <key>`) and sets the mode |
| `app/Http/Controllers/Api/Odoo/MasterReceiveController.php` | Odoo master push receivers: `v1/fieldkonnect/products`, `v1/fieldkonnect/parties` (save via `ProductSync::receive` / `CustomerSync::receive`) |
| `app/Services/Odoo/PartyPriceSync.php` | Validates, links party/product, upserts |
| `app/Http/Controllers/Api/Odoo/PartyPriceController.php` | POST (receive) and GET (read back) |
| `app/Console/Commands/OdooClient.php` | `php artisan odoo:client` to create, list or revoke keys |
| `routes/api.php` | `v1/odoo` route group |
| `database/migrations/2026_09_21_110000_add_odoo_sync_permission_and_role.php` | Permission `odoo_sync_access`, role `odoo`, given to `superadmin` and `odoo` |
| `app/Http/Controllers/OdooSyncController.php` | CRM page + DataTables data (read only) |
| `resources/views/odoo_sync/` | `index` (Sync Overview), `categories`, `subcategories`, `products`, `customers`, `employees`, `dispatches`, `outstandings`, `leave_balances`, `partials/assets` (shared styles/JS) |
| `app/Http/Middleware/RestrictOdooRole.php` | Keeps `odoo` role users on the Odoo Sync page only (web group) |
| `app/Console/Commands/OdooCrmUser.php` | `php artisan odoo:crm-user` to create the Odoo developer's CRM login |
| `resources/views/layouts/app.blade.php` | Sidebar "Integrations → Odoo Sync" menu (only with `odoo_sync_access`) |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | After login, `odoo` role goes straight to `/odoo-sync` |

## Tables

| Table | What it holds |
|---|---|
| `odoo_api_clients` | Keys issued to Odoo: name, mode (`test`/`live`), active, last used |
| `odoo_sync_logs` | One row per request: correlation id, counts (created/updated/skipped/failed), HTTP status, failed record errors |
| `odoo_stg_party_prices` | Test data |
| `party_product_prices` | Live data |

Both price tables have the same columns. Main ones:

- `company_code` + `external_id`: unique Odoo key. Re-sending the same record updates it and never creates a duplicate.
- `party_code`, `party_type`, `party_id`: `party_type`/`party_id` are filled when `party_code` matches `customers.sap_code`, `customers.customer_code` or `master_distributors.distributor_code`, checked in that order. Otherwise they stay `NULL`.
- `product_code`, `product_id`: `product_id` is filled when `product_code` matches `products.product_code` or `products.sap_code`.
- `party_price`, `base_price`, `discount_percent`, `tax_inclusive`, `minimum_quantity`, `maximum_quantity`, `valid_from`, `valid_to`, `priority`, `active`, `is_deleted`.
- `odoo_updated_at`: Odoo's `updated_at`. An incoming record older than this is skipped.
- `raw_payload`: the exact JSON Odoo sent, for debugging.

## Category / Sub Category / Product Master Odoo (pull from Odoo)

Unlike party prices, categories, sub-categories and products are **pulled**: FieldKonnect calls Odoo's JSON-RPC endpoint.

| File | Purpose |
|---|---|
| `database/migrations/2026_09_28_100000_create_odoo_categories_table.php` | `odoo_categories` table (upsert key `external_id`) |
| `app/Services/Odoo/OdooRpcClient.php` | Calls Odoo `/json-call` with the `authenticate` block (reusable for other pull modules) |
| `app/Services/Odoo/OdooPullSync.php` | Base class: pages through an Odoo method, counts results, writes one `odoo_sync_logs` row per run (`method=PULL`) |
| `app/Services/Odoo/CategorySync.php` | Categories: upserts, links `category_id` by name to `categories` and copies Odoo `category_code` into `categories.sap_code` (shown as "Odoo Code") (`entity=categories`) |
| `app/Services/Odoo/SubcategorySync.php` | Sub-categories: upserts, links `subcategory_id` by name to `subcategories`, under the parent's linked category when there is one (`entity=subcategories`) |
| `database/migrations/2026_09_29_100000_create_odoo_subcategories_table.php` | `odoo_subcategories` table (`category_external_id` → `odoo_categories.external_id`) |
| `app/Services/Odoo/ProductSync.php` | Products (500 per Odoo call): upserts, links `product_id` by `product_code` to `products.product_code`, then `products.sap_code` (`entity=products`) |
| `database/migrations/2026_09_29_110000_create_odoo_products_table.php` | `odoo_products` table |
| `app/Console/Commands/OdooSyncCategories.php` | `php artisan odoo:sync-categories` |
| `app/Console/Commands/OdooSyncSubcategories.php` | `php artisan odoo:sync-subcategories` |
| `app/Console/Commands/OdooSyncProducts.php` | `php artisan odoo:sync-products` |
| `app/Console/Kernel.php` | Categories at 06:00 / 18:00 IST, sub-categories at 06:10 / 18:10, products at 06:20 / 18:20 |

- `.env` needs `ODOO_URL`, `ODOO_DB`, `ODOO_LOGIN`, `ODOO_DEV_KEY` (and `ODOO_MODE=test|live`, only used to tag the log row). See `.env.example`.
- The live `subcategories` and `products` tables are only read (to link), never changed. For `categories`, only `sap_code` ("Odoo Code") is overwritten with Odoo's `category_code` on each sync.
- A record whose Odoo `updated_at` is not newer than the stored one is counted as skipped.
- The page has a **Sync now** button that runs the same sync.
- The cron needs the Laravel scheduler on the server: `* * * * * cd <project path> && php artisan schedule:run >> /dev/null 2>&1`

## Monthly attendance (Odoo reads from FieldKonnect)

Odoo **reads** attendance with the same `X-API-Key` as party prices. Both test and live keys see the same data (it is read only).

| File | Purpose |
|---|---|
| `database/migrations/2026_10_14_100000_create_odoo_attendance_exports_table.php` | `odoo_attendance_exports` table, one row per employee per day (`period` = `YYYY-MM`, unique `period + user_id + attendance_date`) |
| `app/Services/Odoo/AttendanceExport.php` | Builds every employee-day of one month with the same employees and status rules as the CRM Attendance Summary download (`AttendanceController::attendanceSummaryDownload`); re-running a month replaces it |
| `app/Console/Commands/OdooExportAttendance.php` | `php artisan odoo:export-attendance [--month=YYYY-MM]`, default previous month; refuses the current month |
| `app/Http/Controllers/Api/Odoo/AttendanceController.php` | `GET /attendance`: paginated, filters `month` and `employee_code`, logs to `odoo_sync_logs` (`entity=attendance`) |
| `app/Console/Kernel.php` | Runs on the 1st at 01:00 IST |

- Odoo only sees the snapshot, never live attendance, so the month cannot change under them while they pull it.
- Only these fields leave FieldKonnect: code, name, punch in/out date and time, working time, time zone, status, working type. Location, address, photos and summaries are never sent.
- `status` / `status_code` are the report codes (P, PW, HF, A, MIS, CL, 1/2P+1/2CL, Comp-Off, H, WOFF, ...). **If the report's rules change, change `AttendanceExport::dayCode()` too.**
- Employees: `active = Y`, not a customer role, `show_attandance_report = 1` (same as the report). Days before `date_of_joining` (or all no-punch days when it is empty) are skipped, as the report shows `-`.
- To fix a month after a correction: `php artisan odoo:export-attendance --month=2026-09`.

## Employee leaves (Odoo reads from FieldKonnect)

`app/Http/Controllers/Api/Odoo/LeaveController.php`, route `GET /api/v1/odoo/leaves` (same `odoo.key` middleware). Live read of `leaves` + `users`, no snapshot table and no migration. Logs to `odoo_sync_logs` with `entity=leaves`.

- `status`: `leaves.status` 0 or NULL = Pending, 1 = Approved, 2 = Rejected.
- Leave hours are fixed per type (agreed with Odoo): Full Day 10:00–18:00, First Half 10:00–13:00, Second Half 13:00–18:00 (`LeaveController::TIMES`).
- `leave_days` follows the app's balance logic: 0.5 for a half day, otherwise calendar days from `from_date` to `to_date`.
- Deleting a leave in the CRM hard-deletes the row, so Odoo has to re-read a month to notice deletions.

## Orders (Odoo reads from FieldKonnect)

`app/Http/Controllers/Api/Odoo/OrderController.php`, route `GET /api/v1/odoo/orders`. Live read of `orders` + `order_details`, no migration. Logs with `entity=orders`.

- One record per order, product lines nested under `lines`. Max 200 orders per page.
- `updated_since`: an order is returned when the order row **or any of its lines** changed at or after that time (`GREATEST(orders.updated_at, MAX(order_details.updated_at))`), sorted oldest change first. Odoo stores the largest `updated_at` it received and sends it as the next `updated_since`.
- Other filters: `from_date` / `to_date` (order date), `order_no`, `distributor_code`.
- Ship qty / balance qty are **not** sent: dispatch is done in Odoo.
- `odoo_party_id` = customer's "Odoo Code" (`customers.sap_code`); `odoo_product_id` = `products.odoo_product_id`. Both are null until the record is linked to Odoo.
- Deleted orders (hard delete or `deleted_at`) simply stop appearing; Odoo cannot see deletions through `updated_since`.

## Expenses (Odoo reads from FieldKonnect)

`app/Http/Controllers/Api/Odoo/ExpenseController.php`, route `GET /api/v1/odoo/expenses`. Live read of `expenses` + `users` + `expenses_types` + bills from `media` (collection `expense_file`), no migration. Logs with `entity=expenses`.

- A new expense is in the API the moment it is saved (app or CRM); nothing to push or schedule on our side.
- `updated_since`: an expense is returned when the expense row **or one of its bills** changed at or after that time (`GREATEST(expenses.updated_at, MAX(media.updated_at))`), oldest change first. Status changes go through Eloquent, so `updated_at` moves on check / approve / reject / hold.
- `status` = `expenses.checker_status`: 0 Pending, 1 Approved, 2 Rejected, 3 Checked, 4 Checked By Reporting, 5 Hold.
- Other filters: `from_date` / `to_date` (expense date), `status`, `employee_code`, `expense_id`. Max 200 per page.
- Deleting an expense hard-deletes the row, so Odoo cannot see deletions through `updated_since`.

## Expense push to Odoo (FieldKonnect calls Odoo)

Agreed with Odoo on 23-24 Dec 2026 (their spec: `FIELDKONNECT_TO_ODOO_EXPENSE_API.pdf`). Odoo does **not** use `GET /expenses` for this: FieldKonnect pushes.

- `app/Services/Odoo/ExpensePush.php`, command `odoo:push-expenses`, scheduled every 5 minutes. Uses the same `/json-call` credentials as the master pull (`ODOO_URL`, `ODOO_DB`, `ODOO_LOGIN`, `ODOO_DEV_KEY`).
- **What goes:** only finally approved expenses, `checker_status` 3 (Checked) or 1 (Approved), dated on or after `ODOO_EXPENSE_PUSH_FROM` (default `2027-01-01`). Pending, Checked By Reporting, hold, rejected and deleted expenses never go. `total_amount` = `approve_amount` (falls back to `claim_amount` when a bulk Check left it empty).
- **Sent once:** after Odoo accepts an expense (`odoo_synced_at` set) it is never sent again, even if it changes later in FieldKonnect (Odoo's decision). `--id` also refuses it ("already sent to Odoo").
- **Category:** `expense_category_name` = our expense type name; Odoo maps it to its own service products. The CRM field "Odoo Category Code" on Expenses Type is optional and is sent as `expense_category_code` only when filled in.
- **Employee:** `users.employee_codes` → Odoo `registration_number`.
- **Bills:** `attachment_urls` = public links of every bill (`media`, collection `expense_file`). The field name is ours (Odoo to confirm it is stored).
- **Payload:** `fieldkonnect_expense_id` = `FK-EXP-<id>`, `name` = type + date, `description` = type, grade, from/to, km x rate, night halt, claimed vs approved, note, remark, checked by.
- **Failures:** saved on the expense (`odoo_sync_status = failed`, `odoo_sync_error`) and retried after 60 minutes, or at once when the expense changes. If Odoo is unreachable the run stops early (HTTP 502 in the log).
- **Logs:** Sync Overview, module "Expense Push to Odoo" (`odoo_sync_logs.entity = expense_push`, method `PUSH`). A run is logged only when it picked something up.

Go-live:

1. Deploy, then `php artisan migrate` (adds `expenses_types.odoo_category_code` and `expenses.odoo_*`).
2. Test one expense: `php artisan odoo:push-expenses --id=<id> --dry-run` (prints the payload), then without `--dry-run` (sends it, works while the push is off).
3. In `.env`: `ODOO_EXPENSE_PUSH=true` (and `ODOO_EXPENSE_PUSH_FROM` only if the start date changes). Then `php artisan config:clear` if config is cached.

## Sale order push to Odoo (FieldKonnect calls Odoo)

Agreed with Odoo on 28 Dec 2026 (their spec: `FIELDKONNECT_TO_ODOO_SALE_ORDER_API_SPEC.pdf`). Replaces Odoo reading `GET /orders`.

- `app/Services/Odoo/OrderPush.php`, command `odoo:push-orders`, scheduled every 5 minutes. Same `/json-call` credentials as the master pull.
- **Approve step (new):** Duke orders had no approval, so the order screen (Orders > view) has an **Approve** button for primary orders, permission `order_approve` (given to superadmin by the migration; give it to more roles in Roles). It sets `orders.approved_at` / `approved_by`. The same screen then shows the Odoo quotation number or the push error.
- **What goes:** approved, not cancelled (`status_id` 4), primary orders: seller = buyer and the buyer's customer type is `distributor` or `dealer` (`customer_types.type_name`). Retailer (secondary) orders never go. Dated on or after `ODOO_ORDER_PUSH_FROM` (default `2027-01-01`).
- **Party:** `partner_id` = `odoo_customers.customer_odoo_id` of the buyer, else the numeric "Odoo Code" (`customers.sap_code`). `partner_vat` (GSTIN) and `partner_mobile` (10 digits) go along as Odoo's fallbacks.
- **Lines:** `product_id` = `products.odoo_product_id`, `product_code` as fallback, `product_uom_qty`, `price_unit` = our rate, `discount` = `order_details.discount` (%). `fieldkonnect_order_line_id` = `order_details.id`.
- **Header:** `client_order_ref` = `orders.orderno`, `fieldkonnect_order_id` = `orders.id`, `date_order` = created time (UTC), `sales_person_code` = `users.odoo_employee_code` else `employee_codes` of the executive, `note` = order no, remark, booked by, approved by.
- **Changes:** an approved order that changes (row or lines) is pushed again and Odoo updates its draft quotation. Unchanged payloads are not resent. Odoo answers `ORDER_LOCKED` once the quotation is confirmed there: the order is marked `odoo_sync_status = locked` and never sent again. Cancellations after the push are handled by phone (Odoo's decision).
- **Failures:** saved on the order (`odoo_sync_status = failed`, `odoo_sync_error`), retried after 60 minutes or at once when the order changes. Odoo unreachable or `INTEGRATION_DISABLED` stops the run (HTTP 502 in the log).
- **Logs:** Sync Overview, module "Sale Order Push to Odoo" (`entity = order_push`, method `PUSH`).

Go-live:

1. Deploy, then `php artisan migrate` (adds `orders.approved_*`, `orders.odoo_*` and permission `order_approve`).
2. Test one order: approve it on the order screen, then `php artisan odoo:push-orders --id=<id> --dry-run`, then without `--dry-run` (works while the push is off, ignores the date).
3. In `.env`: `ODOO_ORDER_PUSH=true`, then `php artisan config:clear`.

## Setup on the server (one time)

The deploy workflow only runs `git pull`. **Migrations and key creation must be run by hand over SSH.**

```bash
cd <project path>
php artisan migrate --path=database/migrations/2026_09_21_100000_create_odoo_integration_tables.php
php artisan migrate --path=database/migrations/2026_09_21_110000_add_odoo_sync_permission_and_role.php
php artisan migrate --path=database/migrations/2026_10_14_100000_create_odoo_attendance_exports_table.php
php artisan odoo:export-attendance --month=2026-09
php artisan odoo:client create "Odoo UAT" --mode=test
php artisan odoo:crm-user "Odoo Developer" <developer email> <developer mobile>
```

`odoo:client` prints the API key **once**. `odoo:crm-user` prints the CRM password **once**. If `odoo:crm-user` fails (for example the live `users` table needs extra columns), create the user from CRM → Users and give it **only** the `odoo` role.

Send the API key and the CRM login to the Odoo developer securely, not in a group chat. Then share [party-prices-api.md](party-prices-api.md) and `FieldKonnect_Odoo.postman_collection.json` with them.

## CRM "Odoo Sync" menu

Sidebar: **Integrations → Odoo Sync**, a parent menu with one sub-menu per module. Visible to users with the `odoo_sync_access` permission: `superadmin` and the `odoo` role. All pages are read only.

- **Sync Overview** (`/odoo-sync`): last request, requests today, failed records today, the module list, API keys (the key itself is never shown), and request logs of **all** modules with correlation ID, module, counts and a "View errors" popup.

Adding a new Odoo module later:
1. Add a sub-menu `<li>` under `#odooSyncMenu` in `resources/views/layouts/app.blade.php`.
2. Add its label to `OdooSyncController::MODULES` (key = the `entity` written to `odoo_sync_logs`).
3. Add a page like `products.blade.php` and include `odoo_sync.partials.assets` for the shared look.
4. Replace its "Soon" card on the Sync Overview page with a link.

**The `odoo` role is restricted.** `RestrictOdooRole` lets it open only `/odoo-sync*` and log out. Any other CRM URL redirects back to Odoo Sync (403 for AJAX/POST). After login it lands directly on Odoo Sync. Don't give the `odoo` role any other permission. To remove the developer's access, deactivate the user from CRM → Users.

## Checking what Odoo sent (SQL)

```sql
-- Latest requests
SELECT id, correlation_id, mode, method, received_count, created_count, updated_count,
       skipped_count, failed_count, status_code, created_at
FROM odoo_sync_logs ORDER BY id DESC LIMIT 20;

-- Errors of one request
SELECT errors FROM odoo_sync_logs WHERE correlation_id = '<id from Odoo>';

-- Test prices that could not be linked to a party or product
SELECT external_id, party_code, product_code, party_id, product_id
FROM odoo_stg_party_prices WHERE party_id IS NULL OR product_id IS NULL;
```

A missing or invalid key is written to `storage/logs/laravel.log` as `Odoo API key missing/invalid`.

## Going live (after testing is signed off)

1. Make sure unlinked rows (`party_id` / `product_id` NULL) are understood and the codes match.
2. Create the live key: `php artisan odoo:client create "Odoo Production" --mode=live`
3. Send the live key to Odoo. They replace only the `X-API-Key` value.
4. Revoke the test key once it is no longer needed: `php artisan odoo:client list`, then `php artisan odoo:client revoke <id>`.
5. Optional clean-up: `TRUNCATE odoo_stg_party_prices;`

Live data then goes into `party_product_prices`. **No screen or order flow uses this table yet.** Showing party-wise prices in the app or order form is a separate task.

## Managing keys

```bash
php artisan odoo:client list                       # all keys, mode, last used
php artisan odoo:client create "Name" --mode=test  # new key (printed once)
php artisan odoo:client revoke 3                   # disable key id 3 immediately
```

A lost key cannot be recovered because only its hash is stored. Revoke it and create a new one.

## Open points (from the requirements document, section 19)

- Party pricing precedence (party rule → group rule → standard price) and tax inclusion: waiting for Duke/Odoo.
- Which FieldKonnect entity a `party_code` belongs to (customer vs master distributor): we currently check both.
- `company_code`: send it if Odoo is multi-company. Otherwise it can be left out.
