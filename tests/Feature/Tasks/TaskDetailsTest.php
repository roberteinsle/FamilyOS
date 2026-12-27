<?php

use App\Events\TaskAssigned;
use App\Models\Member;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

/*
 * Richer tasks (#29): several assignees, note with links, subtasks and pinning,
 * through the API and the plain form.
 */

function memberOf(User $parent, string $name, bool $withAccount = true): Member
{
    $factory = Member::factory()->child();
    if ($withAccount) {
        $factory = $factory->withUser(User::factory()->create());
    }

    return $factory->create(['family_id' => $parent->member->family_id, 'name' => $name]);
}

it('assigns a task to several members and replaces the list on change', function () {
    $erika = parentUser();
    $max = memberOf($erika, 'Max');
    $moritz = memberOf($erika, 'Moritz');

    $id = $this->actingAs($erika)->postJson('/api/tasks', [
        'title' => 'Pack the swimming bags',
        'assignee_ids' => [$max->id, $moritz->id],
    ])->assertCreated()->json('data.id');

    expect(Task::find($id)->assignees->modelKeys())->toEqualCanonicalizing([$max->id, $moritz->id]);

    $this->actingAs($erika)->patchJson("/api/tasks/{$id}", ['assignee_ids' => [$moritz->id]])
        ->assertOk()->assertJsonPath('data.assignee_ids', [$moritz->id]);

    // Fields that are not sent stay as they are.
    $this->actingAs($erika)->patchJson("/api/tasks/{$id}", ['title' => 'Pack the bags'])
        ->assertOk()->assertJsonPath('data.assignee_ids', [$moritz->id]);
});

it('rejects duplicate or malformed assignee ids', function () {
    $erika = parentUser();

    $this->actingAs($erika)->postJson('/api/tasks', ['title' => 'x', 'assignee_ids' => ['nope']])
        ->assertJsonValidationErrors('assignee_ids.0');
    $this->actingAs($erika)->postJson('/api/tasks', ['title' => 'x', 'assignee_ids' => [$erika->member->id, $erika->member->id]])
        ->assertJsonValidationErrors('assignee_ids.0');
    $this->actingAs($erika)->postJson('/api/tasks', ['title' => 'x', 'assignee_ids' => "' OR 1=1 --"])
        ->assertJsonValidationErrors('assignee_ids');
});

it('still accepts a single assignee_id from older offline queues', function () {
    $erika = parentUser();
    $max = memberOf($erika, 'Max');

    $this->actingAs($erika)->postJson('/api/tasks', ['title' => 'Feed the cat', 'assignee_id' => $max->id])
        ->assertCreated()->assertJsonPath('data.assignee_ids', [$max->id]);
});

it('marks a task as changed for offline sync when only its assignees change', function () {
    $erika = parentUser();
    $max = memberOf($erika, 'Max');
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $erika->member->id]);
    $since = now()->toIso8601String();
    $this->travel(1)->minutes();

    $this->actingAs($erika)->patchJson("/api/tasks/{$task->id}", ['assignee_ids' => [$max->id]])->assertOk();

    $this->actingAs($erika)->getJson('/api/tasks?since='.urlencode($since))
        ->assertJsonPath('data.0.id', $task->id)
        ->assertJsonPath('data.0.assignee_ids', [$max->id]);
});

it('tells newly assigned members, but not the one who assigned', function () {
    Event::fake([TaskAssigned::class]);
    $erika = parentUser();
    $max = memberOf($erika, 'Max');
    $moritz = memberOf($erika, 'Moritz');

    $id = $this->actingAs($erika)->postJson('/api/tasks', ['title' => 'Pack', 'assignee_ids' => [$erika->member->id, $max->id]])->json('data.id');
    Event::assertDispatched(TaskAssigned::class, fn (TaskAssigned $e) => $e->members->modelKeys() === [$max->id] && $e->assignedBy->is($erika->member));

    // A change only announces the members that were added.
    $this->actingAs($erika)->patchJson("/api/tasks/{$id}", ['assignee_ids' => [$max->id, $moritz->id]])->assertOk();
    Event::assertDispatched(TaskAssigned::class, fn (TaskAssigned $e) => $e->members->modelKeys() === [$moritz->id]);

    // Nothing new, nothing to announce; a replayed create neither.
    $this->actingAs($erika)->patchJson("/api/tasks/{$id}", ['assignee_ids' => [$max->id, $moritz->id]])->assertOk();
    $this->actingAs($erika)->postJson('/api/tasks', ['id' => $id, 'title' => 'Pack', 'assignee_ids' => [$max->id]])->assertOk();
    Event::assertDispatchedTimes(TaskAssigned::class, 2);
});

