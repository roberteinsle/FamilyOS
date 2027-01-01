<?php

use App\Filament\Resources\AccessRequests\AccessRequestResource;
use App\Filament\Resources\AccessRequests\Pages\ListAccessRequests;
use App\Mail\AccessConfirmationMail;
use App\Mail\AccessInvitationMail;
use App\Mail\AccessReceivedMail;
use App\Mail\AccessRequestedMail;
use App\Mail\MagicLinkMail;
use App\Models\AccessRequest;
use App\Models\User;
use App\Services\Access\AccessRequestService;
use App\Services\Access\RegistrationSettings;
use App\Services\Family\FamilyDataService;
use App\Services\Instance\LegalSettings;
use App\Support\AdminArea;
use App\Support\Registration;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutDefer();
    Mail::fake();
    config(['familyos.registration_mode' => 'invite', 'familyos.admin_email' => 'admin@example.com']);
});

/** @return array<string, string> */
function requestDetails(array $overrides = []): array
{
    return $overrides + [
        'first_name' => 'Erika',
        'last_name' => 'Mustermann',
        'email' => ' Erika@Example.com ',
        'phone' => '+49 (0)171 / 123-4567',
        'message' => 'We met at the sports club.',
    ];
}

function confirmationToken(): string
{
    return tokenFromUrl((string) Mail::sent(AccessConfirmationMail::class)->last()?->url);
}

/** A request whose address is confirmed. */
function accessRequest(): AccessRequest
{
    app(AccessRequestService::class)->submit(requestDetails(), 'de');
    app(AccessRequestService::class)->confirm(confirmationToken());

    return AccessRequest::query()->where('email', 'erika@example.com')->sole();
}

function accessInvitationUrl(): string
{
    return (string) Mail::sent(AccessInvitationMail::class)->last()?->url;
}

function accessAdmin(): User
{
    $admin = User::factory()->create(['is_admin' => true, 'email' => 'admin@example.com']);
    $admin->passkeys()->create(['name' => 'Test device', 'credential_id' => Str::random(32), 'credential' => ['test' => true]]);

    return $admin;
}

it('never opens the registration by a typo or a missing value', function (mixed $mode, string $expected) {
    config(['familyos.registration_mode' => $mode]);

    expect(Registration::mode())->toBe($expected);
})->with([[null, 'invite'], ['', 'invite'], ['opne', 'invite'], ['true', 'invite'], ['Open', 'open'], ['closed', 'closed']]);

it('tells the admin only the name, and only after the address is confirmed', function () {
    $this->get('/request-invitation')->assertOk()->assertSee('How do you know us?')->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    $this->post('/request-invitation', requestDetails())->assertRedirect('/request-invitation')->assertSessionHasNoErrors();
    $this->get('/request-invitation')->assertSee('Almost done: please confirm your email address');

    expect(AccessRequest::sole()->status())->toBe('unconfirmed')
        ->and(app(AccessRequestService::class)->pendingCount())->toBe(0);
    Mail::assertSent(AccessConfirmationMail::class, fn (AccessConfirmationMail $mail) => $mail->hasTo('erika@example.com'));
    Mail::assertSentCount(1);

    // GET only shows a button (mail scanners).
    $link = '/request-invitation/'.confirmationToken();
    expect(AccessRequest::sole()->confirmation_hash)->toBe(hash('sha256', confirmationToken()));
    $this->get($link)->assertOk()->assertSee('Confirm email address')->assertHeader('Referrer-Policy', 'no-referrer');
    Mail::assertSentCount(1);

    // A double click sends nothing twice.
    $this->post($link)->assertRedirect('/request-invitation');
    $this->get('/request-invitation')->assertSee('Your request has been sent');
    $this->post($link)->assertRedirect('/request-invitation');

    expect(AccessRequest::sole())
        ->email->toBe('erika@example.com')->phone->toBe('+491711234567')->status()->toBe('new');
    Mail::assertSent(AccessRequestedMail::class, function (AccessRequestedMail $mail) {
        expect($mail->render())->toContain('Erika Mustermann')->toContain('/verwaltung/access-requests')
            ->not->toContain('erika@example.com')->not->toContain('sports club');

        return $mail->hasTo('admin@example.com');
    });
    Mail::assertSent(AccessReceivedMail::class, fn (AccessReceivedMail $mail) => $mail->hasTo('erika@example.com')
        && str_contains($mail->render(), 'as soon as the invitation is approved'));
    Mail::assertSentCount(3);
});

