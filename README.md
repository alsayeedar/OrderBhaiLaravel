# OrderBhai

OrderBhai is a multi-tenant Laravel SaaS built for Bangladeshi Facebook and Instagram sellers (F-commerce) to manage orders, courier dispatches, stock, and Cash-on-Delivery (COD) reconciliation from one monochrome workspace.

## Features

- **Multi-tenant workspaces:** Shared database with global `TenantScope`, `TenantContext` middleware, and server-side tenant isolation.
- **Role-based team access:** Owner, Manager, Staff, and Packer roles enforced with Laravel Policies and route middleware, plus a separate `/admin` area for the platform super admin.
- **Products & automatic stock:** SKU uniqueness per shop, low-stock threshold labels, soft deletes, stock deduction on order confirmation, and automatic restoration on cancellation or optional return restock.
- **Customers & return risk:** Bangladeshi phone normalization (`01XXXXXXXXX`), live phone lookup on order entry, and return-risk alerts when a customer's `returned_count` meets the configured threshold.
- **Order lifecycle & printing:** Sequential per-shop order numbers (`OB-000001`), server-side total/COD calculation, full status timeline, printable A5-friendly invoices, and price-free packing slips.
- **Courier dispatch & sync:** Unified `CourierDriver` interface with `MockCourierDriver`, manual delivery/return controls, simulation buttons for demos, `SyncShipmentStatus` queued job, and `shipments:sync` scheduled every 10 minutes.
- **COD reconciliation:** Automatic pending settlement creation on COD delivery, fee-aware `settled` / `short` / `excess` calculations, summary strip, and >7-day aging highlights.
- **Dashboard & plans:** `Asia/Dhaka` metrics, 14-day Chart.js bar chart and top products (Pro plan), server-enforced plan limits (`PlanLimiter`), mock checkout behind `PaymentGateway`, and daily `subscriptions:expire`.
- **Localization:** English and Bangla (`EN` / `বাংলা`) support for the landing page, navigation, order screens, and status badges.

## Tech Stack

- **Backend:** PHP 8.4+, Laravel 13, MySQL 8+ (SQLite `:memory:` for tests), database queues, Laravel Scheduler
- **Frontend:** Blade templates, Tailwind CSS v3 (strict black-and-white palette), Alpine.js, Chart.js, Vite
- **Testing:** Pest 4

## Quick Setup (Under 10 Minutes)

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

3. **Create the database, migrate, and seed demo data:**
   ```sql
   CREATE DATABASE IF NOT EXISTS orderbhai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   ```sh
   php artisan migrate:fresh --seed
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

## Known Limitations & Roadmap

- Courier dispatch currently runs with `MockCourierDriver` (`SteadfastDriver`, Pathao OAuth, and RedX are planned next behind `CourierDriver`).
- Subscription checkout uses `MockPaymentGateway` (`bKash` and `SSLCommerz` sandboxes are planned behind `PaymentGateway`).
- SMS notifications, bulk CSV import, and Messenger chat parsing are stretch items outside the MVP.
