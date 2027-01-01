<?php

use App\Mail\MagicLinkMail;
use App\Models\MagicLink;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->withoutDefer();
    Mail::fake();
    config(['familyos.registration_mode' => 'closed', 'familyos.admin_email' => 'admin@example.com']);
});

it('sends a link to an existing account and signs in after confirming', function () {
    $user = User::factory()->create(['email' => 'erika@example.com']);

    $this->post('/login', ['email' => ' Erika@Example.com '])->assertRedirect('/login');
    $token = tokenFromUrl(sentMagicLinkUrl());

    // GET only shows a button (mail scanners), nothing is consumed.
    $this->get('/login/'.$token)->assertOk()->assertSee(__('Sign in'));
    $this->assertGuest();
    expect(MagicLink::first()->used_at)->toBeNull();

    $this->post('/login/'.$token)->assertRedirect(route('account.passkey-prompt'));
    $this->assertAuthenticatedAs($user);
});

it('stores only the hash of the token', function () {
    User::factory()->create(['email' => 'erika@example.com']);
    $this->post('/login', ['email' => 'erika@example.com']);
    $token = tokenFromUrl(sentMagicLinkUrl());

    expect(MagicLink::first()->token_hash)->toBe(hash('sha256', $token))->not->toBe($token);
});

it('gives the same answer for known and unknown addresses', function () {
    User::factory()->create(['email' => 'erika@example.com']);

    $known = $this->post('/login', ['email' => 'erika@example.com']);
    $unknown = $this->post('/login', ['email' => 'max@example.com']);

    expect($known->status())->toBe($unknown->status());
    expect($known->headers->get('Location'))->toBe($unknown->headers->get('Location'));
    Mail::assertSentCount(1);
});

it('does not register new accounts while registration is closed', function () {
    $this->post('/login', ['email' => 'max@example.com']);

    Mail::assertNothingSent();
    expect(User::count())->toBe(0);
});

it('registers new accounts when registration is open', function () {
    config(['familyos.registration_mode' => 'open']);

    $this->post('/login', ['email' => 'max@example.com']);
    $this->post('/login/'.tokenFromUrl(sentMagicLinkUrl()), ['age_confirmed' => '1']);

    $this->assertAuthenticated();
    expect(User::where('email', 'max@example.com')->sole()->age_confirmed_at)->not->toBeNull();
});

it('creates no account without the age confirmation and keeps the link usable', function () {
    config(['familyos.registration_mode' => 'open']);

    $this->post('/login', ['email' => 'max@example.com']);
    $url = '/login/'.tokenFromUrl(sentMagicLinkUrl());

    $this->get($url)->assertOk()->assertSee('I am at least 16 years old.');
    $this->post($url)->assertRedirect($url)->assertSessionHasErrors('age_confirmed');
    $this->assertGuest();
    expect(User::count())->toBe(0)->and(MagicLink::sole()->used_at)->toBeNull();

    $this->post($url, ['age_confirmed' => '1']);
    $this->assertAuthenticated();
});

it('never asks existing accounts for their age', function () {
    User::factory()->create(['email' => 'erika@example.com']);
    $this->post('/login', ['email' => 'erika@example.com']);

    $this->get('/login/'.tokenFromUrl(sentMagicLinkUrl()))->assertOk()->assertDontSee('name="age_confirmed"', false);
});

it('links the terms and the privacy policy where accounts are created', function () {
    config([
        'familyos.registration_mode' => 'open',
        'familyos.instance.terms_url' => 'https://example.com/terms',
        'familyos.instance.privacy_url' => 'https://example.com/privacy',
    ]);
    $notice = ['These apply when you create an account:', 'https://example.com/terms', 'How we handle your data:', 'https://example.com/privacy'];

    $this->get('/login')->assertSeeInOrder($notice);
    $this->post('/login', ['email' => 'max@example.com']);
    $this->get('/login/'.tokenFromUrl(sentMagicLinkUrl()))->assertSeeInOrder($notice);

    config(['familyos.registration_mode' => 'closed']);
    $this->get('/login')->assertDontSee($notice[0]);
});

