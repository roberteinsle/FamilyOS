<?php

use App\Mail\InvitationMail;
use App\Mail\MagicLinkMail;
use App\Models\Family;
use App\Models\Invitation;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->withoutDefer();
    Mail::fake();
    config(['familyos.registration_mode' => 'open', 'familyos.admin_email' => 'admin@example.com']);
});

function openSlot(User $parent): Member
{
    return Member::factory()->create(['family_id' => $parent->member->family_id]);
}

it('limits invitations per address across families', function () {
    config(['familyos.mail_limits.invitations_per_address' => 2]);
    $erika = parentUser();
    $other = Member::factory()->withUser()->create()->user;

    $this->actingAs($erika)->postJson('/api/members/'.openSlot($erika)->id.'/invitation', ['email' => 'max@example.com'])->assertAccepted();
    $this->actingAs($other)->postJson('/api/members/'.openSlot($other)->id.'/invitation', ['email' => 'MAX@example.com'])->assertAccepted();
    $this->actingAs($other)->postJson('/api/members/'.openSlot($other)->id.'/invitation', ['email' => 'max@example.com'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');

    Mail::assertSentCount(2);
    expect(Invitation::count())->toBe(2);

    $this->travel(25)->hours();
    $this->actingAs($erika)->postJson('/api/members/'.openSlot($erika)->id.'/invitation', ['email' => 'max@example.com'])->assertAccepted();
});

it('limits invitations of the whole instance per day', function () {
    config(['familyos.mail_limits.invitations' => 1]);
    $erika = parentUser();
    $slot = openSlot($erika);

    $this->actingAs($erika)->postJson('/api/members/'.$slot->id.'/invitation', ['email' => 'max@example.com'])->assertAccepted();
    $this->actingAs($erika)->postJson('/api/members/'.$slot->id.'/invitation', ['email' => 'moritz@example.com'])->assertUnprocessable();

    // The refused invitation does not replace the open one.
    Mail::assertSent(InvitationMail::class, 1);
    expect(Invitation::sole()->email)->toBe('max@example.com');
});

it('limits registration links but never locks out accounts, invited people or the admin', function () {
    config(['familyos.mail_limits.registrations' => 1]);
    $erika = parentUser();
    $this->actingAs($erika)->post('/family/members/'.openSlot($erika)->id.'/invite', ['email' => 'max@example.com']);
    $invite = tokenFromUrl(sentInvitationUrl());
    $this->post('/logout');

    $first = $this->post('/login', ['email' => 'new1@example.com']);
    $second = $this->post('/login', ['email' => 'new2@example.com']);

    // Same answer, but no second mail.
    expect($second->headers->get('Location'))->toBe($first->headers->get('Location'));
    Mail::assertSent(MagicLinkMail::class, 1);

    $this->post('/login', ['email' => 'erika@example.com']);
    $this->post('/login', ['email' => 'admin@example.com']);
    $this->post('/invite/'.$invite);
    foreach (['erika@example.com', 'admin@example.com', 'max@example.com'] as $email) {
        Mail::assertSent(MagicLinkMail::class, fn ($mail) => $mail->hasTo($email));
    }
});

it('has no daily limit when set to 0', function () {
    config(['familyos.mail_limits.registrations' => 0]);

    $this->post('/login', ['email' => 'new1@example.com']);
    $this->post('/login', ['email' => 'new2@example.com']);

    Mail::assertSentCount(2);
});

it('refuses web and email addresses in names', function (string $name) {
    $new = User::factory()->create();
    $this->actingAs($new)->postJson('/api/family', ['family_name' => $name, 'name' => 'Erika'])->assertJsonValidationErrors('family_name');
    $this->actingAs($new)->postJson('/api/family', ['family_name' => 'Family Mustermann', 'name' => $name])->assertJsonValidationErrors('name');
    expect(Family::count())->toBe(0);

    $this->actingAs(parentUser())->postJson('/api/members', ['name' => $name, 'role' => 'child'])->assertJsonValidationErrors('name');
})->with(['https://example.com', 'Win at example.com', 'www.example', 'erika@example', 'EXAMPLE.COM/x']);

it('accepts ordinary names', function (string $name) {
    $this->actingAs(User::factory()->create())->postJson('/api/family', ['family_name' => $name, 'name' => 'Erika'])->assertSuccessful();
})->with(['Family Mustermann', 'St. Pauli', 'J.R. & Co', 'Müller-Lüdenscheidt', 'Los García 2.0', '家族']);
