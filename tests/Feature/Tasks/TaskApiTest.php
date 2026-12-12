<?php

use App\Events\TaskCompleted;
use App\Models\Member;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

/** A child with an account in the given parent's family. */
function childOf(User $parent, string $name = 'Max'): User
{
    $child = User::factory()->create();
    Member::factory()->child()->withUser($child)->create(['family_id' => $parent->member->family_id, 'name' => $name]);

    return $child;
}

it('creates a task with a client UUID and assigns it', function () {
    $erika = parentUser();
    $max = childOf($erika);
    $id = (string) Str::uuid();

    $this->actingAs($erika)->postJson('/api/tasks', [
        'id' => $id,
        'title' => '  Empty the dishwasher ',
        'assignee_ids' => [$max->member->id],
        'due_on' => '2026-12-05',
    ])->assertCreated()
        ->assertJsonPath('data.id', $id)
        ->assertJsonPath('data.title', 'Empty the dishwasher')
        ->assertJsonPath('data.assignee_ids', [$max->member->id])
        ->assertJsonPath('data.created_by_id', $erika->member->id)
        ->assertJsonPath('data.due_on', '2026-12-05');

    expect(Task::find($id)->family_id)->toBe($erika->member->family_id);
});

it('answers a replayed create with the same task instead of a duplicate', function () {
    $erika = parentUser();
    $payload = ['id' => (string) Str::uuid(), 'title' => 'Feed the cat'];

    $this->actingAs($erika)->postJson('/api/tasks', $payload)->assertCreated();
    $this->actingAs($erika)->postJson('/api/tasks', $payload)->assertOk()->assertJsonPath('data.id', $payload['id']);

    expect(Task::count())->toBe(1);
});

it('does not let anyone take over a UUID of another family', function () {
    $erika = parentUser();
    $foreign = Task::factory()->create();

    $this->actingAs($erika)->postJson('/api/tasks', ['id' => $foreign->id, 'title' => 'Mine now'])
        ->assertUnprocessable()->assertJsonValidationErrors('id');
    expect($foreign->fresh()->title)->not->toBe('Mine now');
});

it('validates task input', function () {
    $erika = parentUser();

    $this->actingAs($erika)->postJson('/api/tasks', [
        'id' => 'not-a-uuid',
        'title' => str_repeat('x', 201),
        'due_on' => '05.12.2026',
        'notes' => str_repeat('x', 2001),
    ])->assertUnprocessable()->assertJsonValidationErrors(['id', 'title', 'due_on', 'notes']);

    $this->actingAs($erika)->postJson('/api/tasks', ['title' => '   '])->assertJsonValidationErrors('title');
});

it('only assigns tasks to members of the own family', function () {
    $erika = parentUser();
    $stranger = Member::factory()->create();

    $this->actingAs($erika)->postJson('/api/tasks', ['title' => 'Mow the lawn', 'assignee_ids' => [$erika->member->id, $stranger->id]])
        ->assertUnprocessable()->assertJsonValidationErrors('assignee_ids');
    expect(Task::count())->toBe(0);
});

it('lists only the own family\'s tasks', function () {
    $erika = parentUser();
    Task::factory()->create(['family_id' => $erika->member->family_id, 'title' => 'Ours']);
    Task::factory()->create(['title' => 'Theirs']);

    $this->actingAs($erika)->getJson('/api/tasks')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Ours');
});

it('syncs changes and deletions since a point in time', function () {
    $erika = parentUser();
    $old = Task::factory()->create(['family_id' => $erika->member->family_id]);
    $deleted = Task::factory()->create(['family_id' => $erika->member->family_id]);
    $since = now()->toIso8601String();
    $this->travel(1)->minutes();
    $deleted->delete();
    $new = Task::factory()->create(['family_id' => $erika->member->family_id]);

    $response = $this->actingAs($erika)->getJson('/api/tasks?since='.urlencode($since))->assertOk();
    $ids = collect($response->json('data'))->pluck('id');

    expect($ids)->toContain($new->id, $deleted->id)->not->toContain($old->id);
    expect(collect($response->json('data'))->firstWhere('id', $deleted->id)['deleted_at'])->not->toBeNull();
    expect($response->json('meta.server_time'))->not->toBeNull();
});

