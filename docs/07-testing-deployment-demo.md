# 07. Testing, Deployment, and Demo

## Testing strategy

Use Pest (or PHPUnit) with the `RefreshDatabase` trait. Tests run against SQLite in memory or a separate MySQL test database. Use factories and the seeded plans.

### Must-pass automated tests

| Area | What to prove |
|---|---|
| Tenant isolation | Shop A cannot list, view, edit, delete, or count anything from shop B: users, products, customers, orders, shipments, settlements, courier settings. Route model binding returns 404 for another shop's IDs. Jobs and commands only touch the tenant they set. |
| Authorization | Each role can and cannot do exactly what the permission matrix says (one test per row, with a data provider). Super admin routes reject normal users. |
| Registration | Creates tenant, owner, and Free subscription in one transaction; rolls back if any step fails. |
| Orders | Totals, order numbers per shop, edit only while pending, phone normalization and validation. |
| Status flow | Every allowed transition works; every other transition is rejected; history rows are written. |
| Stock | Confirm deducts; insufficient stock blocks; cancel after confirm restores; returned restocks only when requested; stock never goes below zero (including concurrent confirms, tested with a transaction and lock). |
| Plan limits | Order limit and user limit are enforced on the server; Pro is unlimited; feature gates for courier and reports. |
| Courier | Mock dispatch, failure leaves the order confirmed, sync moves the order, credentials are encrypted at rest. |
| COD | Settlement creation rules, settled, short, and excess calculations with fees. |
| Dashboard | Known fixture produces known numbers; no other shop's data leaks in. |
| Billing | Mock checkout creates a new active subscription and cancels the old one; expiry command downgrades correctly. |

### Manual QA checklist

- Register a fresh shop on a phone-size screen and complete the first order.
- Try every role by logging in with the seeded accounts and check the menu and blocked pages.
- Paste an invalid phone number and an over-length address; check the error messages.
- Try opening another shop's order URL while logged in; expect a 404.
- Hit the plan limit; check the notice and upgrade path.
- Print an invoice and a packing slip.
- Run the design QA grep from `05-ui-design-guide.md`.

## Seeded accounts (development and demo only)

| Role | Email | Password |
|---|---|---|
| Super admin | `admin@orderbhai.test` | `password` |
| Owner (Demo Boutique) | `owner@orderbhai.test` | `password` |
| Manager | `manager@orderbhai.test` | `password` |
| Staff | `staff@orderbhai.test` | `password` |
| Packer | `packer@orderbhai.test` | `password` |

Change or remove these accounts before any real production use.

## Deployment

A single Linux VPS is enough (Ubuntu 22.04 or 24.04).

1. **Server packages:** Nginx, PHP 8.3 with `fpm, mysql, mbstring, xml, curl, zip, bcmath, intl`, MySQL 8, Composer, Node.js 20+, Supervisor, Git.
2. **Code:** clone the repository to `/var/www/orderbhai`, then:
   ```
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   cp .env.example .env && php artisan key:generate
   ```
3. **Environment:** set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, database credentials, `APP_TIMEZONE=Asia/Dhaka`, `QUEUE_CONNECTION=database`, `COURIER_DEFAULT=mock`.
4. **Database and caches:**
   ```
   php artisan migrate --force
   php artisan db:seed --force      # first deploy only, for demo data
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
5. **Permissions:** the web user owns `storage` and `bootstrap/cache`.
6. **Nginx:** point the root to `/var/www/orderbhai/public`, use the standard Laravel `try_files $uri $uri/ /index.php?$query_string;` rule, and pass PHP to `php8.3-fpm`.
7. **Queue worker (Supervisor):** run `php artisan queue:work --sleep=3 --tries=3 --max-time=3600` and keep it alive.
8. **Scheduler:** add one cron line for the web user:
   ```
   * * * * * cd /var/www/orderbhai && php artisan schedule:run >> /dev/null 2>&1
   ```
9. **HTTPS:** issue a certificate with Let's Encrypt (Certbot) and redirect HTTP to HTTPS.
10. **Smoke test:** register a shop, create an order, dispatch with the mock courier, simulate delivery, record the COD payment.

Shared hosting with cPanel also works if it supports PHP 8.3 and cron: upload the project, point the document root to `public/`, and replace the queue worker with a cron entry running `php artisan queue:work --stop-when-empty` every minute.

**Updating:** `git pull`, `composer install --no-dev`, `npm ci && npm run build`, `php artisan migrate --force`, re-run the cache commands, and `php artisan queue:restart`.

## Demo script (five minutes)

1. **Landing page:** explain the problem in one sentence and point to the plans.
2. **Register** a new shop live; show the empty workspace and the Free plan usage line.
3. **Add two products** (one with low stock) and show the low-stock label.
4. **Create an order** for a new customer: type the phone, enter the address, add items, set delivery charge and advance; show live totals and the "To collect" amount.
5. **Confirm the order:** show stock dropping and the timeline.
6. **Create a second order** for a seeded customer with past returns to show the risk notice.
7. **Switch to the demo shop** (already seeded): open a confirmed order, **send to courier**, copy the tracking code, then **simulate delivered**.
8. **COD page:** a pending settlement appears; **record payment** with a courier fee, and show the status change.
9. **Dashboard:** orders per day, sales this month, pending COD, delivery success and return rates.
10. **Plan limit:** show a Free shop at its limit, upgrade through the mock checkout, create another order.
11. **Super admin:** tenants, plans, suspend and reactivate a shop.
12. **Close** with the architecture in one line: shared database with tenant scoping, role policies, service layer, courier driver interface, queue and scheduler.

Rehearse twice with the seeded data. Keep a second browser profile logged in as the demo owner and another as super admin to avoid login time.

## Submission checklist

- Source code in a Git repository with a clean history
- `README.md`: purpose, features, tech stack, setup steps, demo credentials, screenshots
- Schema diagram (ERD), updated if the implementation differs from the submitted version
- Live URL (if deployed) and a short demo video as a backup
- A one-page architecture summary: multi-tenancy approach, roles, plans, courier layer, jobs
- Test results (`php artisan test` output) and a short note on what is mock versus real
- A list of stretch features not built, to show a planned roadmap

## Known limitations to state honestly

- Courier integration uses a mock driver unless the Steadfast driver was completed and tested with real credentials
- Subscription payments are simulated unless a gateway sandbox was added
- SMS notifications are not live
- Bangla covers the main screens only (unless fully translated)
- One shop per user account; no cross-shop reporting for sellers
