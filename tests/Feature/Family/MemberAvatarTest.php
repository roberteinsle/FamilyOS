<?php

use App\Models\Member;
use App\Models\Task;
use App\Models\User;
use App\Services\Family\FamilyDataService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * Profile pictures: rights per role, private storage, crop, cleanup.
 */

beforeEach(function () {
    Storage::fake('member-avatars');
    Storage::fake('task-images');
});

function avatarFiles(): array
{
    return Storage::disk('member-avatars')->allFiles();
}

/** A child with an account in the given parent's family (Max). */
function childUserOf(User $parent): User
{
    $user = User::factory()->create(['email' => 'max@example.com']);
    Member::factory()->child()->withUser($user)->create(['family_id' => $parent->member->family_id, 'name' => 'Max']);

    return $user;
}

it('stores the own picture as a private square WebP and shows it everywhere', function () {
    $erika = parentUser();
    $member = $erika->member;
    Task::factory()->create(['family_id' => $member->family_id, 'created_by_id' => $member->id])->assignees()->attach($member);

    $this->actingAs($erika)->get(route('family.members.avatar.edit', $member))->assertOk()->assertSee('Profile picture')->assertDontSee('Remove picture');
    $this->post(route('family.members.avatar.store', $member), ['image' => UploadedFile::fake()->image('me.jpg', 1200, 800)])
        ->assertRedirect(route('family.members.avatar.edit', $member))
        ->assertSessionHas('status', 'avatar-saved');

    $member->refresh();
    expect(avatarFiles())->toBe([$member->avatarPath()]);
    $info = getimagesize(Storage::disk('member-avatars')->path($member->avatarPath()));
    expect([$info[0], $info[1], $info['mime']])->toBe([512, 512, 'image/webp']);

    $response = $this->get($member->avatarUrl())->assertOk()->assertHeader('Content-Type', 'image/webp');
    expect($response->headers->get('Cache-Control'))->toContain('private');

    // Header plus one avatar per place.
    foreach ([route('family.show'), route('tasks.index'), route('family.members.avatar.edit', $member)] as $page) {
        $html = $this->get($page)->assertOk()->getContent();
        expect(substr_count($html, 'src="'.e($member->avatarUrl()).'"'))->toBeGreaterThanOrEqual(2);
    }
});

it('crops portrait photos a third from the top', function () {
    $erika = parentUser();
    $image = imagecreatetruecolor(100, 400); // The square covers rows 100–199.
    imagefilledrectangle($image, 0, 100, 99, 199, imagecolorallocate($image, 0, 255, 0));
    $path = tempnam(sys_get_temp_dir(), 'img');
    imagepng($image, $path);

    $this->actingAs($erika)->post(route('family.members.avatar.store', $erika->member), ['image' => new UploadedFile($path, 'p.png', 'image/png', null, true)])->assertSessionHasNoErrors();

    $stored = imagecreatefromwebp(Storage::disk('member-avatars')->path($erika->member->refresh()->avatarPath()));
    expect(imagesx($stored))->toBe(100)->and(imagesy($stored))->toBe(100);
    foreach ([10, 90] as $y) {
        expect(imagecolorsforindex($stored, imagecolorat($stored, 50, $y))['green'])->toBeGreaterThan(200);
    }
});

it('replaces and removes the picture together with its file', function () {
    $erika = parentUser();
    $member = $erika->member;
    $url = "/api/members/{$member->id}/avatar";

    $first = $this->actingAs($erika)->post($url, ['image' => UploadedFile::fake()->image('a.png', 60, 60)], ['Accept' => 'application/json'])->assertOk()->json('data.avatar_url');
    $second = $this->post($url, ['image' => UploadedFile::fake()->image('b.png', 60, 60)], ['Accept' => 'application/json'])->assertOk()->json('data.avatar_url');

    expect($first)->not->toBeNull()->not->toBe($second)->and(avatarFiles())->toHaveCount(1);
    $this->get($second)->assertOk();
    $this->getJson('/api/members')->assertJsonPath('data.0.avatar_url', $second);

    $this->deleteJson($url)->assertNoContent();
    $this->deleteJson($url)->assertNoContent();
    expect(avatarFiles())->toBe([])->and($member->refresh()->avatar_id)->toBeNull();
    $this->getJson($url)->assertNotFound();
});

