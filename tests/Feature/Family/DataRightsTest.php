<?php

use App\Http\Middleware\RunHousekeeping;
use App\Models\Family;
use App\Models\Invitation;
use App\Models\MagicLink;
use App\Models\Member;
use App\Models\PushSubscription;
use App\Models\Task;
use App\Models\User;
use App\Modules\Contracts\HasFamilyData;
use App\Modules\ModuleRegistry;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** A family with two parents with accounts, a child with an account and a child without one. */
function dataFamily(): array
{
    $erika = parentUser();
    $family = $erika->member->family;
    $max = User::factory()->create(['email' => 'max@example.com']);
    Member::factory()->withUser($max)->create(['family_id' => $family->id, 'name' => 'Max']);
    $lisa = User::factory()->create(['email' => 'lisa@example.com']);
    Member::factory()->child()->withUser($lisa)->create(['family_id' => $family->id, 'name' => 'Lisa']);
    Member::factory()->child()->create(['family_id' => $family->id, 'name' => 'Paul']);
    Task::factory()->create(['family_id' => $family->id, 'title' => 'Empty the dishwasher', 'created_by_id' => $erika->member->id]);

    return [$family, $erika, $max, $lisa];
}

it('exports the family data for parents, with every module', function () {
    [$family, $erika] = dataFamily();

    $response = $this->actingAs($erika)->get('/account/data/export')->assertOk();

    expect($response->headers->get('Content-Disposition'))->toContain('attachment; filename=')
        ->and($response->json('family.name'))->toBe($family->name)
        ->and(collect($response->json('members'))->pluck('name')->sort()->values()->all())->toBe(['Erika', 'Lisa', 'Max', 'Paul'])
        ->and(collect($response->json('members'))->firstWhere('name', 'Lisa')['email'])->toBe('lisa@example.com')
        ->and($response->json('modules.tasks.tasks.0.title'))->toBe('Empty the dishwasher');

    $this->actingAs($erika)->getJson('/api/family/export')->assertOk()->assertJsonPath('format', 'familyos-export');
});

it('never puts secrets into the export', function () {
    [$family, $erika] = dataFamily();
    Invitation::query()->forceCreate([
        'family_id' => $family->id, 'member_id' => $family->members()->where('name', 'Paul')->value('id'),
        'invited_by_id' => $erika->member->id, 'email' => 'paul@example.com',
        'token_hash' => str_repeat('a', 64), 'expires_at' => now()->addDay(),
    ]);
    $erika->passkeys()->create(['name' => 'Phone', 'credential_id' => Str::random(32), 'credential' => ['secret' => 'passkey-secret']]);

    $body = $this->actingAs($erika)->getJson('/api/family/export')->assertOk()->getContent();

    expect($body)->toContain('paul@example.com')
        ->not->toContain(str_repeat('a', 64))
        ->not->toContain('passkey-secret')
        ->not->toContain('token_hash');
});

it('lets only parents export', function () {
    [, , , $lisa] = dataFamily();

    $this->actingAs($lisa)->getJson('/api/family/export')->assertForbidden();
    $this->actingAs($lisa)->get('/account/data/export')->assertForbidden();
});

it('keeps other families out of the export', function () {
    [, $erika] = dataFamily();
    $other = Member::factory()->create(['name' => 'Stranger']);
    Task::factory()->create(['family_id' => $other->family_id, 'title' => 'Foreign task']);

    $body = $this->actingAs($erika)->getJson('/api/family/export')->getContent();

    expect($body)->not->toContain('Stranger')->not->toContain('Foreign task');
});

it('asks every module with family data for its export', function () {
    $modules = app(ModuleRegistry::class)->withFamilyData();

    expect(collect($modules)->map->key()->all())->toContain('tasks');
    foreach ($modules as $module) {
        expect($module)->toBeInstanceOf(HasFamilyData::class);
    }
});

