# 03. Database

## Conventions

- Primary keys: `id` (unsigned big integer, auto-increment)
- Money: `decimal(12,2)`, always BDT
- Every tenant-owned table has `tenant_id` (indexed, foreign key to `tenants`)
- Timestamps (`created_at`, `updated_at`) on every table unless noted
- Enums are stored as short strings and cast to PHP enums in the models
- Foreign keys use `restrictOnDelete()` unless noted, so history is never lost by accident

## Relation to the submitted ERD

The ten core tables match the schema diagram submitted to faculty: `plans`, `tenants`, `subscriptions`, `users`, `products`, `customers`, `orders`, `order_items`, `shipments`, `cod_settlements`. The implementation adds a few extras for safety and features:

- `tenant_id` on `order_items`, `shipments`, and `cod_settlements` (defense in depth for tenant scoping)
- Extra columns on `tenants`, `orders`, and `cod_settlements`
- Two extra tables: `order_status_histories` and `courier_settings`

If faculty requires the diagram to match the final code exactly, update the diagram with these additions.

## Migration order

1. `plans`
2. `tenants`
3. `users` (modify the Laravel default)
4. `subscriptions`
5. `products`
6. `customers`
7. `orders`
8. `order_items`
9. `order_status_histories`
10. `shipments`
11. `cod_settlements`
12. `courier_settings`

## Tables

### plans

| Column | Type | Notes |
|---|---|---|
| name | string(50) | Free, Basic, Pro |
| slug | string(50) | unique |
| price_bdt | decimal(10,2) | monthly price, 0 for Free |
| order_limit | unsigned int, nullable | orders per calendar month; `null` = unlimited |
| user_limit | unsigned smallint | max team members including the owner |
| features | json, nullable | e.g. `{"courier": true, "reports": true}` |
| is_active | boolean | default true |

### tenants

| Column | Type | Notes |
|---|---|---|
| shop_name | string(120) | |
| slug | string(140) | unique |
| owner_phone | string(20), nullable | |
| address | text, nullable | printed on invoices |
| status | string(20) | `active` or `suspended`, default `active` |
| next_order_number | unsigned int | default 1; used for per-shop order numbers |

### users

Modify the default Laravel table:

| Column | Type | Notes |
|---|---|---|
| tenant_id | FK, nullable | `null` only for the super admin |
| name, email, password | defaults | email unique across the whole platform |
| role | string(20), nullable | `owner`, `manager`, `staff`, `packer`; `null` for super admin |
| is_super_admin | boolean | default false |

Index: `tenant_id`.

### subscriptions

| Column | Type | Notes |
|---|---|---|
| tenant_id | FK | cascade on delete |
| plan_id | FK | |
| starts_on | date | |
| ends_on | date, nullable | `null` for Free |
| status | string(20) | `active`, `expired`, `cancelled` |
| payment_reference | string(60), nullable | mock or gateway reference |

Rule: a tenant has exactly one `active` subscription at a time. Index: `(tenant_id, status)`.

### products

| Column | Type | Notes |
|---|---|---|
| tenant_id | FK | |
| name | string(150) | |
| sku | string(50) | |
| price | decimal(12,2) | selling price |
| stock_qty | int | default 0, never below 0 |
| low_stock_threshold | unsigned int | default 5 |
| is_active | boolean | default true |
| deleted_at | timestamp, nullable | soft deletes |

Unique: `(tenant_id, sku)`.

### customers

| Column | Type | Notes |
|---|---|---|
| tenant_id | FK | |
| name | string(120) | |
| phone | string(20) | normalized `01XXXXXXXXX` |
| address | text | |
| returned_count | unsigned int | default 0; incremented when an order is returned |

Unique: `(tenant_id, phone)`.

### orders

| Column | Type | Notes |
|---|---|---|
| tenant_id | FK | |
| order_number | string(20) | per shop, e.g. `OB-000123` |
| customer_id | FK | |
| created_by | FK to users | |
| status | string(20) | `OrderStatus`, default `pending` |
| subtotal | decimal(12,2) | sum of item totals |
| delivery_charge | decimal(10,2) | default 0 |
| discount | decimal(10,2) | default 0 |
| total_amount | decimal(12,2) | `subtotal + delivery_charge - discount` |
| advance_paid | decimal(12,2) | default 0 (already paid, for example by bKash) |
| cod_amount | decimal(12,2) | `total_amount - advance_paid`; what the courier collects |
| notes | text, nullable | |
| confirmed_at, packed_at, shipped_at, delivered_at, returned_at, cancelled_at | timestamp, nullable | set by `OrderService` |