it('lets parents change every picture and children only their own', function () {
    $erika = parentUser();
    $max = childUserOf($erika);
    $moritz = Member::factory()->child()->create(['family_id' => $erika->member->family_id, 'name' => 'Moritz']);
    $photo = fn () => ['image' => UploadedFile::fake()->image('p.png', 50, 50)];

    $this->actingAs($erika)->post(route('family.members.avatar.store', $moritz), $photo())->assertRedirect();
    $this->actingAs($max)->post(route('family.members.avatar.store', $max->member), $photo())->assertRedirect();

    $this->post(route('family.members.avatar.store', $moritz), $photo())->assertForbidden();
    $this->post("/api/members/{$erika->member->id}/avatar", $photo(), ['Accept' => 'application/json'])->assertForbidden();
    $this->deleteJson("/api/members/{$moritz->id}/avatar")->assertForbidden();
    $this->get(route('family.members.avatar.edit', $moritz))->assertForbidden();

    // Everyone in the family sees the pictures; only the own one is a link for a child.
    $this->get($moritz->refresh()->avatarUrl())->assertOk();
    $this->get(route('family.show'))->assertOk()
        ->assertSee(route('family.members.avatar.edit', $max->member), false)
        ->assertDontSee(route('family.members.avatar.edit', $moritz), false);
});

it('hides pictures from other families', function () {
    $erika = parentUser();
    $this->actingAs($erika)->post(route('family.members.avatar.store', $erika->member), ['image' => UploadedFile::fake()->image('p.png', 50, 50)]);
    $member = $erika->member->refresh();

    $stranger = Member::factory()->withUser()->create()->user;
    $this->actingAs($stranger)->get($member->avatarUrl())->assertNotFound();
    $this->get(route('family.members.avatar.edit', $member))->assertNotFound();
    $this->getJson("/api/members/{$member->id}/avatar")->assertNotFound();
    $this->post(route('family.members.avatar.store', $member), ['image' => UploadedFile::fake()->image('p.png', 50, 50)])->assertNotFound();
    $this->delete(route('family.members.avatar.destroy', $member))->assertNotFound();
    expect(avatarFiles())->toHaveCount(1);
});

it('needs a signed-in user', function () {
    $member = Member::factory()->create();

    $this->get(route('family.members.avatar.show', $member))->assertRedirect(route('login'));
    $this->getJson("/api/members/{$member->id}/avatar")->assertUnauthorized();
});

it('rejects anything that is not a photo or too big', function (Closure $file) {
    $erika = parentUser();
    $this->actingAs($erika)->from('/family')->post(route('family.members.avatar.store', $erika->member), ['image' => $file()])
        ->assertRedirect('/family')->assertSessionHasErrors('image');
    expect(avatarFiles())->toBe([])->and($erika->member->refresh()->avatar_id)->toBeNull();
})->with([
    'nothing' => [fn () => null],
    'svg' => [fn () => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')],
    'html named jpg' => [fn () => UploadedFile::fake()->createWithContent('a.jpg', '<html><script>alert(1)</script></html>')],
    'too big' => [fn () => UploadedFile::fake()->image('a.jpg', 20, 20)->size(10241)],
]);

it('deletes the picture when the member leaves the family', function () {
    $erika = parentUser();
    $max = childUserOf($erika)->member;
    $this->actingAs($erika)->post(route('family.members.avatar.store', $max), ['image' => UploadedFile::fake()->image('p.png', 50, 50)]);
    expect(avatarFiles())->toHaveCount(1);

    $this->delete(route('family.members.destroy', $max))->assertRedirect();
    expect(avatarFiles())->toBe([]);
});

it('deletes the picture with the account but keeps the name', function () {
    $erika = parentUser();
    $max = childUserOf($erika);
    $member = $max->member;
    $this->actingAs($max)->post(route('family.members.avatar.store', $member), ['image' => UploadedFile::fake()->image('p.png', 50, 50)]);

    app(FamilyDataService::class)->deleteAccount($max->fresh(), 'max@example.com');

    expect(avatarFiles())->toBe([])
        ->and($member->refresh()->only(['name', 'avatar_id', 'user_id']))->toBe(['name' => 'Max', 'avatar_id' => null, 'user_id' => null]);
});

it('deletes all pictures with the family', function () {
    $erika = parentUser();
    $this->actingAs($erika)->post(route('family.members.avatar.store', $erika->member), ['image' => UploadedFile::fake()->image('p.png', 50, 50)]);

    // The last account takes the family with it.
    app(FamilyDataService::class)->deleteAccount($erika->fresh(), 'erika@example.com');

    expect(avatarFiles())->toBe([])->and(Member::withTrashed()->count())->toBe(0);
});
