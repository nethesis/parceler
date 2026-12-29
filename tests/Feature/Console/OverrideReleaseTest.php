<?php

use App\Actions\OverrideReleaseAction;
use App\Exceptions\ReleaseNotFoundException;
use App\Models\Release;
use Mockery\MockInterface;

use function Pest\Laravel\artisan;
use function Pest\Laravel\partialMock;

it('prints the restarted release', function () {
    partialMock(OverrideReleaseAction::class, function (MockInterface $mock) {
        $mock->shouldReceive('handle')->once()->with('nethsecurity')
            ->andReturn(new Release(['repository' => 'nethsecurity', 'percentage' => 5]));
    });

    artisan('release:override nethsecurity')
        ->expectsOutput("Release of 'nethsecurity' restarted at 5%.")
        ->assertSuccessful();
});

it('fails with the message of the action', function () {
    partialMock(OverrideReleaseAction::class, function (MockInterface $mock) {
        $mock->shouldReceive('handle')->andThrow(new ReleaseNotFoundException('No release.'));
    });

    artisan('release:override nethsecurity')
        ->expectsOutput('No release.')
        ->assertFailed();
});