it('lets every family member tick a task off, once', function () {
    Event::fake([TaskCompleted::class]);
    $erika = parentUser();
    $max = childOf($erika);
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $erika->member->id]);

    $this->actingAs($max)->putJson("/api/tasks/{$task->id}/done")
        ->assertOk()->assertJsonPath('data.completed_by_id', $max->member->id);
    $completedAt = $task->fresh()->completed_at;

    // A replay from the offline queue changes nothing and notifies nobody again.
    $this->travel(5)->minutes();
    $this->actingAs($max)->putJson("/api/tasks/{$task->id}/done")->assertOk();

    expect($task->fresh()->completed_at->equalTo($completedAt))->toBeTrue();
    Event::assertDispatchedTimes(TaskCompleted::class, 1);
    Event::assertDispatched(TaskCompleted::class, fn (TaskCompleted $e) => $e->task->is($task) && $e->completedBy->is($max->member));
});

it('does not notify the creator about their own ticks', function () {
    Event::fake([TaskCompleted::class]);
    $erika = parentUser();
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $erika->member->id]);

    $this->actingAs($erika)->putJson("/api/tasks/{$task->id}/done")->assertOk();

    Event::assertNotDispatched(TaskCompleted::class);
});

it('reopens a done task', function () {
    $erika = parentUser();
    $task = Task::factory()->done()->create(['family_id' => $erika->member->family_id]);

    $this->actingAs($erika)->deleteJson("/api/tasks/{$task->id}/done")
        ->assertOk()->assertJsonPath('data.completed_at', null);
    $this->actingAs($erika)->deleteJson("/api/tasks/{$task->id}/done")->assertOk();
});

it('lets the creator and parents change or delete a task, but not other children', function () {
    $erika = parentUser();
    $max = childOf($erika, 'Max');
    $moritz = childOf($erika, 'Moritz');
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $max->member->id]);

    $this->actingAs($moritz)->patchJson("/api/tasks/{$task->id}", ['title' => 'Hacked'])->assertForbidden();
    $this->actingAs($moritz)->deleteJson("/api/tasks/{$task->id}")->assertForbidden();

    $this->actingAs($max)->patchJson("/api/tasks/{$task->id}", ['title' => 'Tidy my room', 'assignee_ids' => []])
        ->assertOk()->assertJsonPath('data.title', 'Tidy my room');
    $this->actingAs($erika)->patchJson("/api/tasks/{$task->id}", ['assignee_ids' => [$moritz->member->id]])
        ->assertOk()->assertJsonPath('data.assignee_ids', [$moritz->member->id]);

    $this->actingAs($erika)->deleteJson("/api/tasks/{$task->id}")->assertNoContent();
    expect(Task::withTrashed()->find($task->id)->trashed())->toBeTrue();
});

it('hides tasks of other families', function () {
    $erika = parentUser();
    $foreign = Task::factory()->create();

    $this->actingAs($erika)->putJson("/api/tasks/{$foreign->id}/done")->assertNotFound();
    $this->actingAs($erika)->patchJson("/api/tasks/{$foreign->id}", ['title' => 'x'])->assertNotFound();
    $this->actingAs($erika)->deleteJson("/api/tasks/{$foreign->id}")->assertNotFound();
    expect($foreign->fresh()->completed_at)->toBeNull();
});

it('answers malformed task ids with 404, not a database error', function () {
    $this->actingAs(parentUser())->putJson("/api/tasks/1' OR '1'='1/done")->assertNotFound();
    $this->actingAs(User::factory()->create())->deleteJson('/api/tasks/123')->assertNotFound();
});

it('requires a signed-in user with a family', function () {
    $this->getJson('/api/tasks')->assertUnauthorized();
    $this->actingAs(User::factory()->create())->getJson('/api/tasks')->assertForbidden();
    $this->actingAs(User::factory()->create())->postJson('/api/tasks', ['title' => 'x'])->assertForbidden();
});
