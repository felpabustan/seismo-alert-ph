<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistressSignalController;
use App\Http\Controllers\FamilyMemberController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::post('distress-signal', [DistressSignalController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('distress-signal.store');

    Route::resource('family-members', FamilyMemberController::class)
        ->only(['index', 'store', 'update', 'destroy']);
});

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('admin.dashboard');
});

require __DIR__.'/settings.php';
