<?php

use App\Models\Task;

it('counts open and overdue tasks of the own family on the home page card', function () {
    $erika = parentUser();
    $family = $erika->member->family_id;
    Task::factory()->create(['family_id' => $family, 'title' => 'Return the books', 'due_on' => today()->subDay()]);
    Task::factory()->create(['family_id' => $family, 'title' => 'Feed the cat', 'due_on' => today()]);
    Task::factory()->create(['family_id' => $family, 'title' => 'Tidy your room']);
    Task::factory()->done()->create(['family_id' => $family, 'title' => 'Take out the trash', 'due_on' => today()->subDay()]);
    Task::factory()->create(['title' => 'Other family', 'due_on' => today()->subDay()]);

    $this->actingAs($erika)->get('/')
        ->assertOk()
        ->assertSee('data-open="3" data-overdue="1"', false)
        ->assertSee('overdue since')
        ->assertDontSee('Take out the trash')
        ->assertDontSee('Other family');
});

it('counts all open tasks, not only the listed ones', function () {
    $erika = parentUser();
    Task::factory()->count(7)->create(['family_id' => $erika->member->family_id, 'due_on' => today()->subDay()]);

    $this->actingAs($erika)->get('/')->assertOk()->assertSee('data-open="7" data-overdue="7"', false);
});

it('ticks a task off on the home page without JavaScript and stays there', function () {
    $erika = parentUser();
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'title' => 'Feed the cat']);

    $this->actingAs($erika)->get('/')
        ->assertSee(route('tasks.complete', $task), false)
        ->assertSee('Mark as done: Feed the cat');

    $this->actingAs($erika)->put("/tasks/{$task->id}/done", ['from' => 'home'])->assertRedirect(route('home'));
    expect($task->fresh()->isDone())->toBeTrue();

    $this->actingAs($erika)->delete("/tasks/{$task->id}/done", ['from' => 'home'])->assertRedirect(route('home'));
    expect($task->fresh()->isDone())->toBeFalse();
});

it('never redirects to an address from the form', function () {
    $erika = parentUser();
    $task = Task::factory()->create(['family_id' => $erika->member->family_id]);

    $this->actingAs($erika)->put("/tasks/{$task->id}/done", ['from' => 'https://example.com'])
        ->assertRedirect(route('tasks.index'));
});
