<?php

use App\Actions\CreatePasswordLinkAction;
use App\Actions\CreateTicketsAction;
use App\Actions\CreateUserAction;
use App\Models\Release;
use App\Models\ReleaseChange;
use App\Models\TicketOverride;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Password;
use Spatie\Activitylog\Models\Activity;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;
use function Pest\Laravel\post;

it('records who changed a release', function () {
    $release = Release::factory()->create();
    $user = User::factory()->create();

    actingAs($user)->post("/releases/$release->repository/hold")->assertRedirect();

    $activity = Activity::query()->latest('id')->first();
    expect($activity->causer->is($user))->toBeTrue()
        ->and($activity->subject->is(ReleaseChange::query()->latest('id')->first()))->toBeTrue()
        ->and($activity->attribute_changes['attributes']['state'])->toBe('held');
});

it('records no user for a release changed from the command line', function () {
    $release = Release::factory()->create();

    artisan('release:hold', ['repository' => $release->repository])->assertSuccessful();

    $activity = Activity::query()->latest('id')->first();
    expect($activity->attribute_changes['attributes']['state'])->toBe('held')
        ->and($activity->causer_id)->toBeNull();
});

it('records the old and new values of a ticket, and the whole ticket when deleted', function () {
    $ticket = TicketOverride::factory()->create(['ticket' => 10]);
    $user = User::factory()->create();

    actingAs($user)->put("/tickets/$ticket->id", ['ticket' => 20, 'description' => $ticket->description]);
    actingAs($user)->delete("/tickets/$ticket->id");

    [$updated, $deleted] = Activity::query()->whereMorphedTo('causer', $user)->oldest('id')->get();
    expect($updated->event)->toBe('updated')
        ->and($updated->attribute_changes['old']['ticket'])->toBe(10)
        ->and($updated->attribute_changes['attributes']['ticket'])->toBe(20)
        ->and($deleted->event)->toBe('deleted')
        ->and($deleted->attribute_changes['old']['system_id'])->toBe($ticket->system_id);
});

it('records nothing when the tickets are not saved', function () {
    $taken = TicketOverride::factory()->create();
    $count = Activity::query()->count();

    expect(fn () => (new CreateTicketsAction)->handle([
        ['system_key' => 'free', 'fqdn' => null, 'organization' => null],
        ['system_key' => $taken->system_id, 'fqdn' => null, 'organization' => null],
    ], 10, null))->toThrow(UniqueConstraintViolationException::class);

    expect(Activity::query()->count())->toBe($count);
});

it('records a deleted user brought back', function () {
    User::factory()->trashed()->create(['email' => 'alice@example.com']);

    (new CreateUserAction)->handle('Alice Fox', 'alice@example.com');

    $activity = Activity::query()->latest('id')->first();
    expect($activity->event)->toBe('restored')
        ->and($activity->attribute_changes->all())->toEqual(['attributes' => ['name' => 'Alice Fox', 'email' => 'alice@example.com']]);
});

it('records a new password link without the link', function () {
    $user = User::factory()->create();
    $admin = User::factory()->create();
    actingAs($admin);

    $link = (new CreatePasswordLinkAction)->handle($user);

    $activity = Activity::query()->latest('id')->first();
    expect($activity->event)->toBe('password_link_created')
        ->and($activity->causer->is($admin))->toBeTrue()
        ->and($activity->subject->is($user))->toBeTrue()
        ->and($activity->toJson())->not->toContain(basename(parse_url($link['url'], PHP_URL_PATH)));
});

it('records a password change once, without the password', function (Closure $changePassword) {
    $user = User::factory()->create();
    $lastId = Activity::query()->max('id');

    $changePassword($user)->assertSessionHasNoErrors();

    $activity = Activity::query()->where('id', '>', $lastId)->sole();
    expect($activity->event)->toBe('password_changed')
        ->and($activity->causer->is($user))->toBeTrue()
        ->and($activity->subject->is($user))->toBeTrue()
        ->and($activity->attribute_changes)->toBeEmpty()
        ->and($activity->properties)->toBeEmpty();
})->with([
    'from the account' => fn (User $user) => actingAs($user)->put('/account/password', [
        'current_password' => 'password',
        'password' => 'New-passw0rd',
        'password_confirmation' => 'New-passw0rd',
    ]),
    'from a password link' => fn (User $user) => post('/set-password', [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'New-passw0rd',
        'password_confirmation' => 'New-passw0rd',
    ]),
]);

it('records sign-ins and sign-outs', function () {
    $user = User::factory()->create();

    post('/login', ['email' => $user->email, 'password' => 'password']);
    post('/logout');

    expect(Activity::query()->whereMorphedTo('causer', $user)->oldest('id')->pluck('event')->all())
        ->toBe(['signed_in', 'signed_out']);
});

it('records a failed sign-in with the email but not the password', function () {
    post('/login', ['email' => 'alice@example.com', 'password' => 'Wrong-passw0rd']);

    $activity = Activity::query()->sole();
    expect($activity->event)->toBe('sign_in_failed')
        ->and($activity->causer_id)->toBeNull()
        ->and($activity->properties->all())->toBe(['email' => 'alice@example.com']);
});
