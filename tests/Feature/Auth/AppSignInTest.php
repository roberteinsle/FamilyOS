<?php

use App\Mail\MagicLinkMail;
use App\Models\MagicLink;
use App\Models\Member;
use App\Models\User;
use App\Services\Auth\AppTokenService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;

const VERIFIER = 'app-secret-app-secret-app-secret-app-secret-1';

beforeEach(function () {
    $this->withoutDefer();
    Mail::fake();
    config(['familyos.registration_mode' => 'closed', 'familyos.admin_email' => null]);
});

/** Asks for a link like the app does and returns the token from the mail. */
function appLinkToken(string $email = 'erika@example.com'): string
{
    test()->postJson('/api/auth/magic-link', ['email' => $email, 'code_challenge' => hash('sha256', VERIFIER)])->assertAccepted();

    return tokenFromUrl(sentMagicLinkUrl());
}

/** @param array<string, mixed> $extra */
function exchange(string $token, array $extra = []): TestResponse
{
    return test()->postJson('/api/auth/token', ['token' => $token, 'code_verifier' => VERIFIER, 'device_name' => 'iPhone', ...$extra]);
}

/** Sends the next requests as an app; the guard would keep the last user in memory. */
function asApp(string $token): void
{
    app('auth')->forgetGuards();
    test()->withToken($token);
}

it('signs an app in with a token', function () {
    $user = parentUser();
    $token = appLinkToken(' Erika@Example.com ');
    expect(sentMagicLinkUrl())->toContain('/app/login/');

    $response = exchange($token)->assertCreated();
    expect($response->headers->get('Cache-Control'))->toContain('no-store');

    asApp($response->json('data.token'));
    $this->getJson('/api/me')->assertOk()->assertJsonPath('data.email', 'erika@example.com')->assertJsonPath('data.member.name', 'Erika');
    $this->getJson('/api/recipes')->assertOk();

    $stored = PersonalAccessToken::sole();
    expect($stored->tokenable_id)->toBe($user->id)
        ->and($stored->abilities)->toBe([AppTokenService::ABILITY])
        ->and($stored->token)->not->toContain($response->json('data.token'));
});

it('shows a page with a button for the app and one for the browser', function () {
    parentUser();
    $token = appLinkToken();

    $this->get('/app/login/'.$token)->assertOk()
        ->assertSee('familyos://login/'.$token, false)
        ->assertSee('/login/'.$token, false)
        ->assertHeader('Referrer-Policy', 'no-referrer');
    expect(MagicLink::sole()->used_at)->toBeNull();

    $this->get('/app/login/'.str_repeat('a', 64))->assertStatus(410);
    $this->get('/app/login/nonsense')->assertNotFound();
});

it('gives the same answer for known and unknown addresses', function () {
    parentUser();
    $body = ['code_challenge' => hash('sha256', VERIFIER)];

    $known = $this->postJson('/api/auth/magic-link', ['email' => 'erika@example.com', ...$body]);
    $unknown = $this->postJson('/api/auth/magic-link', ['email' => 'max@example.com', ...$body]);

    expect($known->status())->toBe($unknown->status())->and($known->getContent())->toBe($unknown->getContent());
    Mail::assertSentCount(1);
});

it('only lets the app that asked for the link use it', function () {
    parentUser();
    $token = appLinkToken();

    exchange($token, ['code_verifier' => str_repeat('b', 43)])->assertStatus(410);
    expect(PersonalAccessToken::count())->toBe(0)->and(MagicLink::sole()->used_at)->toBeNull();

    exchange($token)->assertCreated();
});

it('does not give apps a token for a link from the browser', function () {
    parentUser();
    $this->post('/login', ['email' => 'erika@example.com']);

    exchange(tokenFromUrl(sentMagicLinkUrl()))->assertStatus(410);
    expect(PersonalAccessToken::count())->toBe(0);
});

it('works only once, not after 15 minutes and not when manipulated', function () {
    parentUser();
    $token = appLinkToken();

    exchange(substr($token, 0, -1).($token[-1] === 'a' ? 'b' : 'a'))->assertStatus(410);
    foreach ([substr($token, 0, 63), $token.'a', strtoupper($token), 'x'] as $bad) {
        exchange($bad)->assertUnprocessable();
    }
    exchange($token)->assertCreated();
    exchange($token)->assertStatus(410);
    expect(PersonalAccessToken::count())->toBe(1);

    Mail::fake();
    $late = appLinkToken();
    $this->travel(16)->minutes();
    exchange($late)->assertStatus(410);
});

it('asks new people for their age and keeps the link usable', function () {
    config(['familyos.registration_mode' => 'open']);
    $token = appLinkToken('max@example.com');

    exchange($token)->assertUnprocessable()->assertJsonValidationErrors('age_confirmed');
    expect(User::count())->toBe(0);

    exchange($token, ['age_confirmed' => true])->assertCreated();
    expect(User::sole()->age_confirmed_at)->not->toBeNull();
});

