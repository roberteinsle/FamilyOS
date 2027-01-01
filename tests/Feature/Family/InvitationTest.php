<?php

use App\Mail\MagicLinkMail;
use App\Models\Invitation;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->withoutDefer();
    Mail::fake();
    config(['familyos.registration_mode' => 'closed']);
});

function invitedMember(User $parent): Member
{
    return Member::factory()->child()->create(['family_id' => $parent->member->family_id, 'name' => 'Max']);
}

it('invites an email into a member and links the new account', function () {
    $parent = parentUser();
    $max = invitedMember($parent);

    $this->actingAs($parent)->post('/family/members/'.$max->id.'/invite', ['email' => 'Max@Example.com', 'parental_consent' => '1'])->assertRedirect();
    $this->post('/logout');

    $invite = tokenFromUrl(sentInvitationUrl());
    expect(Invitation::first()->token_hash)->toBe(hash('sha256', $invite));

    $this->get('/invite/'.$invite)->assertOk()->assertSee('Family Mustermann');
    $this->post('/invite/'.$invite)->assertRedirect('/login');

    // Registration is closed, but the invitation allows exactly this address.
    Mail::assertSent(MagicLinkMail::class, fn ($mail) => $mail->hasTo('max@example.com'));
    $this->post('/login/'.tokenFromUrl(sentMagicLinkUrl()));

    $user = User::where('email', 'max@example.com')->first();
    $this->assertAuthenticatedAs($user);
    expect($max->fresh()->user_id)->toBe($user->id)
        ->and($user->age_confirmed_at)->toBeNull()
        ->and(Invitation::first()->accepted_at)->not->toBeNull()
        ->and(Invitation::first()->parental_consent_at)->not->toBeNull();
});

it('links an existing account without a family', function () {
    $parent = parentUser();
    $max = invitedMember($parent);
    $existing = User::factory()->create(['email' => 'max@example.com']);

    $this->actingAs($parent)->postJson('/api/members/'.$max->id.'/invitation', ['email' => 'max@example.com', 'parental_consent' => '1'])->assertAccepted();
    // The API call resolved the user through the Sanctum guard, which keeps it in memory.
    app('auth')->forgetGuards();

    $this->post('/invite/'.tokenFromUrl(sentInvitationUrl()));
    $this->post('/login/'.tokenFromUrl(sentMagicLinkUrl()));

    expect($max->fresh()->user_id)->toBe($existing->id);
});

it('does not accept an invitation twice', function () {
    $parent = parentUser();
    $max = invitedMember($parent);

    $this->actingAs($parent)->post('/family/members/'.$max->id.'/invite', ['email' => 'max@example.com', 'parental_consent' => '1']);
    $this->post('/logout');
    $invite = tokenFromUrl(sentInvitationUrl());

    $this->post('/invite/'.$invite);
    $this->post('/login/'.tokenFromUrl(sentMagicLinkUrl()));
    $this->post('/logout');

    $this->get('/invite/'.$invite)->assertStatus(410);
    $this->post('/invite/'.$invite)->assertStatus(410);
});

it('expires invitations', function () {
    $parent = parentUser();
    $max = invitedMember($parent);
    $this->actingAs($parent)->post('/family/members/'.$max->id.'/invite', ['email' => 'max@example.com', 'parental_consent' => '1']);
    $this->post('/logout');

    $this->travel(8)->days();

    $this->get('/invite/'.tokenFromUrl(sentInvitationUrl()))->assertStatus(410);
});

it('does not invite into members that already have an account', function () {
    $parent = parentUser();

    $this->actingAs($parent)->postJson('/api/members/'.$parent->member->id.'/invitation', ['email' => 'x@example.com'])->assertUnprocessable();
    Mail::assertNothingSent();
});

it('does not let children invite', function () {
    $parent = parentUser();
    $child = User::factory()->create();
    Member::factory()->child()->withUser($child)->create(['family_id' => $parent->member->family_id]);
    $max = invitedMember($parent);

    $this->actingAs($child)->postJson('/api/members/'.$max->id.'/invitation', ['email' => 'x@example.com'])->assertForbidden();
});

it('shows an invitation error at the field of that member only', function () {
    $parent = parentUser();
    $max = invitedMember($parent);
    $moritz = invitedMember($parent);

    $this->actingAs($parent)->from('/family')
        ->followingRedirects()
        ->post('/family/members/'.$max->id.'/invite', ['email' => 'not-an-address', '_member' => $max->id])
        ->assertOk()
        ->assertSee('id="invite-error-'.$max->id.'"', false)
        ->assertSee('value="not-an-address"', false)
        ->assertDontSee('invite-error-'.$moritz->id, false);
});

it('invites a child only with the consent of the parent', function () {
    $parent = parentUser();
    $max = invitedMember($parent);
    $url = '/api/members/'.$max->id.'/invitation';

    $this->actingAs($parent)->postJson($url, ['email' => 'max@example.com'])->assertJsonValidationErrors('parental_consent');
    $this->actingAs($parent)->postJson($url, ['email' => 'max@example.com', 'parental_consent' => false])->assertJsonValidationErrors('parental_consent');
    Mail::assertNothingSent();
    expect(Invitation::count())->toBe(0);

    $this->actingAs($parent)->from('/family')->followingRedirects()
        ->post('/family/members/'.$max->id.'/invite', ['email' => 'max@example.com', '_member' => $max->id])
        ->assertSee('id="consent-error-'.$max->id.'"', false)
        ->assertSee('value="max@example.com"', false);
});

it('asks an invited parent for the age instead of a consent', function () {
    $parent = parentUser();
    $paul = Member::factory()->create(['family_id' => $parent->member->family_id, 'name' => 'Paul']);

    $this->actingAs($parent)->post('/family/members/'.$paul->id.'/invite', ['email' => 'paul@example.com'])->assertSessionHasNoErrors();
    $this->post('/logout');
    expect(Invitation::sole()->parental_consent_at)->toBeNull();

    $this->post('/invite/'.tokenFromUrl(sentInvitationUrl()));
    $login = '/login/'.tokenFromUrl(sentMagicLinkUrl());

    $this->post($login)->assertSessionHasErrors('age_confirmed');
    expect($paul->fresh()->user_id)->toBeNull();

    $this->post($login, ['age_confirmed' => '1']);
    expect($paul->fresh()->user_id)->not->toBeNull();
});
