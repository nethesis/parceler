<?php

use App\Actions\PushReleaseAction;
use App\Exceptions\InvalidPercentageException;
use App\Exceptions\ReleaseNotFoundException;
use App\Models\Release;
use Mockery\MockInterface;

use function Pest\Laravel\artisan;
use function Pest\Laravel\partialMock;

it('pushes the release to the percentage, 100 by default', function (string $command, int $percentage) {
    partialMock(PushReleaseAction::class, function (MockInterface $mock) use ($percentage) {
        $mock->shouldReceive('handle')->once()->with('nethsecurity', $percentage)
            ->andReturn(new Release(['repository' => 'nethsecurity', 'percentage' => $percentage]));
    });

    artisan($command)
        ->expectsOutput("Release of 'nethsecurity' pushed to $percentage%.")
        ->assertSuccessful();
})->with([
    'given' => ['release:push nethsecurity 50', 50],
    'early access' => ['release:push nethsecurity 0', 0],
    'default' => ['release:push nethsecurity', 100],
]);

it('rejects a percentage that is not a number', function () {
    partialMock(PushReleaseAction::class, function (MockInterface $mock) {
        $mock->shouldNotReceive('handle');
    });

    artisan('release:push nethsecurity half')
        ->expectsOutput('Percentage must be a number.')
        ->assertFailed();
});

it('fails with the message of the action', function (Exception $exception) {
    partialMock(PushReleaseAction::class, function (MockInterface $mock) use ($exception) {
        $mock->shouldReceive('handle')->andThrow($exception);
    });

    artisan('release:push nethsecurity')
        ->expectsOutput($exception->getMessage())
        ->assertFailed();
})->with([
    'no release' => fn () => new ReleaseNotFoundException('No release.'),
    'invalid percentage' => fn () => new InvalidPercentageException('Invalid percentage.'),
]);
