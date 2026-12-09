<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\ProfileController;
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

    Route::middleware('role:owner')->group(function () {
        Route::get('/team', [TeamController::class, 'index'])->name('team.index');
        Route::post('/team', [TeamController::class, 'store'])->name('team.store');
        Route::patch('/team/{member}', [TeamController::class, 'update'])->name('team.update');
        Route::delete('/team/{member}', [TeamController::class, 'destroy'])->name('team.destroy');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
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
