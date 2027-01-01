<?php

use App\Models\Subtask;
use App\Models\Task;
use Illuminate\Testing\TestResponse;

/** Titles in the order the API returned them. */
function apiTitles(TestResponse $response): array
{
    return collect($response->assertOk()->json('data'))->pluck('title')->all();
}

describe('API', function () {
    it('searches title, note and subtasks, case-insensitively', function () {
        $erika = parentUser();
        $family = $erika->member->family_id;
        Task::factory()->create(['family_id' => $family, 'title' => 'Buy Milk']);
        Task::factory()->create(['family_id' => $family, 'title' => 'Shopping', 'notes' => 'oat milk please']);
        $bags = Task::factory()->create(['family_id' => $family, 'title' => 'Pack bags']);
        Subtask::factory()->create(['task_id' => $bags->id, 'title' => 'Milk bottle']);
        Task::factory()->create(['family_id' => $family, 'title' => 'Feed the cat']);
        Task::factory()->create(['title' => 'Milk of another family']);

        $titles = apiTitles($this->actingAs($erika)->getJson('/api/tasks?q=MILK'));

        expect($titles)->toEqualCanonicalizing(['Buy Milk', 'Shopping', 'Pack bags']);
    });

    it('treats % and _ in the search as plain characters', function () {
        $erika = parentUser();
        $family = $erika->member->family_id;
        Task::factory()->create(['family_id' => $family, 'title' => '100% done']);
        Task::factory()->create(['family_id' => $family, 'title' => 'Feed the cat']);

        expect(apiTitles($this->actingAs($erika)->getJson('/api/tasks?q='.urlencode('%'))))->toBe(['100% done'])
            ->and(apiTitles($this->actingAs($erika)->getJson('/api/tasks?q=_')))->toBe([]);
    });

    it('does not let SQL in the search do anything', function (string $payload) {
        $erika = parentUser();
        Task::factory()->create(['family_id' => $erika->member->family_id, 'title' => 'Feed the cat']);
        Task::factory()->create(['title' => 'Other family']);

        $response = $this->actingAs($erika)->getJson('/api/tasks?q='.urlencode($payload));

        expect(apiTitles($response))->toBe([]);
        expect(Task::count())->toBe(2);
    })->with(["' OR '1'='1", "' OR 1=1 --", "'; DROP TABLE tasks; --", '1\' UNION SELECT NULL--']);

    it('filters by member, including tasks for everyone', function () {
        $erika = parentUser();
        $max = memberOf($erika, 'Max');
        $family = $erika->member->family_id;
        Task::factory()->create(['family_id' => $family, 'title' => 'For Max'])->assignees()->attach($max->id);
        Task::factory()->create(['family_id' => $family, 'title' => 'For Erika'])->assignees()->attach($erika->member->id);
        Task::factory()->create(['family_id' => $family, 'title' => 'For everyone']);

        expect(apiTitles($this->actingAs($erika)->getJson("/api/tasks?assignee={$max->id}")))->toEqualCanonicalizing(['For Max', 'For everyone'])
            ->and(apiTitles($this->actingAs($erika)->getJson('/api/tasks?assignee=everyone')))->toBe(['For everyone']);
    });

    it('filters by status', function () {
        $erika = parentUser();
        $family = $erika->member->family_id;
        Task::factory()->create(['family_id' => $family, 'title' => 'Open']);
        Task::factory()->done()->create(['family_id' => $family, 'title' => 'Done']);

        expect(apiTitles($this->actingAs($erika)->getJson('/api/tasks?status=open')))->toBe(['Open'])
            ->and(apiTitles($this->actingAs($erika)->getJson('/api/tasks?status=done')))->toBe(['Done'])
            ->and(apiTitles($this->actingAs($erika)->getJson('/api/tasks')))->toHaveCount(2);
    });

    it('sorts', function () {
        $erika = parentUser();
        $family = $erika->member->family_id;
        Task::factory()->create(['family_id' => $family, 'title' => 'banana', 'created_at' => now()->subDays(3), 'due_on' => now()->addDays(5)]);
        Task::factory()->create(['family_id' => $family, 'title' => 'Apple', 'created_at' => now()->subDays(2)]);
        Task::factory()->create(['family_id' => $family, 'title' => 'cherry', 'created_at' => now()->subDay(), 'due_on' => now()->addDay()]);
        Task::factory()->create(['family_id' => $family, 'title' => 'date', 'created_at' => now(), 'pinned_at' => now()]);

        $titles = fn (string $sort) => apiTitles($this->actingAs($erika)->getJson("/api/tasks?sort={$sort}"));

        expect(apiTitles($this->actingAs($erika)->getJson('/api/tasks')))->toBe(['banana', 'Apple', 'cherry', 'date'])
            ->and($titles('oldest'))->toBe(['banana', 'Apple', 'cherry', 'date'])
            ->and($titles('newest'))->toBe(['date', 'cherry', 'Apple', 'banana'])
            ->and($titles('title'))->toBe(['Apple', 'banana', 'cherry', 'date'])
            ->and($titles('due'))->toBe(['cherry', 'banana', 'Apple', 'date'])
            ->and($titles('due_latest'))->toBe(['banana', 'cherry', 'Apple', 'date'])
            ->and($titles('smart'))->toBe(['date', 'cherry', 'banana', 'Apple']);
    });

    it('rejects unknown filter values', function (string $query) {
        $erika = parentUser();

        $this->actingAs($erika)->getJson("/api/tasks?{$query}")->assertUnprocessable();
    })->with(['sort=created_at', 'sort=title;drop', 'status=deleted', 'assignee=1', 'q='.str_repeat('a', 101)]);

    it('combines filters with offline sync', function () {
        $erika = parentUser();
        $family = $erika->member->family_id;
        Task::factory()->create(['family_id' => $family, 'title' => 'Old milk', 'updated_at' => now()->subDays(2)]);
        Task::factory()->create(['family_id' => $family, 'title' => 'New milk']);
        Task::factory()->create(['family_id' => $family, 'title' => 'New bread']);

        $since = urlencode(now()->subDay()->toIso8601String());

        expect(apiTitles($this->actingAs($erika)->getJson("/api/tasks?since={$since}&q=milk")))->toBe(['New milk']);
    });
});

