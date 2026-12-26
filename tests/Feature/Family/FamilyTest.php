<?php

use App\Models\Family;
use App\Models\Member;
use App\Models\User;

it('sends new users without a family to the setup', function () {
    $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('family.create'));
});

it('creates a family with the user as parent', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/family', ['family_name' => 'Family Mustermann', 'name' => 'Erika'])
        ->assertRedirect(route('family.show'));

    $member = $user->member()->first();
    expect($member->role)->toBe(Member::ROLE_PARENT)
        ->and($member->family->name)->toBe('Family Mustermann')
        ->and(strlen($member->id))->toBe(36);
});

it('does not create a second family for the same user', function () {
    $user = parentUser();

    $this->actingAs($user)->post('/family', ['family_name' => 'Other', 'name' => 'Erika'])->assertSessionHasErrors('name');
    expect(Family::count())->toBe(1);
});

it('validates family input', function () {
    $this->actingAs(User::factory()->create())
        ->post('/family', ['family_name' => str_repeat('x', 101), 'name' => ''])
        ->assertSessionHasErrors(['family_name', 'name']);
});

it('lets parents add children without an account', function () {
    $user = parentUser();

    $this->actingAs($user)->post('/family/members', ['name' => 'Max', 'role' => 'child'])->assertRedirect();

    $max = Member::where('name', 'Max')->first();
    expect($max->family_id)->toBe($user->member->family_id)
        ->and($max->role)->toBe('child')
        ->and($max->user_id)->toBeNull();
});

it('does not let children manage members', function () {
    $parent = parentUser();
    $child = User::factory()->create();
    Member::factory()->child()->withUser($child)->create(['family_id' => $parent->member->family_id]);

    $this->actingAs($child)->postJson('/api/members', ['name' => 'Moritz', 'role' => 'child'])->assertForbidden();
    expect(Member::count())->toBe(2);
});

it('hides members of other families', function () {
    $user = parentUser();
    $stranger = Member::factory()->create();

    $this->actingAs($user)->deleteJson('/api/members/'.$stranger->id)->assertNotFound();
    $this->actingAs($user)->patchJson('/api/members/'.$stranger->id, ['name' => 'X'])->assertNotFound();
    $this->actingAs($user)->postJson('/api/members/'.$stranger->id.'/invitation', ['email' => 'x@example.com'])->assertNotFound();
    expect($stranger->fresh()->name)->not->toBe('X');
});

it('keeps at least one parent with an account', function () {
    $user = parentUser();
    $me = $user->member;

    $this->actingAs($user)->patchJson('/api/members/'.$me->id, ['role' => 'child'])->assertUnprocessable();
    expect($me->fresh()->role)->toBe('parent');
});

it('does not let a parent remove themselves', function () {
    $user = parentUser();

    $this->actingAs($user)->deleteJson('/api/members/'.$user->member->id)->assertUnprocessable();
});

it('removes members as a soft delete visible to syncing clients', function () {
    $user = parentUser();
    $since = now()->subSecond()->toIso8601String();
    $max = Member::factory()->child()->create(['family_id' => $user->member->family_id, 'name' => 'Max']);

    $this->actingAs($user)->deleteJson('/api/members/'.$max->id)->assertNoContent();

    $this->actingAs($user)->getJson('/api/members')->assertJsonMissing(['name' => 'Max']);
    $this->actingAs($user)->getJson('/api/members?since='.urlencode($since))
        ->assertOk()
        ->assertJsonFragment(['id' => $max->id])
        ->assertJson(fn ($json) => $json->where('data', fn ($data) => collect($data)->firstWhere('id', $max->id)['deleted_at'] !== null)->etc());
});

it('accepts a client-chosen UUID for offline creation', function () {
    $user = parentUser();
    $id = '0b8a3f3e-5a3c-4f5e-9a51-2f0c5e9a7b11';

    $this->actingAs($user)->postJson('/api/members', ['id' => $id, 'name' => 'Max', 'role' => 'child'])
        ->assertCreated()->assertJsonPath('data.id', $id);
    $this->actingAs($user)->postJson('/api/members', ['id' => $id, 'name' => 'Max', 'role' => 'child'])
        ->assertUnprocessable();
});

it('returns the signed-in user with family via the API', function () {
    $user = parentUser();

    $this->actingAs($user)->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('data.member.name', 'Erika')
        ->assertJsonPath('data.member.is_me', true)
        ->assertJsonPath('data.family.name', 'Family Mustermann');
});

it('requires authentication for the API', function () {
    $this->getJson('/api/me')->assertUnauthorized();
    $this->getJson('/api/members')->assertUnauthorized();
});

it('requires a family for family endpoints', function () {
    $this->actingAs(User::factory()->create())->getJson('/api/members')->assertForbidden();
});

it('asks before removing a member and names what is lost', function () {
    $erika = parentUser();
    $family = $erika->member->family_id;
    Member::factory()->child()->create(['family_id' => $family, 'name' => 'Moritz']);
    Member::factory()->child()->withUser(User::factory()->create())->create(['family_id' => $family, 'name' => 'Max']);

    $this->actingAs($erika)->get('/family')
        ->assertOk()
        ->assertSee('data-confirm-title="Remove Moritz?"', false)
        ->assertSee('Moritz will be removed from the family.')
        ->assertSee('Max loses access to the family')
        ->assertDontSee('Remove Erika?');
});
