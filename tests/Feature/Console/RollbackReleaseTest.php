<?php

use App\Actions\RollbackReleaseAction;
use App\Exceptions\ReleaseNotFoundException;
use App\Models\Release;
use Mockery\MockInterface;

use function Pest\Laravel\artisan;
use function Pest\Laravel\partialMock;

it('prints the rolled back release', function () {
    partialMock(RollbackReleaseAction::class, function (MockInterface $mock) {
        $mock->shouldReceive('handle')->once()->with('nethsecurity')
            ->andReturn(new Release(['repository' => 'nethsecurity']));
    });

    artisan('release:rollback nethsecurity')
        ->expectsOutput("Release of 'nethsecurity' rolled back.")
        ->assertSuccessful();
});

it('fails with the message of the action', function () {
    partialMock(RollbackReleaseAction::class, function (MockInterface $mock) {
        $mock->shouldReceive('handle')->andThrow(new ReleaseNotFoundException('No release.'));
    });

    artisan('release:rollback nethsecurity')
        ->expectsOutput('No release.')
        ->assertFailed();
});
