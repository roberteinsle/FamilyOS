<?php

use App\Models\Member;
use App\Models\Task;
use App\Models\User;

it('shows open and recently done tasks on the task page', function () {
    $erika = parentUser();
    $family = $erika->member->family_id;
    Task::factory()->create(['family_id' => $family, 'title' => 'Feed the cat']);
    Task::factory()->done()->create(['family_id' => $family, 'title' => 'Take out the trash']);
    Task::factory()->create(['family_id' => $family, 'title' => 'Long ago', 'completed_at' => now()->subDays(30)]);
    Task::factory()->create(['title' => 'Other family']);

    $this->actingAs($erika)->get('/tasks')
        ->assertOk()
        ->assertSee('Feed the cat')
        ->assertSee('Take out the trash')
        ->assertDontSee('Long ago')
        ->assertDontSee('Other family')
        ->assertSee('manifest.webmanifest', false);
});

it('works without JavaScript: create, tick off, reopen and delete', function () {
    $erika = parentUser();

    $this->actingAs($erika)->post('/tasks', ['title' => 'Water the plants', 'due_on' => '', 'notes' => '', 'subtasks_text' => ''])
        ->assertRedirect(route('tasks.index'));
    $task = Task::where('title', 'Water the plants')->firstOrFail();
    expect($task->assignees)->toBeEmpty()->and($task->due_on)->toBeNull()->and($task->subtasks)->toBeEmpty();

    $this->actingAs($erika)->put("/tasks/{$task->id}/done")->assertRedirect(route('tasks.index'));
    expect($task->fresh()->isDone())->toBeTrue();

    $this->actingAs($erika)->delete("/tasks/{$task->id}/done")->assertRedirect(route('tasks.index'));
    expect($task->fresh()->isDone())->toBeFalse();

    $this->actingAs($erika)->delete("/tasks/{$task->id}")->assertRedirect(route('tasks.index'));
    expect(Task::find($task->id))->toBeNull();
});

it('escapes task titles', function () {
    $erika = parentUser();
    Task::factory()->create(['family_id' => $erika->member->family_id, 'title' => '<script>alert(1)</script>']);

    $this->actingAs($erika)->get('/tasks')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
});

it('shows the delete button only to the creator and parents', function () {
    $erika = parentUser();
    $max = User::factory()->create();
    Member::factory()->child()->withUser($max)->create(['family_id' => $erika->member->family_id]);
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $erika->member->id]);

    $this->actingAs($max)->get('/tasks')->assertDontSee(route('tasks.destroy', $task).'"', false);
    $this->actingAs($erika)->get('/tasks')->assertSee(route('tasks.destroy', $task).'"', false);
});

it('serves the PWA files', function () {
    expect(file_exists(public_path('sw.js')))->toBeTrue()
        ->and(json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true)['start_url'])->toBe('/');
});

it('sends a user without a family to the family page', function () {
    $this->actingAs(User::factory()->create())->get('/tasks')->assertRedirect(route('family.create'));
});

it('asks before deleting a task or a photo', function () {
    $erika = parentUser();
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'title' => 'Feed "Minka"']);

    $this->actingAs($erika)->get('/tasks')
        ->assertSee('id="confirm-dialog"', false)
        ->assertSee('data-confirm-title="Delete task?"', false)
        ->assertSee('data-confirm-text="&quot;Feed &quot;Minka&quot;&quot; will be deleted for the whole family."', false)
        ->assertSee('data-confirm-action="Delete task"', false);

    $task->subtasks()->forceCreate(['task_id' => $task->id, 'title' => 'Buy food', 'position' => 1]);

    $this->actingAs($erika)->get('/tasks')->assertSee('including its photos and subtasks.', false);
});
