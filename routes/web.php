<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminPaymentController;
use App\Http\Controllers\Admin\AdminPlanController;
use App\Http\Controllers\Admin\AdminSubscriptionController;
use App\Http\Controllers\Admin\AdminSystemController;
use App\Http\Controllers\Admin\AdminTenantController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\DemoLoginController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\StorefrontController;
use App\Http\Controllers\Shop\BillingController;
use App\Http\Controllers\Shop\CodController;
use App\Http\Controllers\Shop\CourierController;
use App\Http\Controllers\Shop\CustomerController;
use App\Http\Controllers\Shop\OrderController;
use App\Http\Controllers\Shop\ProductController;
use App\Http\Controllers\Shop\SettingsController;
use App\Http\Controllers\Shop\TeamController;
use App\Services\DashboardService;
use App\Services\PlanLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');
Route::post('/demo-login', DemoLoginController::class)->name('demo.login');

Route::prefix('shop/{tenant:slug}')->name('storefront.')->group(function () {
    Route::get('/', [StorefrontController::class, 'show'])->name('show');
    Route::post('/captcha', [StorefrontController::class, 'refreshCaptcha'])
        ->middleware('throttle:20,1')
        ->name('captcha');
    Route::post('/orders', [StorefrontController::class, 'storeOrder'])
        ->middleware('throttle:6,1')
        ->name('orders.store');
    Route::get('/orders/{orderNumber}/confirmation', [StorefrontController::class, 'confirmation'])
        ->middleware('signed')
        ->name('confirmation');
});

Route::get('/styleguide', function () {
    abort_unless(app()->environment(['local', 'testing']), 404);

    return view('styleguide');
})->name('styleguide');

