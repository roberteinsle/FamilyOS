<?php

use App\Http\Responses\PasskeyConfirmationResponse;
use App\Models\User;
use App\Services\Auth\LoginSession;
use App\Support\AdminArea;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Passkeys\Events\PasskeyRegistered;
use Laravel\Passkeys\Passkey;

function adminWithPasskey(): User
{
    $admin = User::factory()->create(['is_admin' => true]);
    addPasskey($admin);

    return $admin;
}

function addPasskey(User $user): Passkey
{
    return $user->passkeys()->create([
        'name' => 'Test device',
        'credential_id' => Str::random(32),
        'credential' => ['test' => true],
    ]);
}

it('serves the admin area under /verwaltung', function () {
    expect(AdminArea::path())->toBe('verwaltung');

    $this->actingAs(adminWithPasskey())
        ->withSession([AdminArea::PASSKEY_VERIFIED => true])
        ->get('/verwaltung')
        ->assertOk();
});

it('sends guests from the admin area to the app sign-in', function () {
    $this->get('/verwaltung')->assertRedirect('/login');
});

it('keeps everyone but admins out', function () {
    $user = User::factory()->create();
    addPasskey($user);

    $this->actingAs($user)->withSession([AdminArea::PASSKEY_VERIFIED => true])->get('/verwaltung')->assertForbidden();
});

it('redirects the old /admin paths', function () {
    $this->get('/admin')->assertRedirect('/verwaltung');
    $this->get('/admin/users/1')->assertRedirect('/verwaltung/users/1');
});

it('sends an admin without passkey to set one up first', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->withSession([AdminArea::PASSKEY_VERIFIED => false])
        ->get('/verwaltung')
        ->assertRedirect(route('account.passkey-prompt'));

    $this->get(route('account.passkey-prompt'))
        ->assertOk()
        ->assertSee('The admin area needs a passkey.')
        ->assertSee('data-next="/verwaltung"', false);
});

it('asks an admin signed in with a magic link to confirm with the passkey', function () {
    $this->actingAs(adminWithPasskey())->withSession([AdminArea::PASSKEY_VERIFIED => false])
        ->get('/verwaltung')
        ->assertRedirect(route('password.confirm'));

    $this->get(route('password.confirm'))->assertOk()->assertSee('The admin area needs a passkey.');
});

it('remembers only passkey sign-ins as proven by passkey', function () {
    $admin = adminWithPasskey();
    $request = Request::create('/');
    $request->setLaravelSession(app('session.store'));

    app(LoginSession::class)->afterSignIn($request, $admin, LoginSession::METHOD_MAGIC_LINK);
    expect($request->session()->get(AdminArea::PASSKEY_VERIFIED))->toBeFalse();

    app(LoginSession::class)->afterSignIn($request, $admin, LoginSession::METHOD_PASSKEY);
    expect($request->session()->get(AdminArea::PASSKEY_VERIFIED))->toBeTrue();
});

it('opens the admin area after confirming with a passkey', function () {
    $admin = adminWithPasskey();
    $this->actingAs($admin);
    $request = Request::create('/');
    $request->setLaravelSession(app('session.store'));
    $request->session()->put('url.intended', url('/verwaltung'));

    $response = (new PasskeyConfirmationResponse)->toResponse($request);

    expect($response->headers->get('Location'))->toEndWith('/verwaltung')
        ->and($request->session()->get(AdminArea::PASSKEY_VERIFIED))->toBeTrue();
});

it('counts a newly registered passkey as proof for this session', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $this->actingAs($admin)->withSession([AdminArea::PASSKEY_VERIFIED => false])->get('/account/passkey');

    event(new PasskeyRegistered($admin, addPasskey($admin)));

    expect(session(AdminArea::PASSKEY_VERIFIED))->toBeTrue();
});

it('shows the link to the admin area only to admins', function () {
    $this->actingAs(User::factory()->create())->get('/family/new')->assertOk()->assertDontSee('Admin area');
    $this->actingAs(User::factory()->create(['is_admin' => true]))->get('/family/new')->assertOk()
        ->assertSee('href="'.url('/verwaltung').'"', false)
        ->assertSee('Admin area');
});

it('rate limits the admin area', function () {
    $this->actingAs(adminWithPasskey())->withSession([AdminArea::PASSKEY_VERIFIED => true]);

    for ($i = 0; $i < 120; $i++) {
        $this->get('/verwaltung');
    }

    $this->get('/verwaltung')->assertStatus(429);
});

it('resets lost passkeys from the console', function () {
    $admin = adminWithPasskey();

    $this->artisan('account:reset-passkeys', ['email' => strtoupper($admin->email)])
        ->expectsConfirmation('Delete 1 passkey(s) of this account?', 'yes')
        ->assertSuccessful();

    expect($admin->passkeys()->count())->toBe(0);

    $this->artisan('account:reset-passkeys', ['email' => 'nobody@example.com'])->assertFailed();
});

it('sends security headers', function () {
    $this->get('/login')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Security-Policy');
});
