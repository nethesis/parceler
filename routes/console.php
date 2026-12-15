<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('repository:pull')->name('Pull Repositories')->daily();

Schedule::command('release:step')->name('Step Releases')->dailyAt('02:00');