Unique: `(tenant_id, order_number)`. Indexes: `(tenant_id, status)`, `(tenant_id, created_at)`.

### order_items

| Column | Type | Notes |
|---|---|---|
| tenant_id | FK | |
| order_id | FK | cascade on delete |
| product_id | FK | |
| product_name | string(150) | snapshot at order time |
| quantity | unsigned int | min 1 |
| unit_price | decimal(12,2) | snapshot at order time |

Line total is computed as `quantity * unit_price`. No `updated_at` is needed, but keep timestamps for consistency.

### order_status_histories

| Column | Type | Notes |
|---|---|---|
| tenant_id | FK | |
| order_id | FK | cascade on delete |
| from_status | string(20), nullable | |
| to_status | string(20) | |
| changed_by | FK to users, nullable | `null` for system or courier sync |
| note | string(255), nullable | |
| created_at | timestamp | no `updated_at` |

### shipments

| Column | Type | Notes |
|---|---|---|
| tenant_id | FK | |
| order_id | FK | unique (one shipment per order) |
| courier_name | string(30) | `mock`, `steadfast`, later `pathao`, `redx` |
| tracking_code | string(80), nullable | |
| delivery_status | string(20) | `CourierStatus` value |
| courier_response | json, nullable | raw response; the mock stores its simulated outcome here |
| dispatched_at | timestamp | |
| delivered_at, returned_at, last_synced_at | timestamp, nullable | |

### cod_settlements

| Column | Type | Notes |
|---|---|---|
| tenant_id | FK | |
| shipment_id | FK | unique |
| expected_amount | decimal(12,2) | copied from `orders.cod_amount` |
| courier_fee | decimal(10,2) | default 0; fee the courier deducts |
| received_amount | decimal(12,2) | default 0; cash actually paid to the seller |
| status | string(20) | `pending`, `settled`, `short`, `excess` |
| settled_on | date, nullable | |
| note | string(255), nullable | |

### courier_settings

| Column | Type | Notes |
|---|---|---|
| tenant_id | FK | |
| courier | string(30) | |
| api_key | text, nullable | `encrypted` cast |
| secret_key | text, nullable | `encrypted` cast |
| is_active | boolean | default false |

Unique: `(tenant_id, courier)`.

## Eloquent relationships

- `Plan` hasMany `Subscription`
- `Tenant` hasMany `User`, `Subscription`, `Product`, `Customer`, `Order`; hasOne active subscription via `currentSubscription()`; helper `currentPlan()`
- `User` belongsTo `Tenant`
- `Customer` hasMany `Order`
- `Order` belongsTo `Customer`, `User` (creator); hasMany `OrderItem`, `OrderStatusHistory`; hasOne `Shipment`
- `OrderItem` belongsTo `Order`, `Product`
- `Shipment` belongsTo `Order`; hasOne `CodSettlement`
- `CodSettlement` belongsTo `Shipment`

## Seeders

Create these seeders and call them from `DatabaseSeeder`:

1. **PlanSeeder**

| Slug | Price (BDT) | order_limit | user_limit | features |
|---|---|---|---|---|
| free | 0 | 50 | 1 | `{"courier": false, "reports": false}` |
| basic | 499 | 500 | 3 | `{"courier": true, "reports": false}` |
| pro | 999 | null (unlimited) | 10 | `{"courier": true, "reports": true}` |

2. **SuperAdminSeeder:** `admin@orderbhai.test` / `password`, `is_super_admin = true`, no tenant.
3. **DemoTenantSeeder:** shop "Demo Boutique" on the Basic plan, with:
   - Owner `owner@orderbhai.test`, manager, staff, and packer users (all `password`)
   - 15 products across clothing and accessories, some with low stock
   - 20 customers with realistic Bangladeshi names and valid phone numbers, two of them with `returned_count >= 2`
   - About 40 orders spread over the last 30 days in every status, with shipments and COD settlements for delivered ones (some pending, one short)
4. **SecondTenantSeeder:** a small second shop with a few products and orders, used to demonstrate and test tenant isolation.

Use model factories for realistic data. Use `Asia/Dhaka` dates.