it('creates a task with subtasks in one request and replays it without duplicates', function () {
    $erika = parentUser();
    $payload = [
        'id' => (string) Str::uuid(),
        'title' => 'Pack the swimming bags',
        'subtasks' => [
            ['id' => (string) Str::uuid(), 'title' => ' Towel '],
            ['title' => 'Swimsuit'],
        ],
    ];

    $this->actingAs($erika)->postJson('/api/tasks', $payload)->assertCreated()
        ->assertJsonPath('data.subtasks.0.title', 'Towel')
        ->assertJsonPath('data.subtasks.0.id', $payload['subtasks'][0]['id'])
        ->assertJsonPath('data.subtasks.1.title', 'Swimsuit');
    $this->actingAs($erika)->postJson('/api/tasks', $payload)->assertOk();

    expect(Subtask::count())->toBe(2);
});

it('validates subtasks', function () {
    $erika = parentUser();

    $this->actingAs($erika)->postJson('/api/tasks', ['title' => 'x', 'subtasks' => [['title' => str_repeat('x', 201)], ['title' => ''], ['id' => 'nope', 'title' => 'a']]])
        ->assertJsonValidationErrors(['subtasks.0.title', 'subtasks.1.title', 'subtasks.2.id']);
    $this->actingAs($erika)->postJson('/api/tasks', ['title' => 'x', 'subtasks' => array_fill(0, 51, ['title' => 'a'])])
        ->assertJsonValidationErrors('subtasks');
    $task = Task::factory()->create(['family_id' => $erika->member->family_id]);
    $this->actingAs($erika)->patchJson("/api/tasks/{$task->id}", ['subtasks' => [['title' => 'a']]])
        ->assertJsonValidationErrors('subtasks');
});

it('lets every member tick subtasks off, once, and touches the task', function () {
    $erika = parentUser();
    $max = memberOf($erika, 'Max');
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $erika->member->id]);
    $subtask = Subtask::factory()->create(['task_id' => $task->id]);
    $before = $task->updated_at;
    $this->travel(1)->minutes();

    $this->actingAs($max->user)->putJson("/api/tasks/{$task->id}/subtasks/{$subtask->id}/done")
        ->assertOk()->assertJsonPath('data.completed_by_id', $max->id);
    $completedAt = $subtask->fresh()->completed_at;
    $this->travel(1)->minutes();
    $this->actingAs($max->user)->putJson("/api/tasks/{$task->id}/subtasks/{$subtask->id}/done")->assertOk();

    expect($subtask->fresh()->completed_at->equalTo($completedAt))->toBeTrue()
        ->and($task->fresh()->updated_at->greaterThan($before))->toBeTrue();

    $this->actingAs($max->user)->deleteJson("/api/tasks/{$task->id}/subtasks/{$subtask->id}/done")
        ->assertOk()->assertJsonPath('data.completed_at', null);
});

it('lets only the creator and parents add, rename and delete subtasks', function () {
    $erika = parentUser();
    $max = memberOf($erika, 'Max');
    $moritz = memberOf($erika, 'Moritz');
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $max->id]);
    $id = (string) Str::uuid();

    $this->actingAs($moritz->user)->postJson("/api/tasks/{$task->id}/subtasks", ['title' => 'Goggles'])->assertForbidden();

    $this->actingAs($max->user)->postJson("/api/tasks/{$task->id}/subtasks", ['id' => $id, 'title' => 'Goggles'])->assertCreated();
    $this->actingAs($max->user)->postJson("/api/tasks/{$task->id}/subtasks", ['id' => $id, 'title' => 'Goggles'])->assertOk();
    expect($task->subtasks()->count())->toBe(1);

    $this->actingAs($moritz->user)->patchJson("/api/tasks/{$task->id}/subtasks/{$id}", ['title' => 'x'])->assertForbidden();
    $this->actingAs($erika)->patchJson("/api/tasks/{$task->id}/subtasks/{$id}", ['title' => 'Swim goggles'])
        ->assertOk()->assertJsonPath('data.title', 'Swim goggles');

    $this->actingAs($moritz->user)->deleteJson("/api/tasks/{$task->id}/subtasks/{$id}")->assertForbidden();
    $this->actingAs($max->user)->deleteJson("/api/tasks/{$task->id}/subtasks/{$id}")->assertNoContent();
    $this->actingAs($erika)->getJson('/api/tasks')->assertJsonCount(0, 'data.0.subtasks');
});

it('hides subtasks of other families and of other tasks', function () {
    $erika = parentUser();
    $own = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $erika->member->id]);
    $foreign = Subtask::factory()->create();
    $otherTaskSubtask = Subtask::factory()->create(['task_id' => Task::factory()->create(['family_id' => $erika->member->family_id])->id]);

    $this->actingAs($erika)->putJson("/api/tasks/{$foreign->task_id}/subtasks/{$foreign->id}/done")->assertNotFound();
    $this->actingAs($erika)->putJson("/api/tasks/{$own->id}/subtasks/{$otherTaskSubtask->id}/done")->assertNotFound();
    $this->actingAs($erika)->deleteJson("/api/tasks/{$own->id}/subtasks/{$foreign->id}")->assertNotFound();
    $this->actingAs($erika)->postJson("/api/tasks/{$own->id}/subtasks", ['id' => $foreign->id, 'title' => 'Mine'])
        ->assertJsonValidationErrors('id');
    $this->actingAs($erika)->putJson("/api/tasks/{$own->id}/subtasks/1' OR '1'='1/done")->assertNotFound();

    expect($foreign->fresh()->completed_at)->toBeNull();
});