describe('task page', function () {
    it('shows a + button next to the title and keeps the form closed', function () {
        $erika = parentUser();

        $this->actingAs($erika)->get('/tasks')
            ->assertOk()
            ->assertSee('data-open-new-task', false)
            ->assertSee(route('tasks.index', ['new' => 1]), false)
            ->assertSee('<dialog id="new-task" class="sheet" aria-labelledby="new-task-title" >', false);
    });

    it('opens the form without JavaScript after + and after a failed submit', function () {
        $erika = parentUser();

        $this->actingAs($erika)->get('/tasks?new=1')->assertSee('aria-labelledby="new-task-title"  open', false);

        $this->actingAs($erika)->from('/tasks')->followingRedirects()->post('/tasks', ['title' => ''])
            ->assertSee('aria-labelledby="new-task-title"  open', false);
    });

    it('folds the done tasks away and shows their number', function () {
        $erika = parentUser();
        $family = $erika->member->family_id;
        Task::factory()->done()->count(2)->create(['family_id' => $family]);

        $this->actingAs($erika)->get('/tasks')
            ->assertSee('<details id="done-section" class="card fold">', false)
            ->assertSee('<span data-done-count>2</span>', false);
    });

    it('shows avatars of the assignees on open tasks', function () {
        $erika = parentUser();
        $max = memberOf($erika, 'Max');
        $task = Task::factory()->create(['family_id' => $erika->member->family_id]);
        $task->assignees()->attach([$erika->member->id, $max->id]);

        $this->actingAs($erika)->get('/tasks')
            ->assertSee('aria-label="for you and Max"', false)
            ->assertSee('<span class="avatar avatar-sm avatar-me" title="Me">E</span>', false)
            ->assertSee('<span class="avatar avatar-sm" title="Max">M</span>', false);
    });

    it('says in words which open tasks are overdue', function () {
        $erika = parentUser();
        $own = ['family_id' => $erika->member->family_id];
        Task::factory()->create([...$own, 'title' => 'Late', 'due_on' => now()->subDays(2)]);
        $this->actingAs($erika)->get('/tasks')->assertOk()->assertSee('overdue since');

        Task::query()->update(['due_on' => now()->addDays(2)]);
        $this->actingAs($erika)->get('/tasks')->assertOk()->assertDontSee('overdue since')->assertSee('due ');
    });

    it('searches, filters and sorts the list', function () {
        $erika = parentUser();
        $max = memberOf($erika, 'Max');
        $family = $erika->member->family_id;
        Task::factory()->create(['family_id' => $family, 'title' => 'Walk the dog'])->assignees()->attach($max->id);
        Task::factory()->create(['family_id' => $family, 'title' => 'Feed the dog'])->assignees()->attach($erika->member->id);
        Task::factory()->create(['family_id' => $family, 'title' => 'Feed the cat']);
        Task::factory()->done()->create(['family_id' => $family, 'title' => 'Wash the dog']);

        $this->actingAs($erika)->get('/tasks?q=dog')
            ->assertSee('Walk the dog')->assertSee('Feed the dog')->assertSee('Wash the dog')->assertDontSee('Feed the cat')
            ->assertSee('value="dog"', false)
            ->assertSee(__('Reset'));

        $this->actingAs($erika)->get("/tasks?q=dog&assignee={$max->id}")
            ->assertSee('Walk the dog')->assertDontSee('Feed the dog');

        $this->actingAs($erika)->get('/tasks?sort=title')
            ->assertSeeInOrder(['Feed the cat', 'Feed the dog', 'Walk the dog']);
    });

    it('lists my tasks before the tasks of the others', function () {
        $erika = parentUser();
        $max = memberOf($erika, 'Max');
        $family = $erika->member->family_id;
        Task::factory()->create(['family_id' => $family, 'title' => 'A for Max', 'pinned_at' => now()])->assignees()->attach($max->id);
        Task::factory()->create(['family_id' => $family, 'title' => 'C for everyone']);
        Task::factory()->create(['family_id' => $family, 'title' => 'B for both'])->assignees()->attach([$erika->member->id, $max->id]);

        $this->actingAs($erika)->get('/tasks')
            ->assertSeeInOrder(['My tasks', 'C for everyone', 'B for both', 'Tasks of the others', 'A for Max']);
        $this->actingAs($erika)->get('/tasks?sort=title')
            ->assertSeeInOrder(['B for both', 'C for everyone', 'Tasks of the others', 'A for Max']);

        // One person chosen: a single list.
        $this->actingAs($erika)->get("/tasks?assignee={$max->id}")
            ->assertSee('A for Max')->assertDontSee('Tasks of the others');
    });

    it('offers every person with one tap and keeps search and order', function () {
        $erika = parentUser();
        $max = memberOf($erika, 'Max');

        $this->actingAs($erika)->get("/tasks?q=dog&sort=title&assignee={$max->id}")
            ->assertSeeInOrder(['data-person-bar', 'All', 'Me', 'Max', 'Only tasks for everyone'], false)
            ->assertSee(e(route('tasks.index', ['assignee' => $erika->member->id, 'q' => 'dog', 'sort' => 'title'])), false)
            ->assertSee(e(route('tasks.index', ['assignee' => $max->id, 'q' => 'dog', 'sort' => 'title'])).'" class="filter-chip gap-2 whitespace-nowrap"  aria-current="true"', false)
            ->assertSee('<input type="hidden" name="assignee" value="'.$max->id.'">', false);
    });

    it('says when nothing matches', function () {
        $erika = parentUser();
        Task::factory()->create(['family_id' => $erika->member->family_id, 'title' => 'Feed the cat']);

        $this->actingAs($erika)->get('/tasks?q=zebra')->assertSee('No open tasks match.');
    });

    it('ignores invalid filter values instead of failing', function () {
        $erika = parentUser();
        Task::factory()->create(['family_id' => $erika->member->family_id, 'title' => 'Feed the cat']);

        $this->actingAs($erika)->get('/tasks?sort=created_at;drop&assignee=x&q[]=1')
            ->assertOk()
            ->assertSee('Feed the cat');
    });
});