Route::middleware(['auth', 'tenant'])->group(function () {
    Route::get('/dashboard', function (Request $request, DashboardService $dashboardService, PlanLimiter $planLimiter) {
        $user = $request->user();

        if ($user->is_super_admin) {
            return redirect()->route('admin.dashboard');
        }

        $tenant = $user->tenant;
        $canViewDashboard = $user->hasRole('owner', 'manager');

        return view('dashboard', [
            'tenant' => $tenant,
            'plan' => $tenant?->currentPlan(),
            'metrics' => $canViewDashboard ? $dashboardService->metrics($tenant) : null,
            'staffQueue' => ! $canViewDashboard ? $dashboardService->staffWorkspace($tenant) : null,
            'canViewReports' => $canViewDashboard && $planLimiter->hasFeature($tenant, 'reports'),
        ]);
    })->name('dashboard');

    // Products (write: owner, manager; read: all shop roles)
    Route::middleware('role:owner,manager')->group(function () {
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::match(['put', 'patch'], '/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::patch('/products/{product}/toggle', [ProductController::class, 'toggle'])->name('products.toggle');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    });
    Route::middleware('role:owner,manager,staff,packer')->group(function () {
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    });

    // Customers (owner, manager, staff)
    Route::middleware('role:owner,manager,staff')->group(function () {
        Route::get('/customers/lookup', [CustomerController::class, 'lookup'])->name('customers.lookup');
        Route::resource('customers', CustomerController::class)->except(['show', 'destroy']);
    });

    // Orders
    Route::middleware('role:owner,manager,staff')->group(function () {
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::match(['put', 'patch'], '/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
        Route::post('/orders/{order}/confirm', [OrderController::class, 'confirm'])->name('orders.confirm');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    });
    Route::middleware('role:owner,manager')->group(function () {
        Route::get('/orders/batch', [CourierController::class, 'batch'])->name('orders.batch');
        Route::get('/orders/{order}/courier-lookup', [CourierController::class, 'lookup'])->middleware('throttle:90,1')->name('orders.lookup');
        Route::post('/orders/{order}/refresh-tracking', [CourierController::class, 'refresh'])->middleware('throttle:15,1')->name('orders.refresh');
        Route::post('/orders/{order}/resolve-booking', [OrderController::class, 'resolveBooking'])->name('orders.resolve-booking');
        Route::post('/orders/{order}/dispatch', [OrderController::class, 'dispatchCourier'])->name('orders.dispatch');
        Route::post('/orders/{order}/mark-delivered', [OrderController::class, 'markDelivered'])->name('orders.mark-delivered');
        Route::post('/orders/{order}/mark-returned', [OrderController::class, 'markReturned'])->name('orders.mark-returned');
        Route::post('/orders/{order}/simulate', [OrderController::class, 'simulateCourier'])->name('orders.simulate');

        Route::get('/cod', [CodController::class, 'index'])->name('cod.index');
        Route::post('/cod/{settlement}/receive', [CodController::class, 'receive'])->name('cod.receive');
    });
    Route::middleware('role:owner,manager,staff,packer')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/mark-packed', [OrderController::class, 'markPacked'])->name('orders.mark-packed');
        Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
        Route::get('/orders/{order}/packing-slip', [OrderController::class, 'packingSlip'])->name('orders.packing-slip');
    });

    // Owner-only shop administration
    Route::middleware('role:owner')->group(function () {
        Route::get('/team', [TeamController::class, 'index'])->name('team.index');
        Route::post('/team', [TeamController::class, 'store'])->name('team.store');
        Route::patch('/team/{member}', [TeamController::class, 'update'])->name('team.update');
        Route::delete('/team/{member}', [TeamController::class, 'destroy'])->name('team.destroy');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::get('/settings/slug-availability', [SettingsController::class, 'checkSlugAvailability'])
            ->middleware('throttle:30,1')
            ->name('settings.slug.check');
        Route::put('/settings/slug', [SettingsController::class, 'updateSlug'])->name('settings.slug.update');
        Route::post('/settings/couriers/{provider}/test', [CourierController::class, 'connection'])->whereIn('provider', ['steadfast', 'pathao', 'redx'])->middleware('throttle:10,1')->name('settings.couriers.test');
        Route::put('/settings/couriers', [SettingsController::class, 'updateCouriers'])->name('settings.couriers.update');
        Route::put('/settings/storefront', [SettingsController::class, 'updateStorefront'])->name('settings.storefront.update');

        Route::delete('/billing/scheduled', [BillingController::class, 'cancelScheduled'])->name('billing.cancel-scheduled');
        Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
        Route::get('/billing/checkout/{plan}', [BillingController::class, 'checkout'])->name('billing.checkout');
        Route::post('/billing/checkout/{plan}', [BillingController::class, 'processCheckout'])->name('billing.checkout.process');
        Route::get('/billing/stripe/callback/{transaction:merchant_invoice}', [BillingController::class, 'stripeCallback'])->name('billing.stripe.callback');
        Route::get('/billing/stripe/cancel/{transaction:merchant_invoice}', [BillingController::class, 'stripeCancel'])->name('billing.stripe.cancel');
        Route::get('/billing/bkash/callback', [BillingController::class, 'bkashCallback'])->name('billing.bkash.callback');
    });
});

Route::middleware(['auth', 'super_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/tenants', [AdminTenantController::class, 'index'])->name('tenants.index');
    Route::get('/tenants/{tenant}', [AdminTenantController::class, 'show'])->name('tenants.show');
    Route::post('/tenants/{tenant}/plan', [AdminTenantController::class, 'changePlan'])->name('tenants.plan');
    Route::post('/tenants/{tenant}/suspend', [AdminTenantController::class, 'suspend'])->name('tenants.suspend');
    Route::post('/tenants/{tenant}/reactivate', [AdminTenantController::class, 'reactivate'])->name('tenants.reactivate');

    Route::get('/plans', [AdminPlanController::class, 'index'])->name('plans.index');
    Route::post('/plans', [AdminPlanController::class, 'store'])->name('plans.store');
    Route::get('/plans/{plan}/edit', [AdminPlanController::class, 'edit'])->name('plans.edit');
    Route::put('/plans/{plan}', [AdminPlanController::class, 'update'])->name('plans.update');
    Route::patch('/plans/{plan}/toggle', [AdminPlanController::class, 'toggle'])->name('plans.toggle');

    Route::get('/subscriptions', [AdminSubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::post('/subscriptions/expire', [AdminSubscriptionController::class, 'expire'])->name('subscriptions.expire');

    Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
    Route::put('/payments', [AdminPaymentController::class, 'update'])->name('payments.update');

    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');

    Route::get('/system', [AdminSystemController::class, 'index'])->name('system.index');
    Route::post('/system/sync-shipments', [AdminSystemController::class, 'syncShipments'])->name('system.sync-shipments');
    Route::post('/system/retry-failed', [AdminSystemController::class, 'retryFailed'])->name('system.retry-failed');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