it('confirms from the app', function () {
    app(AccessRequestService::class)->submit(requestDetails(), 'en');

    $this->postJson('/api/access-requests/'.confirmationToken().'/confirmation')->assertOk();
    $this->postJson('/api/access-requests/'.str_repeat('a', 64).'/confirmation')->assertStatus(410);
    expect(AccessRequest::sole()->status())->toBe('new');
});

it('refuses wrong, replaced and expired confirmation links', function () {
    $service = app(AccessRequestService::class);
    $service->submit(requestDetails(), 'en');
    $first = confirmationToken();
    $service->submit(requestDetails(['message' => 'Second try']), 'en');
    $second = confirmationToken();

    $this->get('/request-invitation/'.$first)->assertStatus(410)->assertSee('This link is no longer valid');
    $this->post('/request-invitation/'.$first)->assertStatus(410);
    $this->post('/request-invitation/'.str_repeat('a', 64))->assertStatus(410);
    foreach (["' OR '1'='1", '%27%20OR%201=1%20--', "'; DROP TABLE users; --", strtoupper($second).'x'] as $payload) {
        $this->get('/request-invitation/'.$payload)->assertNotFound();
    }
    expect(AccessRequest::sole())->message->toBe('Second try')->status()->toBe('unconfirmed');

    $this->travel(8)->days();
    expect($service->confirm($second))->toBeFalse()
        ->and($service->purgeExpired())->toBe(1)
        ->and(AccessRequest::count())->toBe(0);
    $this->post('/request-invitation/'.$second)->assertStatus(410);
    Mail::assertNotSent(AccessRequestedMail::class);
});

it('never leaves someone who asks again without a mail', function () {
    $service = app(AccessRequestService::class);

    // Waiting: the details stay, the person reads that the request has arrived.
    $request = accessRequest();
    Mail::fake();
    $service->submit(requestDetails(['message' => 'Second try']), 'de');
    Mail::assertSent(AccessReceivedMail::class, fn (AccessReceivedMail $mail) => $mail->hasTo('erika@example.com'));
    Mail::assertSentCount(1);
    expect($request->refresh())->message->toBe('We met at the sports club.')->status()->toBe('new');

    // Invited: a sign-in link, the invitation stays valid.
    $service->invite($request);
    Mail::fake();
    $service->submit(requestDetails(), 'de');
    Mail::assertSent(MagicLinkMail::class, 1);
    Mail::assertSentCount(1);
    expect($request->refresh()->status())->toBe('invited');
});

it('asks for the confirmation of a request from before the confirmation existed', function () {
    $request = accessRequest();
    $request->forceFill(['confirmation_hash' => null, 'confirmation_expires_at' => null])->save();
    Mail::fake();

    app(AccessRequestService::class)->submit(requestDetails(), 'de');

    Mail::assertSent(AccessConfirmationMail::class, 1);
    expect($request->refresh()->status())->toBe('unconfirmed');
});

it('sends an address only a few confirmation mails per day', function () {
    foreach (range(1, 5) as $i) {
        app(AccessRequestService::class)->submit(requestDetails(), 'en');
    }

    Mail::assertSent(AccessConfirmationMail::class, 3);
});

it('never invites an address nobody confirmed and hides it in the admin area', function () {
    $service = app(AccessRequestService::class);
    $service->submit(requestDetails(), 'en');
    $service->invite(AccessRequest::sole());

    Mail::assertNotSent(AccessInvitationMail::class);
    expect($service->isInvited('erika@example.com'))->toBeFalse();
    $this->actingAs(accessAdmin())->withSession([AdminArea::PASSKEY_VERIFIED => true])
        ->get('/verwaltung/access-requests')->assertOk()->assertDontSee('Erika Mustermann');
});