it('deletes an account after typing the email address', function () {
    [$family, , $max] = dataFamily();
    PushSubscription::query()->forceCreate([
        'user_id' => $max->id, 'endpoint' => 'https://fcm.googleapis.com/x', 'endpoint_hash' => hash('sha256', 'x'),
        'public_key' => 'k', 'auth_token' => 'a',
    ]);
    $max->createToken('app');

    $this->actingAs($max)->delete('/account', ['confirmation' => 'wrong@example.com'])->assertSessionHasErrors('confirmation');
    expect(User::whereKey($max->id)->exists())->toBeTrue();

    $this->actingAs($max)->delete('/account', ['confirmation' => ' MAX@example.com '])->assertSessionHasNoErrors()->assertRedirect(route('login'));

    expect(User::whereKey($max->id)->exists())->toBeFalse()
        ->and(PushSubscription::where('user_id', $max->id)->exists())->toBeFalse()
        ->and(Member::where('name', 'Max')->first()->user_id)->toBeNull()
        ->and($family->fresh())->not->toBeNull();
    $this->assertGuest();
});

it('deletes a child account through the API', function () {
    [, , , $lisa] = dataFamily();

    $this->actingAs($lisa)->deleteJson('/api/me', ['confirmation' => 'lisa@example.com'])->assertNoContent();

    expect(User::where('email', 'lisa@example.com')->exists())->toBeFalse();
});

it('keeps the last parent with an account from leaving the others behind', function () {
    $erika = parentUser();
    $lisa = User::factory()->create(['email' => 'lisa@example.com']);
    Member::factory()->child()->withUser($lisa)->create(['family_id' => $erika->member->family_id]);

    $this->actingAs($erika)->deleteJson('/api/me', ['confirmation' => 'erika@example.com'])
        ->assertUnprocessable()->assertJsonValidationErrors('account');

    expect(User::whereKey($erika->id)->exists())->toBeTrue();
});

it('deletes the family with the last account', function () {
    $erika = parentUser();
    $family = $erika->member->family;
    Member::factory()->child()->create(['family_id' => $family->id, 'name' => 'Paul']);

    $this->actingAs($erika)->deleteJson('/api/me', ['confirmation' => 'erika@example.com'])->assertNoContent();

    expect(Family::whereKey($family->id)->exists())->toBeFalse()
        ->and(Member::withTrashed()->where('family_id', $family->id)->exists())->toBeFalse();
});

it('schedules the family deletion and lets a parent undo it', function () {
    [$family, $erika, $max] = dataFamily();

    $this->actingAs($erika)->post('/family/deletion', ['confirmation' => 'Wrong name'])->assertSessionHasErrors('confirmation');
    expect($family->fresh()->deletion_requested_at)->toBeNull();

    $this->actingAs($erika)->post('/family/deletion', ['confirmation' => $family->name])->assertRedirect(route('account.data'));
    expect($family->fresh()->deletion_requested_at)->not->toBeNull();

    $this->actingAs($max)->getJson('/api/family')->assertJsonPath('data.deletion_due_at', $family->fresh()->deletionDueAt()->toIso8601String());
    $this->actingAs($max)->get('/family')->assertSee(__(':family and everything in it will be deleted for good on :date.', [
        'family' => $family->name, 'date' => $family->fresh()->deletionDueAt()->timezone('Europe/Berlin')->locale('en')->isoFormat('LL'),
    ]));

    $this->actingAs($max)->deleteJson('/api/family/deletion')->assertOk()->assertJsonPath('data.deletion_requested_at', null);
});

it('lets only parents delete the family', function () {
    [$family, , , $lisa] = dataFamily();

    $this->actingAs($lisa)->postJson('/api/family/deletion', ['confirmation' => $family->name])->assertForbidden();
    $this->actingAs($lisa)->deleteJson('/api/family/deletion')->assertForbidden();

    expect($family->fresh()->deletion_requested_at)->toBeNull();
});

