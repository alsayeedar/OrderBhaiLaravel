# 06. Build Phases

Six phases cover the five-week MVP. Finish and verify each phase before starting the next. Every phase ends with a working app that can be demoed.

| Phase | Focus | Week |
|---|---|---|
| 0 | Project setup and design foundation | Week 1, days 1-2 |
| 1 | Auth, tenancy, roles, team | Week 1, days 3-7 |
| 2 | Products, customers, orders, stock | Week 2 |
| 3 | Courier dispatch and shipment tracking | Week 3 |
| 4 | COD reconciliation, dashboard, plans and billing, super admin | Week 4 |
| 5 | Invoices, polish, testing, deployment, demo prep | Week 5 |

Each phase has a ready-to-use agent prompt at its end.

---

## Phase 0: Setup and design foundation

**Goal:** an empty but correctly configured Laravel app with the design system in place.

**Tasks**
1. Create the project: `composer create-project laravel/laravel orderbhai`. Initialize git and make the first commit.
2. Configure `.env`: MySQL database, `APP_NAME=OrderBhai`, `APP_TIMEZONE=Asia/Dhaka`, `QUEUE_CONNECTION=database`.
3. Install Breeze with the Blade stack: `composer require laravel/breeze --dev` then `php artisan breeze:install blade`. Install Pest.
4. Run `php artisan queue:table` and `php artisan migrate`.
5. Apply `05-ui-design-guide.md`: Tailwind tokens, remove all shadows and colors, load Geist and Noto Sans Bengali, add Alpine.js.
6. Replace the Breeze layouts with: a guest layout, an app layout (sidebar plus content), and a print layout.
7. Build the base Blade components listed in the design guide: button, input, select, textarea, label, field-error, badge, table, modal, notice, stat, page-header, empty-state, money.
8. Add `config/orderbhai.php` with `risk_threshold => 2`, `currency_symbol => '৳'`.
9. Create the folder structure from `02-architecture.md` (empty classes where needed).
10. Add a `/styleguide` route (local environment only) that renders every component, so the design can be reviewed.

**Acceptance criteria**
- `php artisan serve` shows a styled landing page and a login page in black and white.
- `/styleguide` shows all components with no shadows and no colors.
- The design QA grep from the design guide returns nothing.
- Pages render correctly at 375px width.

**Agent prompt**
```
Do Phase 0 from docs/06-phases.md. Follow docs/02-architecture.md for structure and
docs/05-ui-design-guide.md for all styling. Do not build any business features yet.
When finished, summarize and wait for approval.
```

---

## Phase 1: Authentication, tenancy, roles, team

**Goal:** a seller can register a shop, log in, and manage team members, with full tenant isolation.

**Tasks**
1. Create migrations and models for `plans`, `tenants`, `users` (modified), `subscriptions`, following `03-database.md`.
2. Create `PlanSeeder`, `SuperAdminSeeder`, and the first version of `DemoTenantSeeder` (shop and users only).
3. Build `TenantContext`, `TenantScope`, `BelongsToTenant`, and `SetTenantContext` exactly as in `02-architecture.md`. Register the middleware for all authenticated shop routes.
4. Customize registration: one form with shop name, owner name, email, phone, and password. In one transaction create the tenant (with a unique slug), the owner user, and an active Free subscription. Log the owner in and redirect to the dashboard.
5. Add the `UserRole` enum, `EnsureRole` middleware, and `EnsureSuperAdmin` middleware.
6. Build the app shell: sidebar with role-based items, plan usage line (placeholder values for now), and the user menu.
7. Build Team management (owner only): list members, add a member (name, email, role, temporary password), change role, remove member. Enforce `user_limit` through `PlanLimiter::canAddUser()` (create `PlanLimiter` now with the user part).
8. Build Settings (owner only): shop name, phone, address.
9. Redirect the super admin to a placeholder `/admin` page after login.
10. Handle suspended shops in the middleware.

**Tests (write now)**
- Registering creates a tenant, an owner, and a Free subscription.
- `TenantIsolationTest`: a user from shop A cannot list, view, update, or delete team members or any model of shop B (use the second seeded tenant). Cover the models that exist so far and extend the test in later phases.
- Role middleware blocks a packer from `/team`.
- Adding a second user on the Free plan fails with a clear message.

**Acceptance criteria**
- Two seeded shops cannot see each other's data under any route.
- Role-based menu and access work for all four roles.
- A suspended shop's users cannot log in.