it('names the person who decides in the second mail', function (array $settings, string $name) {
    app(RegistrationSettings::class)->update($settings);
    accessRequest();

    Mail::assertSent(AccessReceivedMail::class, fn (AccessReceivedMail $mail) => $mail->locale === 'de'
        && str_contains($mail->render(), 'sobald '.$name.' die Einladung bestätigt hat'));
})->with([
    [['inviter_name' => 'Max', 'inviter_full_name' => 'Max Mustermann'], 'Max Mustermann'],
    [['inviter_name' => 'Max'], 'Max'],
]);

it('validates every field and keeps the phone number optional', function () {
    $this->post('/request-invitation', [])->assertSessionHasErrors(['first_name', 'last_name', 'email', 'message'])->assertSessionDoesntHaveErrors('phone');
    $this->postJson('/api/access-requests', requestDetails(['first_name' => 'www.example.com', 'phone' => 'call me', 'message' => str_repeat('a', 1001)]))
        ->assertUnprocessable()->assertJsonValidationErrors(['first_name', 'phone', 'message']);
    expect(AccessRequest::count())->toBe(0);

    $this->postJson('/api/access-requests', requestDetails(['phone' => '']))->assertAccepted();
    expect(AccessRequest::sole()->phone)->toBeNull();
});

it('treats SQL in the form as text', function (string $payload) {
    $this->post('/request-invitation', requestDetails(['email' => $payload]))->assertSessionHasErrors('email');
    $this->postJson('/api/access-requests', requestDetails(['message' => $payload]))->assertAccepted();

    expect(AccessRequest::sole()->message)->toBe($payload);
})->with(["' OR '1'='1", "'; DROP TABLE users; --", "1' UNION SELECT NULL--"]);

it('does not take requests when the registration is open or closed', function (string $mode) {
    config(['familyos.registration_mode' => $mode]);

    $this->get('/request-invitation')->assertNotFound();
    $this->post('/request-invitation', requestDetails())->assertNotFound();
    $this->postJson('/api/access-requests', requestDetails())->assertNotFound();
    expect(AccessRequest::count())->toBe(0);
})->with(['open', 'closed']);

it('answers the same for known, waiting and declined addresses', function () {
    User::factory()->create(['email' => 'max@example.com']);
    app(AccessRequestService::class)->decline(accessRequest());
    Mail::fake();

    $answers = [];
    foreach (['max@example.com', 'erika@example.com', 'new@example.com'] as $email) {
        $response = $this->postJson('/api/access-requests', requestDetails(['email' => $email]));
        $answers[] = [$response->status(), $response->getContent()];
    }

    expect(array_unique($answers, SORT_REGULAR))->toHaveCount(1)
        ->and(AccessRequest::where('email', 'erika@example.com')->sole()->status())->toBe('declined')
        ->and(AccessRequest::where('email', 'max@example.com')->exists())->toBeFalse();
    // The existing account gets a sign-in link, the new address a confirmation mail.
    Mail::assertSent(MagicLinkMail::class, fn (MagicLinkMail $mail) => $mail->hasTo('max@example.com') && ! $mail->isRegistration);
    Mail::assertSent(AccessConfirmationMail::class, 1);
});

it('ignores bots and limits requests per visitor and day', function () {
    $this->post('/request-invitation', requestDetails(['website' => 'https://example.com']))->assertRedirect();
    expect(AccessRequest::count())->toBe(0);

    config(['familyos.mail_limits.access_requests' => 1]);
    $this->post('/request-invitation', requestDetails())->assertSessionHasNoErrors();
    $this->post('/request-invitation', requestDetails(['email' => 'max@example.com']))->assertSessionHasErrors('email');
    $this->post('/request-invitation', requestDetails())->assertTooManyRequests();
    expect(AccessRequest::count())->toBe(1);
});

it('creates no account before the invitation, neither on the web nor in the app', function () {
    accessRequest();
    Mail::fake();

    $this->post('/login', ['email' => 'erika@example.com'])->assertRedirect('/login');
    $this->postJson('/api/auth/magic-link', ['email' => 'erika@example.com', 'code_challenge' => hash('sha256', str_repeat('a', 43))])->assertAccepted();

    Mail::assertNothingSent();
    expect(User::count())->toBe(0);
});

