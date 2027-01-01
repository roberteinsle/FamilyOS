<?php

use App\Models\Recipe;
use App\Models\Task;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('can show on the task page and the home page what the server did not take', function (string $page) {
    $this->actingAs(parentUser())->get($page)
        ->assertOk()
        ->assertSee('data-sync-waiting', false)
        ->assertSee('data-sync-error', false)
        ->assertSee('data-sync-upload', false)
        ->assertSee('id="toast-template"', false);
})->with(['/tasks', '/']);

it('shows a label above every field of the task page', function () {
    $this->actingAs(parentUser())->get('/tasks')
        ->assertSee('<label for="task-title" class="field-label">', false)
        ->assertSee('<label for="task-search" class="field-label">', false)
        ->assertSee('<label for="task-assignee" class="field-label">', false)
        ->assertSee('<label for="task-sort" class="field-label">', false);
});

it('names the subtask or photo in the error, not the technical field', function () {
    Storage::fake('task-images');
    $erika = parentUser();
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $erika->member->id]);

    $this->actingAs($erika)->postJson('/api/tasks', ['title' => 'Pack the bags', 'subtasks' => [['title' => str_repeat('a', 201)]]])
        ->assertUnprocessable()
        ->assertJsonPath('errors', fn (array $errors) => str_contains($errors['subtasks.0.title'][0], 'The subtask field'));

    $this->actingAs($erika)->postJson("/api/tasks/{$task->id}/images", ['image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
        ->assertUnprocessable()
        ->assertJsonPath('errors.image.0', fn (string $message) => str_contains($message, 'The photo field'));
});

it('confirms saving and deleting a recipe', function () {
    $erika = parentUser();

    $this->actingAs($erika)->followingRedirects()
        ->post('/recipes', ['title' => 'Potato soup', 'category' => 'main', 'portions' => 4])
        ->assertOk()->assertSee('Recipe saved.');

    $this->actingAs($erika)->followingRedirects()
        ->delete('/recipes/'.Recipe::query()->sole()->id)
        ->assertOk()->assertSee('Recipe deleted.');
});
