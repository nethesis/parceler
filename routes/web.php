<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MySystemController;
use App\Http\Controllers\ReleaseController;
use App\Http\Controllers\RepositoryController;
use App\Http\Controllers\SetPasswordController;
use App\Http\Controllers\SnapshotController;
use App\Http\Controllers\TicketOverrideController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\CommunityLicenceCheck;
use App\Http\Middleware\EnterpriseLicenceCheck;
use App\Http\Middleware\ForceBasicAuth;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::inertia('/', 'Welcome');

Route::middleware('guest')->group(function () {
    Route::get('/set-password/{token}', [SetPasswordController::class, 'edit'])->name('password.edit');
    Route::post('/set-password', [SetPasswordController::class, 'update'])->name('password.update');
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/releases', [ReleaseController::class, 'index'])->name('releases');
    Route::post('/releases/{repository}/hold', [ReleaseController::class, 'hold'])->name('releases.hold');
    Route::post('/releases/{repository}/resume', [ReleaseController::class, 'resume'])->name('releases.resume');
    Route::post('/releases/{repository}/push', [ReleaseController::class, 'push'])->name('releases.push');
    Route::post('/releases/{repository}/rollback', [ReleaseController::class, 'rollback'])->name('releases.rollback');
    Route::post('/releases/{repository}/override', [ReleaseController::class, 'override'])->name('releases.override');
    Route::post('/snapshots/pull', [SnapshotController::class, 'pull'])->name('snapshots.pull');
    Route::resource('snapshots', SnapshotController::class)->only(['index', 'show']);
    Route::get('/tickets/lookup', [TicketOverrideController::class, 'lookup'])->name('tickets.lookup');
    Route::get('/tickets/systems', [MySystemController::class, 'index'])->name('tickets.systems.index');
    Route::get('/tickets/systems/organizations', [MySystemController::class, 'organizations'])->name('tickets.systems.organizations');
    Route::post('/tickets/systems', [MySystemController::class, 'store'])->name('tickets.systems.store');
    Route::resource('tickets', TicketOverrideController::class)
        ->except(['create', 'show', 'edit'])
        ->parameters(['tickets' => 'ticketOverride']);
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('/users/{user}/password-link', [UserController::class, 'createPasswordLink'])->name('users.password-link');
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log');
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
});

Route::middleware(ForceBasicAuth::class)->withoutMiddleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
    HandleInertiaRequests::class,
])->group(function () {
    Route::get('/repository/community/{repository}/{path}', RepositoryController::class)
        ->where('path', '.*')
        ->middleware(CommunityLicenceCheck::class);

    Route::get('/repository/enterprise/{repository}/{path}', RepositoryController::class)
        ->where('path', '.*')
        ->middleware(EnterpriseLicenceCheck::class);
});