it('lets an invited person create an account once', function () {
    $request = accessRequest();
    app(AccessRequestService::class)->invite($request);
    Mail::assertSent(AccessInvitationMail::class, fn (AccessInvitationMail $mail) => $mail->hasTo('erika@example.com') && $mail->locale === 'de');
    $token = tokenFromUrl(accessInvitationUrl());
    expect($request->token_hash)->toBe(hash('sha256', $token));

    // GET only shows a button (mail scanners).
    $this->get('/invite/'.$token)->assertOk()->assertSee('Accept invitation');
    Mail::assertNotSent(MagicLinkMail::class);

    $this->post('/invite/'.$token)->assertRedirect('/login');
    $login = '/login/'.tokenFromUrl(sentMagicLinkUrl());
    $this->post($login)->assertSessionHasErrors('age_confirmed');
    $this->post($login, ['age_confirmed' => '1']);
    $this->assertAuthenticated();
    expect($request->refresh()->status())->toBe('joined');

    $this->post('/logout');
    $this->get('/invite/'.$token)->assertStatus(410);

    // Without the account the used invitation lets nobody in again.
    User::query()->delete();
    Mail::fake();
    $this->post('/login', ['email' => 'erika@example.com']);
    Mail::assertNothingSent();
});

it('accepts the invitation from the app', function () {
    app(AccessRequestService::class)->invite(accessRequest());
    $verifier = str_repeat('a', 43);

    $this->postJson('/api/invitations/'.tokenFromUrl(accessInvitationUrl()), ['code_challenge' => hash('sha256', $verifier)])->assertAccepted();
    $this->postJson('/api/auth/token', [
        'token' => tokenFromUrl(sentMagicLinkUrl()), 'code_verifier' => $verifier, 'device_name' => 'Test phone', 'age_confirmed' => true,
    ])->assertCreated();

    expect(User::sole()->email)->toBe('erika@example.com');
});

it('ends the invitation after 7 days, when it is declined and when a new one is sent', function () {
    $service = app(AccessRequestService::class);
    $request = accessRequest();
    $service->invite($request);
    $first = tokenFromUrl(accessInvitationUrl());

    $service->invite($request);
    $second = tokenFromUrl(accessInvitationUrl());
    $this->get('/invite/'.$first)->assertStatus(410);
    $this->get('/invite/'.$second)->assertOk();

    $this->travel(8)->days();
    $this->get('/invite/'.$second)->assertStatus(410);
    expect($service->isInvited('erika@example.com'))->toBeFalse()->and($request->status())->toBe('expired');

    $service->invite($request);
    $service->decline($request);
    $this->get('/invite/'.tokenFromUrl(accessInvitationUrl()))->assertStatus(410);
    expect($service->isInvited('erika@example.com'))->toBeFalse();
});

it('creates no account when the invitation is withdrawn while a sign-in link is open', function () {
    $service = app(AccessRequestService::class);
    $request = accessRequest();
    $service->invite($request);
    $this->post('/login', ['email' => 'erika@example.com']);
    $service->decline($request);

    $this->post('/login/'.tokenFromUrl(sentMagicLinkUrl()), ['age_confirmed' => '1'])->assertStatus(410);
    expect(User::count())->toBe(0);
});

it('deletes requests 30 days after the decision, waiting ones stay', function () {
    $service = app(AccessRequestService::class);
    $service->decline(accessRequest());
    $service->submit(requestDetails(['email' => 'max@example.com']), 'en');
    $service->confirm(confirmationToken());

    $this->travel(29)->days();
    expect($service->purgeExpired())->toBe(0);

    $this->travel(2)->days();
    $this->artisan('families:purge')->assertSuccessful();
    expect(AccessRequest::pluck('email')->all())->toBe(['max@example.com']);
});

it('deletes the request together with the account', function () {
    accessRequest();
    $user = User::factory()->create(['email' => 'erika@example.com']);

    app(FamilyDataService::class)->deleteAccount($user, 'erika@example.com');
    expect(AccessRequest::count())->toBe(0);
});