it('purges families after the grace period, not before', function () {
    [$family, $erika, $max] = dataFamily();
    $other = Member::factory()->create();
    $this->actingAs($erika)->postJson('/api/family/deletion', ['confirmation' => $family->name])->assertOk();

    $this->travel(Family::DELETION_GRACE_DAYS - 1)->days();
    $this->artisan('families:purge')->assertSuccessful();
    expect(Family::whereKey($family->id)->exists())->toBeTrue();

    $this->travel(2)->days();
    $this->artisan('families:purge')->assertSuccessful();

    expect(Family::whereKey($family->id)->exists())->toBeFalse()
        ->and(Task::withTrashed()->where('family_id', $family->id)->exists())->toBeFalse()
        ->and(Member::withTrashed()->where('family_id', $family->id)->exists())->toBeFalse()
        ->and(User::whereKey($max->id)->exists())->toBeTrue()
        ->and(Family::whereKey($other->family_id)->exists())->toBeTrue();
});

it('purges lazily after a web request at most once an hour', function () {
    [$family] = dataFamily();
    $family->forceFill(['deletion_requested_at' => now()->subDays(Family::DELETION_GRACE_DAYS + 1)])->save();
    Cache::forget(RunHousekeeping::CACHE_KEY);

    $this->get('/login')->assertOk();

    expect(Family::whereKey($family->id)->exists())->toBeFalse();
});

it('deletes expired sign-in links and invitations, but keeps open and accepted ones', function (string $way) {
    [$family, $erika] = dataFamily();
    $slot = $family->members()->where('name', 'Paul')->value('id');
    foreach (['open' => [1, null], 'expired' => [-1, null], 'accepted' => [-1, now()->subDays(2)]] as $name => [$days, $acceptedAt]) {
        Invitation::query()->forceCreate([
            'family_id' => $family->id, 'member_id' => $slot, 'invited_by_id' => $erika->member->id, 'email' => $name.'@example.com',
            'token_hash' => hash('sha256', $name), 'expires_at' => now()->addDays($days), 'accepted_at' => $acceptedAt,
        ]);
        MagicLink::query()->forceCreate(['email' => $name.'@example.com', 'token_hash' => hash('sha256', $name), 'expires_at' => now()->addDays($days)]);
    }

    if ($way === 'command') {
        $this->artisan('families:purge')->assertSuccessful();
    } else {
        Cache::forget(RunHousekeeping::CACHE_KEY);
        $this->get('/login')->assertOk();
    }

    expect(Invitation::query()->orderBy('email')->pluck('email')->all())->toBe(['accepted@example.com', 'open@example.com'])
        ->and(MagicLink::query()->pluck('email')->all())->toBe(['open@example.com'])
        ->and(Family::whereKey($family->id)->exists())->toBeTrue();
})->with(['command', 'housekeeping']);

it('explains publicly how to delete an account', function () {
    $this->get('/delete-account')->assertOk()->assertSee(__('Delete account'));
    $this->actingAs(parentUser())->get('/delete-account')->assertRedirect(route('account.data'));
});

it('shows the data page to children without the parent sections', function () {
    [, $erika, , $lisa] = dataFamily();

    $this->actingAs($erika)->get('/account/data')->assertOk()->assertSee(__('Download export'))->assertSee(__('Delete family'));
    $this->actingAs($lisa)->get('/account/data')->assertOk()->assertDontSee(__('Download export'))->assertDontSee(__('Delete family'))->assertSee(__('Delete account'));
});

it('removes the photo files of a purged family and keeps other families\' files', function () {
    Storage::fake('task-images');
    [$family, $erika] = dataFamily();
    $other = Member::factory()->create();
    Storage::disk('task-images')->put("{$family->id}/some-task/photo.jpg", 'x');
    Storage::disk('task-images')->put("{$other->family_id}/other-task/photo.jpg", 'y');

    $this->actingAs($erika)->postJson('/api/family/deletion', ['confirmation' => $family->name])->assertOk();
    $this->travel(Family::DELETION_GRACE_DAYS + 1)->days();
    $this->artisan('families:purge')->assertSuccessful();

    Storage::disk('task-images')->assertMissing("{$family->id}/some-task/photo.jpg");
    Storage::disk('task-images')->assertExists("{$other->family_id}/other-task/photo.jpg");
});