**Agent prompt**
```
Do Phase 1 from docs/06-phases.md. Use docs/02-architecture.md for the tenancy code and
docs/03-database.md for tables. Write the listed tests in this phase, including the
tenant isolation test. Stop and summarize when all acceptance criteria pass.
```

---

## Phase 2: Products, customers, orders, stock

**Goal:** a shop can manage products and customers and take orders through the full status flow, with stock handled automatically.

**Tasks**
1. Migrations, models, factories, and policies for `products`, `customers`, `orders`, `order_items`, `order_status_histories`. Add the `OrderStatus` enum.
2. Products CRUD with search, an "active" toggle, soft delete, and a low-stock label. Owner and manager write; staff and packer read.
3. Customers CRUD with phone normalization and a lookup endpoint `/customers/lookup?phone=` returning JSON.
4. `StockService` (check, deduct, restore) and `OrderService` (create, update pending, transition) following `04-business-rules.md` sections 2 and 3.
5. Order create and edit form from the design guide: live customer lookup, risk notice, item rows added with Alpine.js, live totals, server-side recomputation.
6. Orders list with status tabs, counts, search, and pagination (20 per page).
7. Order detail page with actions by status and role: Confirm, Cancel, Mark packed. (Dispatch, Delivered, and Returned come in Phase 3.) Include the status timeline.
8. Per-shop order numbers using `tenants.next_order_number` with a row lock.
9. `PlanLimiter::canCreateOrder()` and the order-limit check on creation, with the "limit reached" notice and upgrade link.
10. Expand the demo seeder: products, customers, and orders in pending, confirmed, and cancelled states.

**Tests**
- Order totals: `total = subtotal + delivery - discount`, `cod = total - advance`.
- Order numbers are sequential per shop and independent between shops.
- Confirming deducts stock; insufficient stock blocks with a list of products.
- Cancelling a confirmed order restores stock; cancelling a pending order does not change stock.
- Invalid transitions are rejected (for example, pending to delivered).
- Free plan: the 51st order in a month is blocked.
- Extend `TenantIsolationTest` to products, customers, and orders (including route model binding returning 404).

**Acceptance criteria**
- A full pending to confirmed to cancelled flow works from the UI with correct stock changes.
- The order form works on a 375px screen.
- All Phase 1 and Phase 2 tests pass.

**Agent prompt**
```
Do Phase 2 from docs/06-phases.md. Business rules are in docs/04-business-rules.md
sections 1 to 4 and 7. Put logic in OrderService and StockService, not controllers.
Write the listed tests, run the full test suite, and summarize.
```

---

## Phase 3: Courier dispatch and shipment tracking

**Goal:** confirmed orders can be sent to a courier, tracked, and automatically moved to delivered or returned.

**Tasks**
1. Migrations and models for `shipments` and `courier_settings`. Add the `CourierStatus` enum.
2. Build `CourierDriver`, `ShipmentResult`, `CourierManager`, and `MockCourierDriver` as specified in `04-business-rules.md` section 5.
3. Settings: a "Couriers" section for the owner to store API keys (encrypted cast, masked in the UI) and choose the default courier. Default is `mock`.
4. Dispatch action on confirmed orders (owner and manager): choose courier, create the shipment, move the order to `shipped`, all in one transaction. Gate with the `courier` plan feature and show the upgrade state on Free.
5. Shipment block on the order detail page: courier, tracking code, status, last sync, and the two "Simulate" buttons for the mock courier.
6. Manual "Mark delivered" and "Mark returned" actions on shipped orders, using `OrderService::transition()`.
7. `SyncShipments` command and `SyncShipmentStatus` job; schedule every 10 minutes. The job must set and clear the tenant context.
8. Returned transition: increment `customers.returned_count` and show the "Add items back to stock" option.
9. Customers list shows the "Risk" label; the order form and detail page show the risk notice.
10. Expand the seeder with shipped, delivered, and returned orders.
11. **Optional stretch:** `SteadfastDriver`. Verify the official Steadfast API documentation first, as noted in the business rules.

**Tests**
- Dispatch creates a shipment and moves the order to shipped; a failing driver leaves the order confirmed.
- The sync job updates a shipment and moves the order to delivered or returned, scoped to the right tenant.
- Free plan cannot dispatch.
- A returned order increments the customer's `returned_count`, and restock works when the checkbox is on.
- Tenant isolation extended to shipments and courier settings.

**Acceptance criteria**
- Demo path works: confirm, dispatch, simulate delivered (and a second order simulate returned).
- Courier credentials never appear in full in any response or page.
- `php artisan schedule:list` shows the sync command.

