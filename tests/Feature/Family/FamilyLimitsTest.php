<?php

use App\Models\Member;
use App\Models\Task;

it('stops adding members at the family limit', function () {
    config(['familyos.limits.members' => 3]);
    $erika = parentUser();
    Member::factory()->child()->create(['family_id' => $erika->member->family_id]);

    $this->actingAs($erika)->postJson('/api/members', ['name' => 'Max', 'role' => 'child'])->assertCreated();
    $this->actingAs($erika)->postJson('/api/members', ['name' => 'Paul', 'role' => 'child'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name' => 'at most 3 members']);
    $this->actingAs($erika)->post('/family/members', ['name' => 'Paul', 'role' => 'child'])->assertSessionHasErrors('name');

    expect(Member::where('family_id', $erika->member->family_id)->count())->toBe(3);
});

it('stops creating tasks at the open task limit, but not replays or other families', function () {
    config(['familyos.limits.open_tasks' => 2]);
    $erika = parentUser();
    $family = $erika->member->family_id;
    $first = Task::factory()->create(['family_id' => $family, 'created_by_id' => $erika->member->id]);
    Task::factory()->create(['family_id' => $family]);
    Task::factory()->create(['family_id' => $family, 'completed_at' => now()]);

    $this->actingAs($erika)->postJson('/api/tasks', ['title' => 'One more'])
        ->assertUnprocessable()->assertJsonValidationErrors('title');

    // An offline replay of an existing task still answers.
    $this->actingAs($erika)->postJson('/api/tasks', ['id' => $first->id, 'title' => $first->title])->assertOk();

    $first->forceFill(['completed_at' => now()])->save();
    $this->actingAs($erika)->postJson('/api/tasks', ['title' => 'Now it fits'])->assertCreated();

    $other = Member::factory()->withUser()->create();
    $this->actingAs($other->user)->postJson('/api/tasks', ['title' => 'Other family'])->assertCreated();
});

it('has no limit when set to 0', function () {
    config(['familyos.limits.members' => 0]);
    $erika = parentUser();
    Member::factory()->count(15)->child()->create(['family_id' => $erika->member->family_id]);

    $this->actingAs($erika)->postJson('/api/members', ['name' => 'Max', 'role' => 'child'])->assertCreated();
});

it('tells clients the limits', function () {
    config(['familyos.limits.members' => 12, 'familyos.limits.open_tasks' => 0]);

    $this->getJson('/api/instance')->assertJsonPath('data.limits.members', 12)->assertJsonPath('data.limits.open_tasks', null);
});
