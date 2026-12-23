<?php

use App\Actions\GetNextStepAction;
use App\Models\Release;
use Illuminate\Support\Carbon;

use function Pest\Laravel\travelTo;

beforeEach(function () {
    config(['repositories.repositories' => [
        'nethsecurity' => ['rollout' => ['steps' => [5, 10, 25, 50], 'nights' => ['tue', 'wed', 'thu']]],
    ]]);
    // a Wednesday
    travelTo(Carbon::parse('2026-12-09 10:00'));
});

it('returns the first step above the percentage of the release', function (int $percentage, int $next) {
    $release = new Release(['repository' => 'nethsecurity', 'percentage' => $percentage]);

    expect((new GetNextStepAction)->handle($release)['percentage'])->toBe($next);
})->with([
    'not started' => [0, 5],
    'on a step' => [10, 25],
    'between two steps' => [30, 50],
    'past the last step' => [50, 100],
]);

it('schedules the step on the first rollout night still to come', function (string $now, string $at) {
    travelTo(Carbon::parse($now));
    $release = new Release(['repository' => 'nethsecurity', 'percentage' => 5]);

    expect((new GetNextStepAction)->handle($release)['at']->toDateTimeString())->toBe($at);
})->with([
    'later the same night' => ['2026-12-09 01:00', '2026-12-09 02:00:00'],
    'the night after' => ['2026-12-09 02:00', '2026-12-10 02:00:00'],
    'the week after' => ['2026-12-10 10:00', '2026-12-15 02:00:00'],
]);

it('returns null for a repository no longer configured', function () {
    config(['repositories.repositories' => []]);
    $release = new Release(['repository' => 'nethsecurity', 'percentage' => 5]);

    expect((new GetNextStepAction)->handle($release))->toBeNull();
});