it('accepts an invitation from the app', function () {
    $parent = parentUser();
    $max = Member::factory()->child()->create(['family_id' => $parent->member->family_id, 'name' => 'Max']);
    $this->actingAs($parent)->post('/family/members/'.$max->id.'/invite', ['email' => 'max@example.com', 'parental_consent' => '1']);
    $this->post('/logout');
    $invite = tokenFromUrl(sentInvitationUrl());

    $response = $this->postJson('/api/invitations/'.$invite, ['code_challenge' => hash('sha256', VERIFIER)])->assertAccepted();
    // Nothing about the family before the address is proven.
    expect($response->getContent())->not->toContain('Mustermann')->not->toContain('max@example.com');
    Mail::assertSent(MagicLinkMail::class, fn ($mail) => $mail->hasTo('max@example.com'));

    asApp(exchange(tokenFromUrl(sentMagicLinkUrl()))->assertCreated()->json('data.token'));
    $this->getJson('/api/me')->assertJsonPath('data.member.id', $max->id);

    $this->postJson('/api/invitations/'.$invite, ['code_challenge' => hash('sha256', VERIFIER)])->assertStatus(410);
});

it('limits asking for and using links', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/auth/magic-link', ['email' => "user{$i}@example.com", 'code_challenge' => hash('sha256', VERIFIER)])->assertAccepted();
    }
    $this->postJson('/api/auth/magic-link', ['email' => 'user6@example.com', 'code_challenge' => hash('sha256', VERIFIER)])->assertTooManyRequests();

    foreach (range(1, 10) as $i) {
        exchange(str_repeat('a', 64))->assertStatus(410);
    }
    exchange(str_repeat('a', 64))->assertTooManyRequests();
});

it('signs out only the app that asks', function () {
    $user = parentUser();
    $phone = $user->createToken('iPhone', ['app'], now()->addDay())->plainTextToken;
    $user->createToken('Tablet', ['app'], now()->addDay());

    asApp($phone);
    $this->deleteJson('/api/auth/token')->assertNoContent();
    asApp($phone);
    $this->getJson('/api/me')->assertUnauthorized();
    expect(PersonalAccessToken::sole()->name)->toBe('Tablet');
});

it('lists and signs out only the own apps', function () {
    $user = parentUser();
    $own = $user->createToken('iPhone', ['app'], now()->addDay());
    $other = User::factory()->create()->createToken('Other phone', ['app'], now()->addDay());

    asApp($own->plainTextToken);
    $list = $this->getJson('/api/auth/tokens')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'iPhone')->assertJsonPath('data.0.current', true);
    expect($list->getContent())->not->toContain($own->accessToken->token);

    $this->deleteJson('/api/auth/tokens/'.$other->accessToken->id)->assertNotFound();
    $this->deleteJson('/api/auth/tokens/'.$own->accessToken->id)->assertNoContent();
    expect(PersonalAccessToken::sole()->name)->toBe('Other phone');
});

it('signs out a lost phone from the browser', function () {
    $user = parentUser();
    $this->actingAs($user)->get('/account/passkeys')->assertOk()->assertDontSee('Phones with the app');

    $own = $user->createToken('Phone of <b>Erika</b>', ['app'], now()->addDay())->accessToken;
    $other = User::factory()->create()->createToken('Other phone', ['app'], now()->addDay())->accessToken;

    $this->get('/account/passkeys')->assertSee('Phone of <b>Erika</b>')->assertDontSee('Other phone');
    $this->delete('/account/apps/'.$other->id)->assertNotFound();
    $this->delete('/account/apps/'.$own->id)->assertRedirect('/account/passkeys');
    expect(PersonalAccessToken::sole()->id)->toBe($other->id);
});

it('keeps an app in use signed in and forgets unused ones', function () {
    $token = parentUser()->createToken('iPhone', ['app'], now()->addDays(90))->plainTextToken;

    $this->travel(80)->days();
    asApp($token);
    $this->getJson('/api/me')->assertOk();
    $this->travel(80)->days();
    asApp($token);
    $this->getJson('/api/me')->assertOk();

    $this->travel(91)->days();
    asApp($token);
    $this->getJson('/api/me')->assertUnauthorized();
    $this->artisan('families:purge')->assertSuccessful();
    expect(PersonalAccessToken::count())->toBe(0);
});

it('does not open the admin area with a token', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    asApp($admin->createToken('iPhone', ['app'], now()->addDay())->plainTextToken);

    $this->get('/verwaltung')->assertRedirect();
});

it('changes the language of the account', function () {
    $user = parentUser();

    $this->actingAs($user)->patchJson('/api/me', ['locale' => 'fr', 'is_admin' => true])->assertOk()->assertJsonPath('data.locale', 'fr');
    $this->patchJson('/api/me', ['locale' => 'xx'])->assertUnprocessable();
    expect($user->fresh()->is_admin)->toBeFalse();
});

it('serves the association file for iOS only when configured', function () {
    $this->get('/.well-known/apple-app-site-association')->assertNotFound();

    config(['familyos.apps.ios_app_id' => 'ABCDE12345.com.example.familyos']);
    $this->get('/.well-known/apple-app-site-association')->assertOk()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonPath('applinks.details.0.appIDs.0', 'ABCDE12345.com.example.familyos')
        ->assertJsonPath('applinks.details.0.components.0./', '/app/login/*');
});
