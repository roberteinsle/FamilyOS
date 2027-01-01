<?php

use App\Models\Member;
use App\Models\Task;
use App\Modules\Contracts\HomeWidget;
use App\Modules\Contracts\Module;
use App\Modules\ModuleRegistry;
use App\Modules\Tasks\TasksModule;
use Illuminate\Support\Facades\Route;

/** A module that only exists in this test. */
function fakeModule(): Module
{
    return new class implements Module
    {
        public function key(): string
        {
            return 'fake';
        }

        public function label(): string
        {
            return 'Fake module';
        }

        public function description(): string
        {
            return 'Does fake things for the Mustermann family.';
        }

        public function icon(): string
        {
            return 'modules.tasks.icon';
        }

        public function routeName(): string
        {
            return 'fake.index';
        }

        public function apiPrefix(): string
        {
            return 'fake';
        }

        public function filamentResources(): array
        {
            return [];
        }

        public function homeWidgets(): array
        {
            return [new class implements HomeWidget
            {
                public function view(): string
                {
                    return 'fake-widget';
                }

                public function data(Member $me): array
                {
                    return ['familyName' => $me->family->name];
                }
            }];
        }
    };
}

beforeEach(function () {
    Route::middleware('web')->get('/fake', fn () => 'fake')->name('fake.index');
    Route::getRoutes()->refreshNameLookups();
    app('view')->getFinder()->addLocation(__DIR__.'/views');
});

it('registers the tasks module', function () {
    $modules = app(ModuleRegistry::class);

    expect($modules->has('tasks'))->toBeTrue()
        ->and($modules->isActive('tasks'))->toBeTrue()
        ->and($modules->active()[0])->toBeInstanceOf(TasksModule::class);
});

it('refuses to register the same key twice', function () {
    app(ModuleRegistry::class)->register(new TasksModule);
})->throws(InvalidArgumentException::class);

it('shows only active modules, in the configured order', function () {
    $modules = app(ModuleRegistry::class);
    $modules->register(fakeModule());

    expect(array_map(fn (Module $m) => $m->key(), $modules->active()))->toBe(['tasks', 'recipes', 'shopping']);

    config(['familyos.modules' => ['fake', 'tasks', 'unknown']]);

    expect(array_map(fn (Module $m) => $m->key(), $modules->active()))->toBe(['fake', 'tasks']);
});

it('builds the navigation and the home page from the registry', function () {
    app(ModuleRegistry::class)->register(fakeModule());
    config(['familyos.modules' => ['tasks', 'fake']]);
    $erika = parentUser();

    $this->actingAs($erika)->get('/')
        ->assertOk()
        ->assertSee('Fake module')
        ->assertSee(route('fake.index'), false)
        ->assertSee('Fake widget for '.$erika->member->family->name)
        ->assertSee(route('tasks.index'), false);

    config(['familyos.modules' => ['tasks']]);

    $this->actingAs($erika)->get('/')->assertOk()->assertDontSee('Fake module');
});

it('shows the open tasks of the own family on the home page', function () {
    $erika = parentUser();
    Task::factory()->create(['family_id' => $erika->member->family_id, 'title' => 'Feed the cat']);
    Task::factory()->done()->create(['family_id' => $erika->member->family_id, 'title' => 'Take out the trash']);
    Task::factory()->create(['title' => 'Other family']);

    $this->actingAs($erika)->get('/')
        ->assertOk()
        ->assertSee('Feed the cat')
        ->assertSee('data-open="1" data-overdue="0"', false)
        ->assertDontSee('Take out the trash')
        ->assertDontSee('Other family');
});

it('shows the tasks widget in German', function () {
    $erika = parentUser();
    $erika->forceFill(['locale' => 'de'])->save();

    $this->actingAs($erika)->get('/')->assertOk()->assertSee('Nichts zu tun. Genießt den Tag!')->assertSee('Aufgaben');
});

it('lists the active modules in the API', function () {
    $erika = parentUser();
    $erika->forceFill(['locale' => 'de'])->save();

    $this->actingAs($erika)->getJson('/api/modules')
        ->assertOk()
        ->assertExactJson(['data' => [
            ['key' => 'tasks', 'label' => 'Aufgaben', 'web_path' => '/tasks', 'api_prefix' => '/api/tasks'],
            ['key' => 'recipes', 'label' => 'Rezepte', 'web_path' => '/recipes', 'api_prefix' => '/api/recipes'],
            ['key' => 'shopping', 'label' => 'Einkauf', 'web_path' => '/shopping', 'api_prefix' => '/api/shopping'],
        ]]);
});

it('requires sign-in for the module list', function () {
    $this->getJson('/api/modules')->assertUnauthorized();
});
