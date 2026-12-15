<?php

use App\Jobs\PullRepository;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\artisan;

beforeEach(function () {
    config(['repositories.repositories' => [
        'nethsecurity' => ['upstream_prefix' => 'stable', 'exclude_versions' => [], 'keep_versions' => 2],
        'other' => ['upstream_prefix' => 'other', 'exclude_versions' => [], 'keep_versions' => 1],
    ]]);
});

it('dispatches a pull of every configured repository when none is given', function () {
    Queue::fake([PullRepository::class]);

    artisan('repository:pull')->assertSuccessful();

    Queue::assertPushed(PullRepository::class, 2);
    Queue::assertPushed(fn (PullRepository $job): bool => $job->repository === 'nethsecurity');
    Queue::assertPushed(fn (PullRepository $job): bool => $job->repository === 'other');
});

it('dispatches a pull of the given repository', function () {
    Queue::fake([PullRepository::class]);

    artisan('repository:pull nethsecurity')->assertSuccessful();

    Queue::assertPushed(PullRepository::class, 1);
    Queue::assertPushed(fn (PullRepository $job): bool => $job->repository === 'nethsecurity');
});

it('fails for a repository that is not configured', function () {
    Queue::fake([PullRepository::class]);

    artisan('repository:pull missing')->assertFailed();

    Queue::assertNotPushed(PullRepository::class);
});
