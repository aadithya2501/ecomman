<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Catalogue\CategoryController;
use App\Http\Controllers\Catalogue\ItemController;
use App\Http\Controllers\Catalogue\ItemImportController;
use App\Http\Controllers\Catalogue\UnitController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Platform\BusinessController as PlatformBusinessController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\Stock\StockAdjustmentController;
use App\Http\Controllers\Stock\StockInController;
use App\Http\Controllers\Stock\LowStockController;
use App\Http\Controllers\SwitchBusinessController;
use App\Http\Controllers\ThemeController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::patch('/me/theme', [ThemeController::class, 'update'])->name('theme.update');
    Route::post('/business/switch', SwitchBusinessController::class)->name('business.switch');
});

Route::middleware(['auth', 'business'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::middleware('can:staff.manage')->controller(StaffController::class)->group(function () {
        Route::get('/staff', 'index')->name('staff.index');
        Route::get('/staff/create', 'create')->name('staff.create');
        Route::post('/staff', 'store')->name('staff.store');
        Route::get('/staff/{staff}/edit', 'edit')->whereNumber('staff')->name('staff.edit');
        Route::put('/staff/{staff}', 'update')->whereNumber('staff')->name('staff.update');
        Route::delete('/staff/{staff}', 'destroy')->whereNumber('staff')->name('staff.destroy');
        Route::post('/staff/{staff}/restore', 'restore')->whereNumber('staff')->name('staff.restore');
    });

    Route::middleware(['can:items.manage', 'can:prices.edit'])->controller(ItemImportController::class)->group(function () {
        Route::get('/items/import', 'create')->name('items.import.create');
        Route::post('/items/import', 'store')->name('items.import.store');
        Route::get('/items/import/template.csv', 'template')->name('items.import.template');
    });

    Route::middleware('can:items.manage')->group(function () {
        Route::resource('items', ItemController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
        Route::post('/items/{item}/restore', [ItemController::class, 'restore'])->withTrashed()->name('items.restore');
        Route::resource('units', UnitController::class)->except(['show']);
        Route::post('/units/{unit}/restore', [UnitController::class, 'restore'])->withTrashed()->name('units.restore');
        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::post('/categories/{category}/restore', [CategoryController::class, 'restore'])->withTrashed()->name('categories.restore');
    });

    Route::resource('items', ItemController::class)->only(['index', 'show'])->middleware('can:items.view');
    Route::get('/items/{item}/movements', [ItemController::class, 'movements'])->middleware('can:stock.view')->name('items.movements');

    Route::get('/stock/low', LowStockController::class)->middleware('can:stock.view')->name('stock.low');
    Route::middleware('can:stock.receive')->group(function () {
        Route::get('/items/{item}/stock-in', [StockInController::class, 'create'])->name('stock.in.create');
        Route::post('/items/{item}/stock-in', [StockInController::class, 'store'])->name('stock.in.store');
    });
    Route::middleware('can:stock.adjust')->group(function () {
        Route::get('/items/{item}/adjust', [StockAdjustmentController::class, 'create'])->name('stock.adjust.create');
        Route::post('/items/{item}/adjust', [StockAdjustmentController::class, 'store'])->name('stock.adjust.store');
    });

    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    });
});

Route::middleware(['auth', 'super_admin'])->prefix('platform')->name('platform.')
    ->controller(PlatformBusinessController::class)->group(function () {
        Route::get('/businesses', 'index')->name('businesses.index');
        Route::get('/businesses/create', 'create')->name('businesses.create');
        Route::post('/businesses', 'store')->name('businesses.store');
        Route::post('/businesses/{business}/enter', 'enter')->name('businesses.enter');
        Route::get('/businesses/{business}/edit', 'edit')->name('businesses.edit');
        Route::put('/businesses/{business}', 'update')->name('businesses.update');
        Route::delete('/businesses/{business}', 'destroy')->name('businesses.destroy');
        Route::post('/businesses/{business}/restore', 'restore')->withTrashed()->name('businesses.restore');
    });
