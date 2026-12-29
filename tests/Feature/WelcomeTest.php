<?php

use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;
use function Pest\Laravel\withoutVite;

it('renders the welcome page', function () {
    withoutVite();

    get('/')->assertInertia(fn (Assert $page) => $page->component('Welcome'));
});
