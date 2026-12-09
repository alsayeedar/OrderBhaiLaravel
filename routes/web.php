<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Shop\CustomerController;
use App\Http\Controllers\Shop\OrderController;
use App\Http\Controllers\Shop\ProductController;
use App\Http\Controllers\Shop\SettingsController;
use App\Http\Controllers\Shop\TeamController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/styleguide', function () {
    abort_unless(app()->environment(['local', 'testing']), 404);

    return view('styleguide');
})->name('styleguide');

Route::middleware(['auth', 'tenant'])->group(function () {
    Route::get('/dashboard', function (Request $request) {
        if ($request->user()->is_super_admin) {
            return redirect()->route('admin.dashboard');
        }

        return view('dashboard', [
            'tenant' => $request->user()->tenant,
            'plan' => $request->user()->tenant?->currentPlan(),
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
        Route::post('/orders/{order}/dispatch', [OrderController::class, 'dispatchCourier'])->name('orders.dispatch');
        Route::post('/orders/{order}/mark-delivered', [OrderController::class, 'markDelivered'])->name('orders.mark-delivered');
        Route::post('/orders/{order}/mark-returned', [OrderController::class, 'markReturned'])->name('orders.mark-returned');
        Route::post('/orders/{order}/simulate', [OrderController::class, 'simulateCourier'])->name('orders.simulate');
    });
    Route::middleware('role:owner,manager,staff,packer')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/mark-packed', [OrderController::class, 'markPacked'])->name('orders.mark-packed');
    });

    // Owner-only shop administration
    Route::middleware('role:owner')->group(function () {
        Route::get('/team', [TeamController::class, 'index'])->name('team.index');
        Route::post('/team', [TeamController::class, 'store'])->name('team.store');
        Route::patch('/team/{member}', [TeamController::class, 'update'])->name('team.update');
        Route::delete('/team/{member}', [TeamController::class, 'destroy'])->name('team.destroy');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::put('/settings/couriers', [SettingsController::class, 'updateCouriers'])->name('settings.couriers.update');
    });
});

Route::middleware(['auth', 'super_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
