<?php

use App\Actions\StepReleaseAction;
use App\Models\Release;
use Mockery\MockInterface;

use function Pest\Laravel\artisan;
use function Pest\Laravel\partialMock;

it('steps every repository and prints only the moved releases', function () {
    config(['repositories.repositories' => ['nethserver' => [], 'nethsecurity' => []]]);
    partialMock(StepReleaseAction::class, function (MockInterface $mock) {
        $mock->shouldReceive('handle')->once()->with('nethserver')->andReturnNull();
        $mock->shouldReceive('handle')->once()->with('nethsecurity')
            ->andReturn(new Release(['repository' => 'nethsecurity', 'percentage' => 10]));
    });

    artisan('release:step')
        ->expectsOutput("Release of 'nethsecurity' moved to 10%.")
        ->doesntExpectOutputToContain('nethserver')
        ->assertSuccessful();
});
