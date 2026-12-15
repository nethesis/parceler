<?php

use App\Jobs\SyncRepository;
use App\Models\Repository;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    foreach (Repository::cursor() as $repository) {
        SyncRepository::dispatch($repository);
    }
})->name('Sync Repositories')->daily();

Schedule::command('repository:pull')->name('Pull Repositories')->daily();

Schedule::command('release:step')->name('Step Releases')->dailyAt('02:00');
