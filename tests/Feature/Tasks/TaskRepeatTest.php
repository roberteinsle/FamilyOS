<?php

use App\Events\TaskAssigned;
use App\Models\Member;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;

/*
 * Repeating tasks: ticking one off creates the next one, taking the tick back removes it again.
 */

beforeEach(function () {
    $this->travelTo('2027-01-08 10:00:00');
    $this->erika = parentUser();
});

function nextOf(string $id): ?Task
{
    return Task::query()->where('repeated_from_id', $id)->first();
}

it('creates the next task with everything that belongs to it', function () {
    Event::fake([TaskAssigned::class]);
    $max = Member::factory()->child()->create(['family_id' => $this->erika->member->family_id, 'name' => 'Max']);

    $id = $this->actingAs($this->erika)->postJson('/api/tasks', [
        'title' => 'Change the sheets',
        'notes' => 'The blue ones',
        'due_on' => '2027-01-08',
        'repeat_days' => 14,
        'assignee_ids' => [$max->id],
        'pinned' => true,
        'subtasks' => [['title' => 'Wash'], ['title' => 'Dry']],
    ])->assertCreated()->assertJsonPath('data.repeat_days', 14)->json('data.id');
    Event::assertDispatchedTimes(TaskAssigned::class, 1);

    $subtask = Task::find($id)->subtasks->first();
    $this->putJson("/api/tasks/{$id}/subtasks/{$subtask->id}/done")->assertOk();
    $this->putJson("/api/tasks/{$id}/done")->assertOk()->assertJsonPath('data.id', $id);
    // Replayed from an offline queue: no second one.
    $this->putJson("/api/tasks/{$id}/done")->assertOk();

    expect(Task::query()->where('repeated_from_id', $id)->count())->toBe(1);
    $next = nextOf($id);
    expect($next->isDone())->toBeFalse()
        ->and($next->title)->toBe('Change the sheets')
        ->and($next->notes)->toBe('The blue ones')
        ->and($next->due_on->toDateString())->toBe('2027-01-22')
        ->and($next->repeat_days)->toBe(14)
        ->and($next->isPinned())->toBeTrue()
        ->and($next->created_by_id)->toBe($this->erika->member->id)
        ->and($next->assignees->modelKeys())->toBe([$max->id])
        ->and($next->subtasks->pluck('title')->all())->toBe(['Wash', 'Dry'])
        ->and($next->subtasks->filter->isDone())->toBeEmpty();
    Event::assertDispatchedTimes(TaskAssigned::class, 1);
});

it('finds the next date in the rhythm', function (?string $due, int $days, string $expected) {
    $task = new Task(['due_on' => $due, 'repeat_days' => $days]);

    expect($task->nextDueOn(today())->toDateString())->toBe($expected);
})->with([
    'on time' => ['2027-01-08', 7, '2027-01-15'],
    'early' => ['2027-01-10', 7, '2027-01-17'],
    'late, keeps the weekday' => ['2027-01-06', 7, '2027-01-13'],
    'exactly one interval late' => ['2027-01-01', 7, '2027-01-15'],
    'very late' => ['2026-11-01', 30, '2027-01-30'],
    'without a date' => [null, 30, '2027-02-07'],
    'daily' => ['2027-01-05', 1, '2027-01-09'],
]);

it('creates nothing for a task that does not repeat', function () {
    $task = Task::factory()->create(['family_id' => $this->erika->member->family_id]);

    $this->actingAs($this->erika)->putJson("/api/tasks/{$task->id}/done")->assertOk();

    expect(Task::count())->toBe(1);
});

it('takes the next task back when the tick was a mistake', function () {
    $task = Task::factory()->create(['family_id' => $this->erika->member->family_id, 'repeat_days' => 7]);
    $this->actingAs($this->erika)->putJson("/api/tasks/{$task->id}/done")->assertOk();
    $first = nextOf($task->id);

    $this->travel(5)->seconds();
    $this->deleteJson("/api/tasks/{$task->id}/done")->assertOk();
    expect($first->refresh()->trashed())->toBeTrue()->and(nextOf($task->id))->toBeNull();

    $this->putJson("/api/tasks/{$task->id}/done")->assertOk();
    expect(nextOf($task->id)->id)->not->toBe($first->id);
});

it('keeps a next task somebody already changed and never adds a second one', function () {
    $task = Task::factory()->create(['family_id' => $this->erika->member->family_id, 'repeat_days' => 7]);
    $this->actingAs($this->erika)->putJson("/api/tasks/{$task->id}/done")->assertOk();
    $next = nextOf($task->id);

    $this->travel(5)->seconds();
    $this->patchJson("/api/tasks/{$next->id}", ['notes' => 'Changed'])->assertOk();
    $this->deleteJson("/api/tasks/{$task->id}/done")->assertOk();
    $this->putJson("/api/tasks/{$task->id}/done")->assertOk();

    expect(Task::query()->where('repeated_from_id', $task->id)->pluck('id')->all())->toBe([$next->id]);
});

