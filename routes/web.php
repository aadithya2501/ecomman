<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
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

    // Placeholders until their modules land (staff: Task 6; settings: Plan 2).
    Route::view('/staff', 'placeholder', ['title' => 'Staff'])
        ->middleware('can:staff.manage')->name('staff.index');
    Route::view('/settings', 'placeholder', ['title' => 'Settings'])
        ->middleware('can:settings.manage')->name('settings.edit');
});
