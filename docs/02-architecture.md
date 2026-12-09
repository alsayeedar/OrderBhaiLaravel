# 02. Architecture

## Stack

| Layer | Choice |
|---|---|
| Language / framework | PHP 8.3+, latest stable Laravel (12.x or newer) |
| Database | MySQL 8 (SQLite is fine for automated tests) |
| Frontend | Blade templates, Tailwind CSS, Alpine.js (no SPA) |
| Charts | Chart.js (one dashboard chart) |
| Auth scaffolding | Laravel Breeze (Blade stack), customized |
| Queue | `database` driver (no Redis needed for the MVP) |
| Scheduler | Laravel scheduler, driven by one cron entry |
| Tests | Pest (or PHPUnit if Pest is unavailable) |
| Build | Vite |

Why Blade and Alpine: the project has a five-week deadline and two developers. Server-rendered pages are faster to build and easier to test than an API plus SPA.

## Allowed packages

- `laravel/breeze` (dev), `pestphp/pest` and `pestphp/pest-plugin-laravel` (dev)
- `barryvdh/laravel-dompdf` only if PDF invoices are built (the MVP uses printable HTML, so this is optional)
- Frontend: `alpinejs`, `chart.js`, `tailwindcss`

Do not add Spatie permission, multi-tenancy packages, or admin-panel generators. Roles and tenancy are small enough to build by hand, and the code is part of what is graded.

## Folder structure

```
app/
  Enums/            OrderStatus, UserRole, ShipmentStatus, SettlementStatus, CourierStatus
  Http/
    Controllers/    thin controllers, grouped: Auth, Shop, Admin
    Middleware/     SetTenantContext, EnsureRole, EnsureSuperAdmin
    Requests/       Form Requests (validation lives here)
  Models/           Plan, Tenant, User, Subscription, Product, Customer, Order,
                    OrderItem, OrderStatusHistory, Shipment, CodSettlement, CourierSetting
  Models/Concerns/  BelongsToTenant
  Models/Scopes/    TenantScope
  Policies/         one per tenant-owned model
  Services/
    Tenancy/        TenantContext
    OrderService.php
    StockService.php
    PlanLimiter.php
    CodSettlementService.php
    DashboardService.php
    Courier/        CourierDriver (interface), CourierManager, MockCourierDriver,
                    SteadfastDriver (optional), DTOs
  Jobs/             SyncShipmentStatus
  Console/Commands/ SyncShipments
database/
  migrations/ seeders/ factories/
resources/views/
  layouts/ components/ auth/ dashboard/ orders/ products/ customers/
  cod/ team/ settings/ billing/ admin/ print/
tests/Feature/      TenantIsolationTest, OrderFlowTest, PlanLimitTest, CodTest, ...
```

## Multi-tenancy design

**Model:** one shared database. Every tenant-owned table has a `tenant_id` column. One user belongs to exactly one tenant. The super admin has `tenant_id = null` and `is_super_admin = true`.

### TenantContext

A small singleton that holds the current tenant ID for the request (or for a queued job).

```php
namespace App\Services\Tenancy;

class TenantContext
{
    private ?int $tenantId = null;

    public function set(?int $id): void { $this->tenantId = $id; }
    public function id(): ?int { return $this->tenantId; }
    public function has(): bool { return $this->tenantId !== null; }
}
```

Register it as a singleton in `AppServiceProvider`.

### TenantScope and trait

```php
namespace App\Models\Scopes;

use App\Services\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\{Builder, Model, Scope};

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $ctx = app(TenantContext::class);
        if ($ctx->has()) {
            $builder->where($model->getTable() . '.tenant_id', $ctx->id());
        }
    }
}
```

```php
namespace App\Models\Concerns;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Services\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function ($model) {
            $ctx = app(TenantContext::class);
            if (! $model->tenant_id && $ctx->has()) {
                $model->tenant_id = $ctx->id();
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
```

Use the trait on: `Product`, `Customer`, `Order`, `OrderItem`, `OrderStatusHistory`, `Shipment`, `CodSettlement`, `CourierSetting`, `Subscription`.

Do **not** use the trait on `User`. Login must look users up before a tenant is known. Team queries on `User` filter by `tenant_id` explicitly through a `Tenant::users()` relationship.

### Rules that keep this safe

