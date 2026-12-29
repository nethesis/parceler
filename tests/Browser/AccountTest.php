<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;

it('changes the password from the account menu', function () {
    $user = User::factory()->create(['email' => 'alice@example.com']);
    actingAs($user);

    visit('/dashboard')
        ->click('Open account menu')
        ->click('[role=menuitem]:has-text("Account")')
        ->assertPathIs('/account')
        ->assertSeeIn('main > div dl', 'alice@example.com')
        ->fill('input[autocomplete=current-password]', 'wrong')
        ->fill('input[autocomplete=new-password] >> nth=0', 'New-passw0rd')
        ->fill('input[autocomplete=new-password] >> nth=1', 'New-passw0rd')
        ->click('form button[type=submit]')
        ->assertSee('The password is incorrect.')
        ->fill('input[autocomplete=current-password]', 'password')
        ->click('form button[type=submit]')
        ->assertSee('Your password has been changed.')
        ->assertDontSee('The password is incorrect.')
        ->assertValue('input[autocomplete=current-password]', '')
        ->assertNoSmoke();

    expect(Hash::check('New-passw0rd', $user->fresh()->password))->toBeTrue();
});
