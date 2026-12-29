<?php

use App\Actions\HoldReleaseAction;
use App\Exceptions\ReleaseNotFoundException;
use App\Models\Release;
use Mockery\MockInterface;

use function Pest\Laravel\artisan;
use function Pest\Laravel\partialMock;

it('prints the held release', function () {
    partialMock(HoldReleaseAction::class, function (MockInterface $mock) {
        $mock->shouldReceive('handle')->once()->with('nethsecurity')
            ->andReturn(new Release(['repository' => 'nethsecurity', 'percentage' => 25]));
    });

    artisan('release:hold nethsecurity')
        ->expectsOutput("Release of 'nethsecurity' held at 25%.")
        ->assertSuccessful();
});

it('fails with the message of the action', function () {
    partialMock(HoldReleaseAction::class, function (MockInterface $mock) {
        $mock->shouldReceive('handle')->andThrow(new ReleaseNotFoundException('No release.'));
    });

    artisan('release:hold nethsecurity')
        ->expectsOutput('No release.')
        ->assertFailed();
});
