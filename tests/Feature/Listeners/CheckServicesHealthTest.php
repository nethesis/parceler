<?php

use Illuminate\Support\Facades\Redis;

use function Pest\Laravel\get;

it('is healthy when database and redis are reachable', function () {
    Redis::shouldReceive('ping')->once()->andReturn(true);

    get('/up')->assertOk();
});

it('is unhealthy when redis is unreachable', function () {
    Redis::shouldReceive('ping')->once()->andThrow(new RedisException('Connection refused'));

    get('/up')->assertInternalServerError();
});