it('pins and unpins a task', function () {
    $erika = parentUser();
    $max = memberOf($erika, 'Max');
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $erika->member->id]);

    $this->actingAs($max->user)->patchJson("/api/tasks/{$task->id}", ['pinned' => true])->assertForbidden();
    $this->actingAs($erika)->patchJson("/api/tasks/{$task->id}", ['pinned' => true])->assertOk();
    $pinnedAt = $task->fresh()->pinned_at;
    expect($pinnedAt)->not->toBeNull();

    // Pinning again keeps the original time (order of pins).
    $this->travel(1)->minutes();
    $this->actingAs($erika)->patchJson("/api/tasks/{$task->id}", ['pinned' => true])->assertOk();
    expect($task->fresh()->pinned_at->equalTo($pinnedAt))->toBeTrue();

    $this->actingAs($erika)->patchJson("/api/tasks/{$task->id}", ['pinned' => false])->assertJsonPath('data.pinned_at', null);
});

it('lists pinned tasks first on the task page and the home card', function () {
    $erika = parentUser();
    $family = $erika->member->family_id;
    Task::factory()->create(['family_id' => $family, 'title' => 'Due soon', 'due_on' => now()->toDateString()]);
    Task::factory()->create(['family_id' => $family, 'title' => 'Pinned one', 'pinned_at' => now()]);

    $this->actingAs($erika)->get('/tasks')->assertSeeInOrder(['Pinned one', 'Due soon']);
    $this->actingAs($erika)->get('/')->assertSeeInOrder(['Pinned one', 'Due soon']);
});

it('works without JavaScript: several members, note, subtasks, pin', function () {
    $erika = parentUser();
    $max = memberOf($erika, 'Max');
    $moritz = memberOf($erika, 'Moritz');

    $this->actingAs($erika)->post('/tasks', [
        'title' => 'Pack the swimming bags',
        'due_on' => '2026-12-13',
        'assignee_ids' => [$max->id, $moritz->id],
        'notes' => 'Timetable: https://example.com/pool',
        'subtasks_text' => "Towel\r\n\r\n  Swimsuit \nGoggles",
        'pinned' => '1',
    ])->assertRedirect(route('tasks.index'));

    $task = Task::where('title', 'Pack the swimming bags')->firstOrFail();
    expect($task->assignees->pluck('name')->all())->toBe(['Max', 'Moritz'])
        ->and($task->subtasks->pluck('title')->all())->toBe(['Towel', 'Swimsuit', 'Goggles'])
        ->and($task->isPinned())->toBeTrue()
        ->and($task->notes)->toBe('Timetable: https://example.com/pool');

    $this->actingAs($erika)->get('/tasks')->assertOk()
        ->assertSee('for Max, Moritz')
        ->assertSee('0 of 3 steps')
        ->assertSee('<a href="https://example.com/pool" class="text-link break-all" target="_blank" rel="noopener noreferrer nofollow">', false);

    $subtask = $task->subtasks->first();
    $this->actingAs($max->user)->put("/tasks/{$task->id}/subtasks/{$subtask->id}/done")->assertRedirect(route('tasks.index'));
    expect($subtask->fresh()->isDone())->toBeTrue();
    $this->actingAs($max->user)->delete("/tasks/{$task->id}/subtasks/{$subtask->id}/done")->assertRedirect(route('tasks.index'));
    expect($subtask->fresh()->isDone())->toBeFalse();

    $this->actingAs($erika)->delete("/tasks/{$task->id}/pin")->assertRedirect(route('tasks.index'));
    expect($task->fresh()->isPinned())->toBeFalse();
    $this->actingAs($max->user)->put("/tasks/{$task->id}/pin")->assertForbidden();
});

it('shows "for you" to assigned members', function () {
    $erika = parentUser();
    $max = memberOf($erika, 'Max');
    $task = Task::factory()->create(['family_id' => $erika->member->family_id]);
    $task->assignees()->attach([$erika->member->id, $max->id]);

    $this->actingAs($erika)->get('/tasks')->assertSee('for you and Max');
    $this->actingAs($max->user)->get('/tasks')->assertSee('for you and Erika');
});

it('escapes notes and only links http(s) URLs', function () {
    $erika = parentUser();
    Task::factory()->create([
        'family_id' => $erika->member->family_id,
        'notes' => '<script>alert(1)</script> javascript:alert(1) https://example.com/a?b=1&c="><img src=x onerror=alert(1)>.',
    ]);

    $this->actingAs($erika)->get('/tasks')
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<img src=x', false)
        ->assertDontSee('href="javascript', false)
        ->assertSee('href="https://example.com/a?b=1&amp;c="', false);
});