it('lets admins invite and decline in the admin area', function () {
    $request = accessRequest();
    $this->actingAs(accessAdmin())->withSession([AdminArea::PASSKEY_VERIFIED => true]);

    $this->get('/verwaltung/access-requests')->assertOk()->assertSee('Erika Mustermann')->assertSee('We met at the sports club.')->assertSee('123-4567');

    Livewire::test(ListAccessRequests::class)->callTableAction('invite', $request)->assertNotified('Invitation sent.');
    expect($request->refresh()->status())->toBe('invited');
    Mail::assertSent(AccessInvitationMail::class, 1);

    Livewire::test(ListAccessRequests::class)->callTableAction('decline', $request)->assertNotified('Request declined.');
    expect($request->refresh()->status())->toBe('declined');
});

it('lets admins delete a request, so the address can ask again at once', function () {
    config(['familyos.mail_limits.access_requests_per_address' => 1]);
    $service = app(AccessRequestService::class);
    $request = accessRequest();
    $service->decline($request);

    Mail::fake();
    $service->submit(requestDetails(), 'de');
    Mail::assertNothingSent();

    $service->invite($request);
    $link = '/invite/'.tokenFromUrl(accessInvitationUrl());
    $this->actingAs(accessAdmin())->withSession([AdminArea::PASSKEY_VERIFIED => true]);
    Livewire::test(ListAccessRequests::class)->callTableAction('delete', $request)->assertNotified('Request deleted.');
    expect(AccessRequest::count())->toBe(0);
    $this->get($link)->assertStatus(410);

    $service->submit(requestDetails(), 'de');
    Mail::assertSent(AccessConfirmationMail::class, 1);
});

it('keeps the account when its request is deleted', function () {
    $request = accessRequest();
    User::factory()->create(['email' => 'erika@example.com']);
    app(AccessRequestService::class)->markJoined('erika@example.com');

    app(AccessRequestService::class)->delete($request->refresh());

    expect(AccessRequest::count())->toBe(0)->and(User::where('email', 'erika@example.com')->exists())->toBeTrue();
});

it('keeps requests away from everyone who is no admin', function () {
    $this->get('/verwaltung/access-requests')->assertRedirect();

    $user = User::factory()->create();
    $user->passkeys()->create(['name' => 'Test device', 'credential_id' => Str::random(32), 'credential' => ['test' => true]]);
    $this->actingAs($user)->withSession([AdminArea::PASSKEY_VERIFIED => true])->get('/verwaltung/access-requests')->assertForbidden();
    expect(AccessRequestResource::canAccess())->toBeFalse();
});

it('uses the name and the guide the admin entered', function () {
    config(['familyos.source_url' => 'https://github.com/example/familyos']);
    $this->actingAs(accessAdmin())->withSession([AdminArea::PASSKEY_VERIFIED => true]);
    Livewire::test(ListAccessRequests::class)
        ->callAction('settings', ['inviter_name' => 'Max', 'guide_url' => 'javascript:alert(1)'])->assertHasActionErrors(['guide_url']);
    Livewire::test(ListAccessRequests::class)
        ->callAction('settings', ['inviter_name' => 'Max', 'guide_url' => 'https://example.com/server', 'guide_locale' => 'de'])->assertHasNoActionErrors();
    auth()->logout();

    $this->get('/request-invitation')->assertOk()->assertSee('How do you know Max?');
    $this->get('/de')->assertSee('href="https://example.com/server"', false)->assertSee('href="https://github.com/example/familyos/wiki/Self-hosting"', false);
    $this->get('/en')->assertDontSee('https://example.com/server', false)->assertSee('href="https://github.com/example/familyos/wiki/Self-hosting"', false);
});

it('describes the requests in the privacy policy only while there are any', function (string $locale, string $title) {
    $legal = app(LegalSettings::class);
    $legal->update(['name' => 'Erika Mustermann', 'street' => 'Musterstraße 1', 'postcode_city' => '12345 Musterstadt', 'email' => 'hello@example.com', 'log_retention_days' => 14]);

    expect($legal->render('privacy', $locale))->toContain($title);
    config(['familyos.registration_mode' => 'closed']);
    expect($legal->render('privacy', $locale))->not->toContain($title);
})->with([
    ['en', '## Requesting an invitation'],
    ['de', '## Anfrage nach einer Einladung'],
    ['fr', "## Demande d'invitation"],
    ['es', '## Solicitud de invitación'],
]);
