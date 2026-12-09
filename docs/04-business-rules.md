# 04. Business Rules

All rules here are enforced on the server, in services, and covered by tests.

## 1. Validation basics

- **Phone:** strip spaces and dashes, remove a leading `+88` or `88`, then require `^01[3-9][0-9]{8}$`. Save the normalized value.
- **Address:** required, at least 10 characters.
- **Quantity:** integer, at least 1. **Prices and amounts:** numeric, at least 0.
- **Discount:** cannot exceed `subtotal + delivery_charge`.
- **Advance paid:** cannot exceed `total_amount`.
- **SKU:** unique inside the shop, not across the platform.

## 2. Order creation

1. Look up the customer by normalized phone inside the shop. If found, reuse the record (and update name/address if the user changed them). If not, create it.
2. Check the plan limit (see section 4). If the limit is reached, reject with a clear message and an upgrade link.
3. Inside a transaction:
   - Allocate the order number: lock the tenant row, read `next_order_number`, format as `OB-` plus six digits, increment the counter.
   - Create the order with status `pending`.
   - Create the items, copying `product_name` and `unit_price` from the product.
   - Compute `subtotal`, `total_amount = subtotal + delivery_charge - discount`, and `cod_amount = total_amount - advance_paid`.
   - Write a history row (`null` to `pending`).
4. A pending order does **not** change stock.

Only `pending` orders can be edited. Editing re-computes totals.

## 3. Status lifecycle

```
pending -> confirmed -> shipped -> delivered
   |          |            \-----> returned
   \-> cancelled <-/
```

Allowed transitions (from `OrderStatus::allowedNext()`):

| From | To |
|---|---|
| pending | confirmed, cancelled |
| confirmed | shipped, cancelled |
| shipped | delivered, returned |
| delivered, returned, cancelled | none (final) |

Every transition goes through `OrderService::transition()`, which:
1. Rejects invalid transitions with a validation error.
2. Runs inside a transaction.
3. Applies the side effects below.
4. Sets the matching timestamp (`confirmed_at`, `shipped_at`, and so on).
5. Writes an `order_status_histories` row with the acting user (or `null` for system).

### Side effects

| Transition | Effect |
|---|---|
| pending to confirmed | Check stock for every item. If any product has too little stock, block and list the products. Otherwise deduct stock. |
| confirmed to cancelled | Restore stock. |
| pending to cancelled | No stock change. |
| confirmed to shipped | Only through `dispatch` (creates the shipment). |
| shipped to delivered | Set shipment `delivered_at`; create the COD settlement if `cod_amount > 0`. |
| shipped to returned | Increment `customers.returned_count`. The UI shows a checkbox "Add items back to stock" (default on); if checked, restore stock. |

Packing is not a status. `mark-packed` only sets `packed_at` on a confirmed order and lets the packer print the slip.

## 4. Plan limits

Seeded plans: Free (50 orders/month, 1 user), Basic (500, 3 users), Pro (unlimited, 10 users).

`PlanLimiter` provides:

- `ordersUsedThisMonth(Tenant)`: count orders created in the current calendar month (`Asia/Dhaka`), including cancelled ones
- `canCreateOrder(Tenant)`: false when the plan has an `order_limit` and usage has reached it
- `canAddUser(Tenant)`: false when the user count has reached `user_limit`
- `hasFeature(Tenant, string)`: reads `plans.features`

Enforcement:

- Order creation and user creation check the limiter in the service layer (not only in the UI).
- Courier dispatch requires the `courier` feature (Basic and Pro). On Free, show a locked state with an upgrade link.
- The dashboard "reports" section (charts and top products) requires the `reports` feature (Pro). The four headline metrics are available to all plans.
- Show usage on the billing page and a small usage line in the sidebar, for example `32 of 50 orders this month`.
- At 80% of the order limit, show a quiet notice in the layout.

### Billing and checkout (mock)

1. `/billing` lists the three plans, the current plan, and usage.
2. "Choose plan" opens a mock checkout page with the plan summary and a button "Pay ৳499 (sandbox)".
3. On confirm: mark the current subscription `cancelled`, create a new `active` subscription (`starts_on` today, `ends_on` one month later for paid plans), and set `payment_reference` to a generated `MOCK-` code.
4. Real bKash or SSLCommerz sandbox is a stretch goal. Keep checkout behind a `PaymentGateway` interface so it can be swapped.
5. A scheduled command `subscriptions:expire` (daily) downgrades expired paid subscriptions to Free.

## 5. Courier integration

### Dispatch flow

1. Preconditions: order is `confirmed`, no existing shipment, the plan has the `courier` feature.
2. `CourierManager` returns the driver for the chosen courier and tenant.
3. Call `createShipment($order)`.
4. In one transaction: create the `shipments` row (`delivery_status = in_transit`, `tracking_code`, `courier_response`, `dispatched_at`), then transition the order to `shipped`.
5. If the courier call fails, show the error and leave the order `confirmed`. Never leave an order `shipped` without a shipment.

