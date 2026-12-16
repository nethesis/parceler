<?php

use App\Jobs\PruneSnapshots;
use Illuminate\Support\Facades\Schedule;

Schedule::command('repository:pull')->name('Pull Repositories')->daily();

Schedule::command('release:step')->name('Step Releases')->dailyAt('02:00');

Schedule::job(new PruneSnapshots)->name('Prune Snapshots')->dailyAt('23:00');