it('gives the next task its own copies of the photos', function () {
    Storage::fake('task-images');
    $task = Task::factory()->create(['family_id' => $this->erika->member->family_id, 'repeat_days' => 7]);
    $this->actingAs($this->erika)->post("/api/tasks/{$task->id}/images", ['image' => UploadedFile::fake()->image('a.jpg', 40, 30)])->assertCreated();

    $this->putJson("/api/tasks/{$task->id}/done")->assertOk();
    $next = nextOf($task->id);
    $copy = $next->images->sole();
    Storage::disk('task-images')->assertExists($copy->path);

    $this->deleteJson("/api/tasks/{$task->id}")->assertNoContent();
    Storage::disk('task-images')->assertExists($copy->path);
    $this->get("/api/tasks/{$next->id}/images/{$copy->id}")->assertOk();
});

it('ends with the open task and can be changed or stopped', function () {
    $task = Task::factory()->create(['family_id' => $this->erika->member->family_id, 'repeat_days' => 7]);
    $this->actingAs($this->erika)->patchJson("/api/tasks/{$task->id}", ['title' => 'Other'])->assertJsonPath('data.repeat_days', 7);
    $this->patchJson("/api/tasks/{$task->id}", ['repeat_days' => null])->assertJsonPath('data.repeat_days', null);
    $this->putJson("/api/tasks/{$task->id}/done")->assertOk();

    expect(Task::count())->toBe(1);
});

it('lets a child tick off but not change the repetition of someone else\'s task', function () {
    $child = User::factory()->create();
    Member::factory()->child()->withUser($child)->create(['family_id' => $this->erika->member->family_id]);
    $task = Task::factory()->create(['family_id' => $this->erika->member->family_id, 'created_by_id' => $this->erika->member->id, 'repeat_days' => 7]);

    $this->actingAs($child)->put("/tasks/{$task->id}/repeat", ['repeat' => '30'])->assertForbidden();
    $this->putJson("/api/tasks/{$task->id}/done")->assertOk();

    expect(nextOf($task->id)->created_by_id)->toBe($this->erika->member->id);
});

it('hides the repetition of other families', function () {
    $task = Task::factory()->create(['repeat_days' => 7]);

    $this->actingAs($this->erika)->put("/tasks/{$task->id}/repeat", ['repeat' => '30'])->assertNotFound();
});

it('refuses impossible intervals', function (mixed $days) {
    $this->actingAs($this->erika)->postJson('/api/tasks', ['title' => 'x', 'repeat_days' => $days])
        ->assertJsonValidationErrors('repeat_days');
})->with([0, -7, 366, 1.5, 'weekly', "' OR 1=1 --"]);

it('works with the plain form', function () {
    $this->actingAs($this->erika)->post('/tasks', ['title' => 'Preset', 'repeat' => '14', 'repeat_custom' => ''])->assertRedirect('/tasks');
    $this->post('/tasks', ['title' => 'Own', 'repeat' => 'custom', 'repeat_custom' => '10'])->assertRedirect('/tasks');
    $this->post('/tasks', ['title' => 'Once', 'repeat' => '', 'repeat_custom' => ''])->assertRedirect('/tasks');
    $this->post('/tasks', ['title' => 'Empty', 'repeat' => 'custom', 'repeat_custom' => ''])->assertSessionHasErrors('repeat_days');

    expect(Task::query()->orderBy('title')->pluck('repeat_days', 'title')->all())->toBe(['Once' => null, 'Own' => 10, 'Preset' => 14]);

    $task = Task::query()->where('title', 'Own')->sole();
    $this->put("/tasks/{$task->id}/repeat", ['repeat' => '30'])->assertRedirect('/tasks');
    expect($task->refresh()->repeat_days)->toBe(30);
    $this->put("/tasks/{$task->id}/repeat", ['repeat' => ''])->assertRedirect('/tasks');
    expect($task->refresh()->repeat_days)->toBeNull();
});

it('shows the weekday and the repetition behind the date', function (string $locale, int $days, string $date, string $repeat) {
    $this->erika->forceFill(['locale' => $locale])->save();
    Task::factory()->create(['family_id' => $this->erika->member->family_id, 'due_on' => '2027-01-08', 'repeat_days' => $days]);

    $this->actingAs($this->erika)->get('/tasks')->assertOk()->assertSeeTextInOrder([$date.',', $repeat]);
    $this->get('/')->assertOk()->assertSeeText("{$date}, {$repeat}");
})->with([
    ['de', 2, 'fällig Fr., 8. Jan 2027', 'alle 2 Tage'],
    ['de', 7, 'fällig Fr., 8. Jan 2027', 'jede Woche'],
    ['de', 14, 'fällig Fr., 8. Jan 2027', 'alle 2 Wochen'],
    ['en', 1, 'due Fri, Jan 8, 2027', 'every day'],
]);

it('says before deleting that the task will not come back', function () {
    Task::factory()->create(['family_id' => $this->erika->member->family_id, 'repeat_days' => 7]);

    $this->actingAs($this->erika)->get('/tasks')->assertOk()->assertSee('It will not come back.');
});
