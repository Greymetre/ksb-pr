# Odoo → FieldKonnect master push (Products, Customers / Distributors)

Odoo calls these when a user clicks **Sync to FieldKonnect** on a product or a contact.
Odoo's spec: "Odoo to FieldKonnect Outbound Master Sync Specification" v1.1 (23 Dec 2026).
Employee push (`/employees`) is not built yet.

| Master | Endpoint | Saved to |
|---|---|---|
| Product | `POST https://duke.fieldkonnect.in/api/v1/fieldkonnect/products` | `odoo_products`; also the FieldKonnect product (Product List) when its category and sub-category are synced |
| Customer / distributor | `POST .../api/v1/fieldkonnect/parties` | `odoo_customers` (Odoo Sync → Primary Customer Odoo) |

## Request

- One JSON object per call (the payloads in Odoo's spec, sections 4.2 and 6.3).
- Headers: `Content-Type: application/json`, `Authorization: Bearer <key>`, `X-Correlation-ID: <uuid>`.
- The key is the same FieldKonnect API key Odoo already uses for `/api/v1/odoo/*` (`X-API-Key` also works).
- Required: `external_id` (`product.product:<id>` / `res.partner:<id>`), and `product_name` (products) or `legal_name` / `trade_name` (parties).

## How fields are stored

**Product** (same as the pull, `product_odoo_id` is the key):

| Odoo field | FieldKonnect |
|---|---|
| `external_id` → id | `product_odoo_id` |
| `product_name` (else `display_name`) | `product_name` |
| `category_external_id` → id | `category_odoo_id` (level-3 category) |
| `subcategory_external_id` → id | `subcategory_odoo_id` |
| `uom_name`, `mrp`, `standard_price`, `gst_percent`, `active`, `is_deleted`, `created_at`, `updated_at` | same names |

**Party** (same as the pull, `customer_odoo_id` is the key):

| Odoo field | FieldKonnect `odoo_customers` |
|---|---|
| `external_id` → id | `customer_odoo_id` |
| `legal_name` (else `trade_name`) | `firm_name` |
| `contact_person`, `mobile`, `alternate_mobile`, `email`, `gst_number` | `contact_person_name`, `mobile`, `phone`, `email`, `gstin` |
| `billing_address`: `address_line_1`, `address_line_2` + `landmark`, `city_name`, `district_name`, `state_name`, `pincode`, `country_name` | `street`, `street2`, `city`, `district`, `state`, `pin_code`, `country` |
| `sales_employee_code`, `party_type` | `salesperson`, `customer_type` |
| `active`, `is_deleted`, `created_at`, `updated_at` | same names |

The full Odoo payload is kept in `raw_payload` (`push_payload` key), so every other field (bank, shipping address, credit, PAN, lat/long) is stored too.
The party is linked to a FieldKonnect customer as in the pull: Odoo code (`customers.sap_code`), else GSTIN, else mobile.

- A record whose `updated_at` is not newer than what is stored is not saved again (`status: skipped`, still success).
- Nothing is ever deleted by a push.

## Response

`201` when created, `200` when updated or already up to date:

```json
{
  "success": true,
  "message": "Record synchronized successfully",
  "external_id": "product.product:9707",
  "status": "created",
  "correlation_id": "..."
}
```

- Parties also return `fieldkonnect_customer_id` (null when not matched).
- A product whose category / sub-category is not mapped in FieldKonnect is still saved (success) with a `warnings` line; it reaches Product List once that category is synced.

Errors (`success: false`):

| HTTP | `error.code` | When |
|---|---|---|
| 401 | `UNAUTHORIZED` | Missing or wrong key |
| 422 | `VALIDATION_ERROR` | Body is not one JSON object, a required field is missing, or `external_id` has the wrong format |
| 429 | `RATE_LIMITED` | More than 600 requests a minute; retry after the `Retry-After` seconds |
| 500 | `INTERNAL_ERROR` | Could not save; nothing was changed |

Every call is logged in `odoo_sync_logs` (entity `products` / `customers`, method `RECEIVE`).
