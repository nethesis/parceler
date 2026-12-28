<?php

use App\Jobs\PruneSnapshots;
use App\Jobs\PullRepository;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\artisan;
use function Pest\Laravel\freezeSecond;
use function Pest\Laravel\get;
use function Pest\Laravel\travel;
use function Pest\Laravel\withServerVariables;

beforeEach(function () {
    config(['queue.default' => 'database']);
    freezeSecond();
});

it('exports when a job last succeeded and how long it took', function () {
    PruneSnapshots::dispatch();
    artisan('queue:work', ['--once' => true]);

    get('/prometheus')
        ->assertOk()
        ->assertSee('app_job_last_success_timestamp_seconds{name="PruneSnapshots"} '.now()->getTimestamp(), false)
        ->assertSee('app_job_last_duration_seconds{name="PruneSnapshots"}', false)
        ->assertDontSee('app_job_last_failure_timestamp_seconds{', false);
});

it('exports a failure only once the job is out of attempts', function () {
    Storage::shouldReceive('disk')->andThrow(new RuntimeException('Upstream is down.'));
    PullRepository::dispatch('nethsecurity');

    artisan('queue:work', ['--once' => true]);
    get('/prometheus')->assertDontSee('app_job_last_failure_timestamp_seconds{', false);

    travel(60)->seconds();
    artisan('queue:work', ['--once' => true]);
    travel(300)->seconds();
    artisan('queue:work', ['--once' => true]);

    get('/prometheus')
        ->assertSee('app_job_last_failure_timestamp_seconds{name="PullRepository"} '.now()->getTimestamp(), false)
        ->assertDontSee('app_job_last_success_timestamp_seconds{', false);
});

it('exports the result of the release step run by the scheduler', function (int $exitCode, string $metric) {
    $releaseStep = app(Schedule::class)->command('release:step')->name('Step Releases');
    $releaseStep->exitCode = $exitCode;

    event(new ScheduledTaskFinished($releaseStep, 1.5));

    get('/prometheus')->assertSee("{$metric}{name=\"StepReleases\"} ".now()->getTimestamp(), false);
})->with([
    'success' => [0, 'app_job_last_success_timestamp_seconds'],
    'failure' => [1, 'app_job_last_failure_timestamp_seconds'],
]);

it('refuses to show the metrics outside of the private networks', function () {
    withServerVariables(['REMOTE_ADDR' => '10.88.0.1'])
        ->get('/prometheus', ['X-Forwarded-For' => '203.0.113.7'])
        ->assertForbidden();
});