1. `SetTenantContext` middleware runs after authentication. It sets the context from `auth()->user()->tenant_id`. It never reads a tenant ID from the request.
2. Super admin controllers call `->withoutGlobalScopes()` explicitly and only inside `/admin` routes.
3. Queued jobs and console commands have **no** request, so they must call `app(TenantContext::class)->set($tenantId)` at the start of `handle()` and clear it at the end.
4. Route model binding is scoped automatically by the global scope, so another shop's order ID returns 404.
5. Unique rules must include the tenant: `Rule::unique('products')->where('tenant_id', $tenantId)`.
6. A suspended tenant's users are logged out with a message by the middleware.

### Middleware

```php
class SetTenantContext
{
    public function handle($request, Closure $next)
    {
        $user = $request->user();
        if ($user && ! $user->is_super_admin) {
            if ($user->tenant->status === 'suspended') {
                auth()->logout();
                return redirect()->route('login')
                    ->withErrors(['email' => 'This shop is suspended. Contact support.']);
            }
            app(TenantContext::class)->set($user->tenant_id);
        }
        return $next($request);
    }
}
```

## Roles and authorization

- `users.role` is a string-backed enum `UserRole`: `owner`, `manager`, `staff`, `packer`.
- Authorization uses Laravel Policies plus a small `EnsureRole` middleware for route groups (`->middleware('role:owner,manager')`).
- The permission matrix in `01-product-overview.md` is the source of truth. Each policy method maps to one row.

## Enums

```php
enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    public function allowedNext(): array
    {
        return match ($this) {
            self::Pending   => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Shipped, self::Cancelled],
            self::Shipped   => [self::Delivered, self::Returned],
            default         => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedNext(), true);
    }
}
```

Create similar backed enums for `UserRole`, `SettlementStatus` (`pending`, `settled`, `short`, `excess`), and `CourierStatus` (`pending`, `in_transit`, `delivered`, `returned`, `cancelled`, `unknown`).

## Services (business logic lives here)

| Service | Responsibility |
|---|---|
| `OrderService` | Create orders, compute totals, change status, write history, call stock and risk logic |
| `StockService` | Check, deduct, and restore stock inside a transaction |
| `PlanLimiter` | Answer "can this shop create another order / add another user" and report usage |
| `CodSettlementService` | Create pending settlements on delivery; record received cash |
| `DashboardService` | All dashboard metrics (formulas in `04-business-rules.md`) |
| `CourierManager` | Return the right `CourierDriver` for a tenant and courier name |

All multi-step changes use `DB::transaction()`.

## Courier layer

```php
namespace App\Services\Courier;

interface CourierDriver
{
    public function name(): string;

    /** Create a parcel at the courier and return its tracking details. */
    public function createShipment(Order $order): ShipmentResult;

    /** Ask the courier for the current status of a parcel. */
    public function fetchStatus(Shipment $shipment): CourierStatus;
}
```

`ShipmentResult` is a small value object with `trackingCode` and `raw` (array). Details and the mock behavior are in `04-business-rules.md`.

## Routes outline

```
GET  /                         landing page with plans
GET  /register, /login         auth
GET  /dashboard                shop dashboard (owner, manager)

resource /products             (owner, manager write; staff, packer read)
resource /customers            (owner, manager, staff)
GET  /customers/lookup         JSON phone lookup used by order form
resource /orders               (create/edit by owner, manager, staff)
POST /orders/{order}/confirm
POST /orders/{order}/cancel
POST /orders/{order}/dispatch  (owner, manager)
POST /orders/{order}/mark-packed
POST /orders/{order}/mark-delivered | mark-returned   (manual, shipped orders)
GET  /orders/{order}/invoice | packing-slip           printable views

GET  /cod                      settlement list
POST /cod/{settlement}/receive record received cash

resource /team                 (owner)
GET/PUT /settings              shop profile and courier credentials (owner)
GET  /billing                  plans and usage (owner)
POST /billing/checkout/{plan}  mock checkout (owner)

GET  /admin                    super admin dashboard
GET  /admin/tenants            list, show, suspend, change plan
```

## Security checklist

- CSRF on every form; authorization on every controller action
- Courier API keys stored with Laravel's `encrypted` cast, never shown in full
- Mass assignment protected with explicit `$fillable`
- Rate limit login and registration
- Validation through Form Requests only
- Escape all output (Blade `{{ }}`); never use `{!! !!}` on user input

## Localization

Use Laravel localization (`lang/en`, `lang/bn`). All UI strings go through `__()` from the start so a Bangla file can be added later without refactoring. Full Bangla translation is a stretch goal.

## Environment

```
APP_NAME=OrderBhai
APP_TIMEZONE=Asia/Dhaka
DB_CONNECTION=mysql
QUEUE_CONNECTION=database
COURIER_DEFAULT=mock
```

Set the app timezone to `Asia/Dhaka` so "today" and "this month" match the seller's day.
