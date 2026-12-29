<?php

use App\Jobs\PruneSnapshots;
use Illuminate\Support\Facades\Schedule;

Schedule::command('repository:pull')->name('Pull Repositories')->daily();

// GetNextStepAction shows this time as the next step, keep them in sync
Schedule::command('release:step')->name('Step Releases')->dailyAt('02:00');

Schedule::job(new PruneSnapshots)->name('Prune Snapshots')->dailyAt('23:00');

// without --force it asks for confirmation in production
Schedule::command('activitylog:clean --days=365 --force')->name('Clean Activity Log')->weekly();
