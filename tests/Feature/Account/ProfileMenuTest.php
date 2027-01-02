<?php

use App\Models\User;
use App\Support\AdminArea;
use Illuminate\Support\Str;

function passkeyFor(User $user, string $name): void
{
    $user->passkeys()->create(['name' => $name, 'credential_id' => Str::random(32), 'credential' => ['test' => true]]);
}

it('shows the profile menu with family, passkeys and sign-out', function () {
    $erika = parentUser();

    $this->actingAs($erika)->get('/tasks')
        ->assertOk()
        ->assertSee('data-profile-menu', false)
        ->assertSee(route('family.show'), false)
        ->assertSee(route('account.passkeys'), false)
        ->assertSee(route('logout'), false)
        ->assertDontSee(AdminArea::url(), false);
});

it('links the family page only from the profile menu, not from the main navigation', function () {
    $html = $this->actingAs(parentUser())->get('/tasks')->assertOk()->getContent();

    expect(substr_count($html, 'href="'.route('family.show').'"'))->toBe(1);
});

it('shows the admin area in the profile menu only to admins', function () {
    $erika = parentUser();
    $erika->forceFill(['is_admin' => true])->save();

    $this->actingAs($erika)->get('/tasks')->assertOk()->assertSee(AdminArea::url(), false);
});

it('shows no profile menu to guests', function () {
    $this->get('/login')->assertOk()->assertDontSee('data-profile-menu', false);
});

it('lists only the signed-in user\'s passkeys', function () {
    $erika = parentUser();
    passkeyFor($erika, 'Erika phone');
    passkeyFor(User::factory()->create(['email' => 'max@example.com']), 'Max laptop');

    $this->actingAs($erika)->get('/account/passkeys')
        ->assertOk()
        ->assertSee('Erika phone')
        ->assertDontSee('Max laptop')
        ->assertSee('data-passkey-register', false);
});

it('says when there is no passkey yet', function () {
    $this->actingAs(parentUser())->get('/account/passkeys')->assertOk()->assertSee('No passkey yet.');
});

it('lists the passkeys through the API without credentials', function () {
    $erika = parentUser();
    passkeyFor($erika, 'Erika phone');
    passkeyFor(User::factory()->create(['email' => 'max@example.com']), 'Max laptop');

    $this->actingAs($erika)->getJson('/api/passkeys')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Erika phone')
        ->assertJsonMissingPath('data.0.credential')
        ->assertJsonMissingPath('data.0.credential_id');
});

it('keeps the passkeys page and API for signed-in users', function () {
    $this->get('/account/passkeys')->assertRedirect(route('login'));
    $this->getJson('/api/passkeys')->assertUnauthorized();
});

it('has the loading bar on every page and never starts it for the download', function () {
    $this->actingAs(parentUser())->get('/account/data')->assertOk()
        ->assertSee('id="page-loading"', false)
        ->assertSee('/account/data/export" data-download', false);
});
