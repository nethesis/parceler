<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MySystemController;
use App\Http\Controllers\ReleaseController;
use App\Http\Controllers\RolloutController;
use App\Http\Controllers\SetPasswordController;
use App\Http\Controllers\SnapshotController;
use App\Http\Controllers\TicketOverrideController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome');

Route::middleware('guest')->group(function () {
    Route::get('/set-password/{token}', [SetPasswordController::class, 'edit'])->name('password.edit');
    Route::post('/set-password', [SetPasswordController::class, 'update'])->name('password.update');
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/releases', [ReleaseController::class, 'index'])->name('releases.index');
    Route::controller(RolloutController::class)->prefix('releases/{repository}')->name('releases.')->group(function () {
        Route::post('/hold', 'hold')->name('hold');
        Route::post('/resume', 'resume')->name('resume');
        Route::post('/push', 'push')->name('push');
        Route::post('/rollback', 'rollback')->name('rollback');
        Route::post('/override', 'override')->name('override');
    });

    Route::post('/snapshots/pull', [SnapshotController::class, 'pull'])->name('snapshots.pull');
    Route::resource('snapshots', SnapshotController::class)->only(['index', 'show']);

    Route::controller(MySystemController::class)->prefix('tickets/systems')->name('tickets.systems.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/organizations', 'organizations')->name('organizations');
        Route::post('/', 'store')->name('store');
    });
    Route::get('/tickets/lookup', [TicketOverrideController::class, 'lookup'])->name('tickets.lookup');
    Route::resource('tickets', TicketOverrideController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['tickets' => 'ticketOverride']);

    Route::post('/users/{user}/password-link', [UserController::class, 'createPasswordLink'])->name('users.password-link');
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');

    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
});
