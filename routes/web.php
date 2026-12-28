<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReleaseController;
use App\Http\Controllers\RepositoryController;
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

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/releases', [ReleaseController::class, 'index'])->name('releases');
    Route::post('/releases/{repository}/hold', [ReleaseController::class, 'hold'])->name('releases.hold');
    Route::post('/releases/{repository}/resume', [ReleaseController::class, 'resume'])->name('releases.resume');
    Route::resource('snapshots', SnapshotController::class)->only(['index', 'show']);
    Route::resource('tickets', TicketOverrideController::class)
        ->except(['create', 'show', 'edit'])
        ->parameters(['tickets' => 'ticketOverride']);
    Route::resource('users', UserController::class)->only(['index', 'update', 'destroy']);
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
