# OrderBhai

OrderBhai is a multi-tenant Laravel SaaS built for Bangladeshi Facebook and Instagram sellers (F-commerce) to manage orders, courier dispatches, stock, and Cash-on-Delivery (COD) reconciliation from one monochrome workspace.

## Features

- **Public storefront:** Each enabled shop has a catalogue at /shop/{slug}, with product photos, an order form and signed order confirmations.
- **Delivery details:** Each order retains its recipient name, phone and address. Editing a pending order can change its own details. Changing the customer profile or placing another order does not change previous orders.

- **Multi-tenant workspaces:** Shared database with global `TenantScope`, `TenantContext` middleware, and server-side tenant isolation.
- **Role-based team access:** Owner, Manager, Staff, and Packer roles enforced with Laravel Policies and route middleware, plus a separate `/admin` area for the platform super admin.
- **Products & automatic stock:** SKU uniqueness per shop, low-stock threshold labels, soft deletes, stock deduction on order confirmation, and automatic restoration on cancellation or optional return restock.
- **Customers & return risk:** Bangladeshi phone normalization (`01XXXXXXXXX`), live phone lookup on order entry, and return-risk alerts when a customer's `returned_count` meets the configured threshold.
- **Order lifecycle & printing:** Sequential per-shop order numbers (`OB-000001`), server-side total/COD calculation, full status timeline, printable A5-friendly invoices, and price-free packing slips.
- **Courier dispatch & sync:** Steadfast, Pathao, RedX and a demo driver, manual delivery/return controls, simulation buttons for demos, `SyncShipmentStatus` queued job, and `shipments:sync` scheduled every 10 minutes.
- **COD reconciliation:** Automatic pending settlement creation on COD delivery, fee-aware `settled` / `short` / `excess` calculations, summary strip, and >7-day aging highlights.
- **Dashboard & plans:** `Asia/Dhaka` metrics, 14-day Chart.js bar chart and top products (Pro plan), server-enforced plan limits (`PlanLimiter`), Stripe and bKash checkout with administrator-managed settings, and daily `subscriptions:expire`.
- **Localization:** English and Bangla (`EN` / `বাংলা`) support for the landing page, navigation, order screens, and status badges.

## Tech Stack

- **Backend:** PHP 8.4.1+ (tested on 8.4.16), Laravel 13, MySQL 8+ (SQLite `:memory:` for tests), database queues, Laravel Scheduler
- **Frontend:** Blade templates, Tailwind CSS v3 (strict black-and-white palette), Alpine.js, Chart.js, Vite
- **Testing:** Pest 4

## Local setup

Check the CLI with `php -v` and `composer check-platform-reqs`. On Windows, the project launcher uses PhpWebStudy PHP 8.4.16 for one command, then restores the previous PATH and working directory. Set `ORDERBHAI_PHP_DIR` to use another compatible PHP installation.

```powershell
.\orderbhai.ps1 -v
.\orderbhai.ps1 composer check-platform-reqs
.\orderbhai.ps1 artisan migrate:status --no-interaction
.\orderbhai.ps1 vendor/bin/pest --compact
```

1. **Install dependencies:**
   ```sh
   composer install
   npm install
   npm run build
   ```

2. **Configure environment:**
   ```sh
   cp .env.example .env
   php artisan key:generate
   ```
   Update `.env` with your MySQL credentials (`DB_DATABASE=orderbhai`, `DB_USERNAME=root`, `DB_PASSWORD=...`), and keep `APP_TIMEZONE=Asia/Dhaka` and `QUEUE_CONNECTION=database`.

3. **Create a new local demo database and seed it:**
   ```sql
   CREATE DATABASE IF NOT EXISTS orderbhai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   ```sh
   php artisan migrate --seed
   ```

4. **Run the app:**
   ```sh
   php artisan serve
   ```
   For background jobs and scheduled tasks in production:
   ```sh
   php artisan queue:work --sleep=3 --tries=3
   php artisan schedule:work
   ```

5. **Run the test suite:**
   ```sh
   php artisan test
   ```

## Demo Credentials

Seeded by `PlanSeeder`, `SuperAdminSeeder`, `DemoTenantSeeder`, and `SecondTenantSeeder` (password for all accounts: `password`):

| Role | Email | Workspace |
|---|---|---|
| Super admin | `admin@orderbhai.test` | Platform (`/admin`) |
| Owner | `owner@orderbhai.test` | Demo Boutique (Basic plan) |
| Manager | `manager@orderbhai.test` | Demo Boutique |
| Staff | `staff@orderbhai.test` | Demo Boutique |
| Packer | `packer@orderbhai.test` | Demo Boutique |
| Second shop owner | `sadia@orderbhai.test` | Sadia Crafts |

## Screenshots

- Dashboard: `public/images/dashboard.png`
- Order detail: `public/images/order-detail.png`
- COD reconciliation: `public/images/cod.png`

## Operating an existing shop

Back up the database first. Use PHP 8.4.1 or newer and run php artisan migrate --force during a maintenance window. Never reset or seed a live database. The recipient migration copies the current customer details for existing orders. Check unshipped addresses where a profile previously changed. Restart long-lived queue workers after deployment.

Public deployments should use APP_ENV=production, APP_DEBUG=false and DEMO_MODE=false. Local mode allows demo login. Keep demo accounts and known demo passwords off public sites.

### Payments

Configure bKash or Stripe in Admin > Payments. Without an active configured gateway, paid checkout is unavailable. Simulated payments require a non-production environment, ALLOW_MOCK_PAYMENTS=true and the administrator's sandbox switch. Only enable these on a private demo instance. The mock courier is separate from payment simulation.

### Courier booking and recovery

Enable the intended provider using STEADFAST_ENABLED, PATHAO_ENABLED or REDX_ENABLED and configure shop credentials. Choose the live driver before dispatch. A booking reservation blocks repeat dispatch and cancellation while the courier responds. If the response is uncertain, check the invoice shown on the order against the courier portal. After five minutes, refresh the order as an owner or manager. Enter the existing tracking code if booked. Only release a reservation after the courier confirms no booking exists. If unsure, leave it reserved. Recovery does not call the booking API.

Run one scheduler and queue workers with a shared lock-capable cache. The ten-minute sync streams shipments in batches of 200. Scheduled runs use an overlap lock and queued jobs use a 30-minute uniqueness lock per shop and shipment.