it('lets the admin address register and makes it admin', function () {
    $this->post('/login', ['email' => 'admin@example.com']);
    $this->post('/login/'.tokenFromUrl(sentMagicLinkUrl()), ['age_confirmed' => '1']);

    expect(User::where('email', 'admin@example.com')->first()->is_admin)->toBeTrue();
});

it('works only once', function () {
    User::factory()->create(['email' => 'erika@example.com']);
    $this->post('/login', ['email' => 'erika@example.com']);
    $token = tokenFromUrl(sentMagicLinkUrl());

    $this->post('/login/'.$token);
    $this->post('/logout');

    $this->post('/login/'.$token)->assertStatus(410);
    $this->assertGuest();
});

it('rejects expired links', function () {
    User::factory()->create(['email' => 'erika@example.com']);
    $this->post('/login', ['email' => 'erika@example.com']);
    $token = tokenFromUrl(sentMagicLinkUrl());

    $this->travel(16)->minutes();

    $this->get('/login/'.$token)->assertStatus(410);
    $this->post('/login/'.$token)->assertStatus(410);
    $this->assertGuest();
});

it('rejects manipulated and malformed tokens', function () {
    User::factory()->create(['email' => 'erika@example.com']);
    $this->post('/login', ['email' => 'erika@example.com']);
    $token = tokenFromUrl(sentMagicLinkUrl());

    $manipulated = substr($token, 0, -1).($token[-1] === 'a' ? 'b' : 'a');
    $this->post('/login/'.$manipulated)->assertStatus(410);

    foreach ([substr($token, 0, 63), $token.'a', strtoupper($token), 'not-a-token'] as $bad) {
        $this->post('/login/'.$bad)->assertNotFound();
    }

    $this->assertGuest();
});

it('invalidates older links when a new one is requested', function () {
    User::factory()->create(['email' => 'erika@example.com']);
    $this->post('/login', ['email' => 'erika@example.com']);
    $first = tokenFromUrl(sentMagicLinkUrl());

    Mail::fake();
    $this->post('/login', ['email' => 'erika@example.com']);

    $this->post('/login/'.$first)->assertStatus(410);
});

it('rate limits requests per address', function () {
    User::factory()->create(['email' => 'erika@example.com']);

    foreach (range(1, 3) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$i])->post('/login', ['email' => 'erika@example.com']);
    }
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->post('/login', ['email' => 'erika@example.com']);

    Mail::assertSentCount(3);
});

it('rate limits requests per IP', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/login', ['email' => "user{$i}@example.com"])->assertRedirect();
    }

    $this->post('/login', ['email' => 'user6@example.com'])->assertTooManyRequests();
});

it('sends the link in the account language', function () {
    User::factory()->create(['email' => 'erika@example.com', 'locale' => 'de']);
    $this->post('/login', ['email' => 'erika@example.com']);

    Mail::assertSent(MagicLinkMail::class, fn (MagicLinkMail $mail) => $mail->locale === 'de');
});

it('only redirects to internal paths after sign-in', function () {
    $user = User::factory()->create(['email' => 'erika@example.com']);
    $user->forceFill(['passkey_prompt_dismissed_at' => now()])->save();

    $this->get('/login?next=//evil.example.com');
    $this->post('/login', ['email' => 'erika@example.com']);

    $this->post('/login/'.tokenFromUrl(sentMagicLinkUrl()))->assertRedirect('/');
});

it('shows the page in the browser language and falls back to English', function () {
    $this->withHeader('Accept-Language', 'de-DE,de;q=0.9')->get('/login')->assertSee('Anmelden');
    $this->withHeader('Accept-Language', 'fr')->get('/login')->assertSee('Se connecter');
    $this->withHeader('Accept-Language', 'es')->get('/login')->assertSee('Iniciar sesión');
    $this->withHeader('Accept-Language', 'it')->get('/login')->assertSee('Sign in');
});