**Agent prompt**
```
Do Phase 3 from docs/06-phases.md. Implement the mock courier first and make the dispatch
and sync flows fully work with it. Only add SteadfastDriver if everything else is done,
and verify its API from the official documentation. Write the listed tests and summarize.
```

---

## Phase 4: COD, dashboard, plans and billing, super admin

**Goal:** the money side of the product plus the SaaS layer.

**Tasks**
1. Migration and model for `cod_settlements` and the `SettlementStatus` enum.
2. `CodSettlementService`: create a pending settlement when an order is delivered (hook into the delivered transition) and record received cash per `04-business-rules.md` section 6.
3. COD page: summary strip, filterable table, "Record payment" modal, highlight for pending older than 7 days.
4. `DashboardService` and the dashboard page with all metrics from section 8 of the business rules. Chart.js bar chart in black. Gate the chart and top products behind the `reports` feature (Pro), with an upgrade state.
5. Finish `PlanLimiter` (usage numbers, `hasFeature`, the 80% notice) and show usage in the sidebar.
6. Billing page, mock checkout, and subscription changes behind a `PaymentGateway` interface. Add the `subscriptions:expire` scheduled command.
7. Super admin area: dashboard stats, tenants list, tenant detail with change plan, suspend, and reactivate.
8. Seed the demo shop with delivered orders and settlements in pending, settled, and short states.

**Tests**
- Delivery creates a pending settlement with the right expected amount; prepaid and returned orders create none.
- Recording payment sets `settled`, `short`, or `excess` correctly, including with a courier fee.
- Dashboard metrics return correct numbers for a known fixture, and exclude other shops' data.
- Plan upgrade changes limits immediately; downgrading below current usage does not delete data.
- Super admin can suspend a shop; regular users cannot reach `/admin`.

**Acceptance criteria**
- The full demo story in `01-product-overview.md` runs end to end.
- Hitting the Free limit, upgrading, and continuing works without errors.
- Dashboard numbers match the data seen in the orders and COD pages.

**Agent prompt**
```
Do Phase 4 from docs/06-phases.md. Formulas are in docs/04-business-rules.md sections 4, 6,
8 and 10. All figures must be tenant-scoped and use the Asia/Dhaka timezone.
Write the listed tests, run the full suite, and summarize.
```

---

## Phase 5: Invoices, polish, testing, deployment, demo prep

**Goal:** a reliable, presentable, deployed product.

**Tasks**
1. Printable invoice and packing slip pages with print styles (section 9 of the business rules).
2. Landing page built exactly as specified in `08-landing-page-design.md`: hero with the interactive order demo, all sections, plans from the database, English and Bangla copy, real screenshots of the seeded shop, and the Lighthouse targets.
3. Empty states, validation messages, and toasts reviewed against the writing rules in the design guide.
4. Bangla: move all UI strings to `lang/en` and add `lang/bn` for the main navigation, order screens, and status names, plus a language switcher in the settings. Stretch: full translation.
5. Performance: add missing indexes, eager-load relations, and remove N+1 queries on the orders list and dashboard.
6. Run the design QA grep and the 375px check on every page.
7. Security pass: review policies on every route, mass assignment, rate limits, and encrypted keys.
8. Final test suite review; add any missing coverage for the rules in `04-business-rules.md`.
9. Deployment as described in `07-testing-deployment-demo.md`, with seeded demo data.
10. Write the repository `README.md` (setup steps, demo credentials, features, tech stack, screenshots) and finish the demo script.

**Acceptance criteria**
- `php artisan migrate:fresh --seed` then `php artisan test` is fully green.
- The deployed site runs the demo story without errors.
- The README lets a new person run the project in under ten minutes.

**Agent prompt**
```
Do Phase 5 from docs/06-phases.md. Build the landing page from docs/08-landing-page-design.md. Then walk through docs/07-testing-deployment-demo.md
and report anything in the checklist that is not satisfied.
```

---

## Stretch backlog (only after Phase 5 is approved)

1. Real bKash or SSLCommerz sandbox payments for subscriptions
2. Steadfast, Pathao, and RedX drivers with real credentials
3. Paste-a-chat order parser for Bangla and Banglish messages
4. Live SMS notifications (order confirmed, dispatched)
5. Cost price per product and a profit report
6. Bulk order import from CSV and CSV export of orders
7. Public order tracking page with a shareable link
8. Cross-shop blacklist using hashed phone numbers