### MockCourierDriver (default, always build first)

- `createShipment` returns a tracking code like `MOCK-` plus eight random characters.
- `fetchStatus` returns the simulated outcome stored in `courier_response['simulated']` (`delivered` or `returned`) if set; otherwise `in_transit`.
- On the order page, when the courier is `mock`, show two small buttons "Simulate delivered" and "Simulate returned". They write the simulated outcome and then run the same sync logic the scheduler uses. This makes the demo repeatable without a real courier.

### SteadfastDriver (optional, Phase 3 stretch)

- Credentials come from `courier_settings` (decrypted).
- **Verify every endpoint, header name, field, and status value against the official Steadfast API documentation before implementing.** Do not assume the details from memory.
- Map the courier's status values to `CourierStatus` in one place (a `match` in the driver). Treat any unknown value as `unknown` and do not change the order.
- Pathao (OAuth) and RedX are future work; the interface already supports them.

### Status sync

- Console command `shipments:sync`, scheduled every 10 minutes.
- It finds shipments whose order is `shipped`, and dispatches one `SyncShipmentStatus` job per shipment.
- The job sets the tenant context, asks the driver for the status, updates `delivery_status` and `last_synced_at`, and:
  - `delivered`: transition the order to `delivered` (system user)
  - `returned`: transition the order to `returned`
  - anything else: only update the shipment
- Manual buttons "Mark delivered" and "Mark returned" on shipped orders call the same service code, for sellers who deliver by their own rider.

## 6. COD reconciliation

Created automatically when an order becomes `delivered` and `cod_amount > 0`:

- `expected_amount = orders.cod_amount`
- `courier_fee = 0` (editable when recording payment)
- `received_amount = 0`, `status = pending`

Recording payment (`POST /cod/{settlement}/receive`) takes `received_amount`, `courier_fee`, `settled_on`, and an optional note:

- `net_expected = expected_amount - courier_fee`
- If `received_amount == net_expected`: `settled`
- If `received_amount < net_expected`: `short` (shows the missing amount)
- If `received_amount > net_expected`: `excess`

Fully prepaid orders (`cod_amount = 0`) create no settlement. Returned orders create none either.

The COD page shows:
- Summary strip: total pending, total short, total settled this month
- Table of settlements filterable by status and date, with order number, customer, expected, fee, received, difference, status
- Aging: highlight pending settlements older than 7 days

## 7. Customer return risk

- `customers.returned_count` increases on every `returned` transition.
- Threshold from `config('orderbhai.risk_threshold')`, default 2.
- On the order form, after the phone number is entered, call `/customers/lookup?phone=...`. If the customer exists, autofill name and address. If `returned_count >= threshold`, show a clear inline notice: "This customer has returned {n} orders. Confirm payment before shipping."
- Show the same notice on the order detail page and as a plain "Risk" label in the customers list.
- The notice never blocks the order; it informs the seller.

## 8. Dashboard metrics

All figures are for the current tenant, using the `Asia/Dhaka` timezone.

| Metric | Formula |
|---|---|
| Orders today | Count of orders created today |
| Sales this month | Sum of `total_amount` of orders with `delivered_at` in the current month |
| Pending COD | Sum of `expected_amount - courier_fee` of settlements with status `pending` |
| Low stock | Count of active products where `stock_qty <= low_stock_threshold` |
| Delivery success rate (30 days) | `delivered / (delivered + returned) * 100`, by `delivered_at` and `returned_at`; show "No data" if the denominator is 0 |
| Return rate (30 days) | `returned / (delivered + returned) * 100` |
| Orders per day (14 days) | Count of orders created per day, with zero-filled gaps (chart) |
| Top products (30 days) | Top 5 by summed quantity on delivered orders |
| Recent orders | Latest 8 orders |

The chart and top products require the `reports` plan feature.

## 9. Invoice and packing slip

Both are printable HTML pages (`print` layout, no navigation, black on white, A5-friendly).

- **Invoice:** shop name and address, order number and date, customer name, phone and address, item table (name, quantity, unit price, line total), subtotal, delivery charge, discount, total, advance paid, **amount to collect (COD)**.
- **Packing slip:** order number, customer name and phone, address, item list with quantities (no prices), tracking code if shipped, and a large "COD: ৳X" line.
- Both have a "Print" button that calls `window.print()`.

## 10. Super admin

- `/admin` shows: total shops, active shops, orders this month across the platform, subscription counts per plan, and estimated monthly revenue (sum of active paid plan prices).
- `/admin/tenants` lists shops with plan, order count, user count, status, and created date.
- On a shop page the super admin can change the plan, suspend or reactivate the shop, and see usage.
- The super admin never edits shop orders or products.
