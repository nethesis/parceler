<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertNotSoftDeleted;
use function Pest\Laravel\assertSoftDeleted;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\put;
use function Pest\Laravel\withoutVite;

beforeEach(function () {
    withoutVite();
});

it('requires signing in', function () {
    $user = User::factory()->create(['name' => 'Alice']);

    get('/users')->assertRedirect('/login');
    put("/users/$user->id", ['name' => 'Bob', 'email' => 'bob@example.com'])->assertRedirect('/login');
    delete("/users/$user->id")->assertRedirect('/login');

    expect($user->fresh()->name)->toBe('Alice');
    assertNotSoftDeleted($user);
});

it('lists the users by name, without the deleted ones', function () {
    $bob = User::factory()->create(['name' => 'Bob', 'email' => 'bob@example.com']);
    $alice = User::factory()->create(['name' => 'Alice', 'email' => 'alice@example.com']);
    User::factory()->trashed()->create();

    actingAs($bob)->get('/users')->assertInertia(fn (Assert $page) => $page
        ->component('Users')
        ->where('users.total', 2)
        ->where('users.data', [
            ['id' => $alice->id, 'name' => 'Alice', 'email' => 'alice@example.com', 'is_current' => false],
            ['id' => $bob->id, 'name' => 'Bob', 'email' => 'bob@example.com', 'is_current' => true],
        ]));
});

it('paginates the users', function () {
    $user = User::factory()->create();
    User::factory()->count(5)->create();

    actingAs($user)->get('/users?per_page=5&page=2')->assertInertia(fn (Assert $page) => $page
        ->has('users.data', 1)
        ->where('users.total', 6)
        ->where('users.current_page', 2)
        ->where('users.per_page', 5));
});

it('redirects a page past the last one to the last one', function () {
    actingAs(User::factory()->create())->get('/users?per_page=5&page=3')
        ->assertRedirectToRoute('users.index', ['per_page' => 5, 'page' => 1]);
});

it('rejects a page size that is not offered', function () {
    actingAs(User::factory()->create())->get('/users?per_page=1000')->assertSessionHasErrors('per_page');
});

it('changes the name and the email of a user', function () {
    $user = User::factory()->create();

    actingAs(User::factory()->create())->from('/users')
        ->put("/users/$user->id", ['name' => 'Alice', 'email' => 'Alice@Example.com'])
        ->assertRedirect('/users')
        ->assertInertiaFlash('toast', [
            'kind' => 'success',
            'title' => 'users.user_updated',
            'description' => 'users.user_updated_description',
            'params' => ['name' => 'Alice'],
        ]);

    expect($user->refresh()->name)->toBe('Alice')
        ->and($user->email)->toBe('alice@example.com');
});

it('does not change the password', function () {
    $user = User::factory()->create();

    actingAs(User::factory()->create())
        ->put("/users/$user->id", ['name' => 'Alice', 'email' => 'alice@example.com', 'password' => 'another-password'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->password)->toBe($user->password);
});

it('keeps the email when only the name changes', function () {
    $user = User::factory()->create(['email' => 'alice@example.com']);

    actingAs($user)->put("/users/$user->id", ['name' => 'Alice', 'email' => 'alice@example.com'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->name)->toBe('Alice');
});

it('rejects an invalid name or email', function (array $values, string $field) {
    $user = User::factory()->create();

    actingAs($user)->put("/users/$user->id", ['name' => 'Alice', 'email' => 'alice@example.com', ...$values])
        ->assertSessionHasErrors($field);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'long name' => [['name' => str_repeat('a', 256)], 'name'],
    'missing email' => [['email' => ''], 'email'],
    'malformed email' => [['email' => 'alice'], 'email'],
    'long email' => [['email' => str_repeat('a', 256).'@example.com'], 'email'],
]);

it('rejects the email of another user, deleted or not', function (bool $deleted) {
    User::factory()->create([
        'email' => 'alice@example.com',
        'deleted_at' => $deleted ? now() : null,
    ]);
    $user = User::factory()->create();

    actingAs($user)->put("/users/$user->id", ['name' => 'Bob', 'email' => 'ALICE@example.com'])
        ->assertSessionHasErrors(['email' => 'This email is already used by another user, or by a deleted one']);
})->with([false, true]);

it('deletes a user', function () {
    $user = User::factory()->create(['name' => 'Alice']);

    actingAs(User::factory()->create())->from('/users')
        ->delete("/users/$user->id")
        ->assertRedirect('/users')
        ->assertInertiaFlash('toast', [
            'kind' => 'success',
            'title' => 'users.user_deleted',
            'description' => 'users.user_deleted_description',
            'params' => ['name' => 'Alice'],
        ]);

    assertSoftDeleted($user);
});

it('returns 403 when users delete themselves', function () {
    $user = User::factory()->create();

    actingAs($user)->delete("/users/$user->id")->assertForbidden();

    assertNotSoftDeleted($user);
});
