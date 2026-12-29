<?php

use App\Actions\ResumeReleaseAction;
use App\Exceptions\ReleaseNotFoundException;
use App\Models\Release;
use Mockery\MockInterface;

use function Pest\Laravel\artisan;
use function Pest\Laravel\partialMock;

it('prints the resumed release', function () {
    partialMock(ResumeReleaseAction::class, function (MockInterface $mock) {
        $mock->shouldReceive('handle')->once()->with('nethsecurity')
            ->andReturn(new Release(['repository' => 'nethsecurity', 'percentage' => 25]));
    });

    artisan('release:resume nethsecurity')
        ->expectsOutput("Release of 'nethsecurity' resumed from 25%.")
        ->assertSuccessful();
});

it('fails with the message of the action', function () {
    partialMock(ResumeReleaseAction::class, function (MockInterface $mock) {
        $mock->shouldReceive('handle')->andThrow(new ReleaseNotFoundException('No release.'));
    });

    artisan('release:resume nethsecurity')
        ->expectsOutput('No release.')
        ->assertFailed();
});
