<x-layouts.app :title="__('Tasks')">
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm text-muted">{{ $family->name }}</p>
            <h1 class="text-2xl font-semibold">{{ __('Tasks') }}</h1>
        </div>
        {{-- Main action next to the title. Without JavaScript the link opens the form inline. --}}
        <a href="{{ route('tasks.index', ['new' => 1]) }}#new-task" class="btn-add" data-open-new-task aria-controls="new-task" title="{{ __('New task') }}">
            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            <span class="sr-only">{{ __('New task') }}</span>
        </a>
    </div>

    <x-sync-status />

    <dialog id="new-task" class="sheet" aria-labelledby="new-task-title" @if ($formOpen) open @endif>
        <div class="flex items-center justify-between gap-3">
            <h2 id="new-task-title" class="text-lg font-semibold">{{ __('New task') }}</h2>
            <a href="{{ route('tasks.index') }}" class="btn-link text-muted p-1" data-close-new-task>
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                <span class="sr-only">{{ __('Cancel') }}</span>
            </a>
        </div>
        <form method="POST" action="{{ route('tasks.store') }}" enctype="multipart/form-data" class="mt-3 flex flex-col gap-4" data-task-action="create"
              data-saving="{{ __('Saving…') }}"
              data-max-photo-bytes="{{ (int) config('familyos.task_images.max_upload_kb') * 1024 }}"
              data-photo-too-large="{{ __('The photo ":name" is larger than :size MB. Please choose another one.', ['size' => intdiv((int) config('familyos.task_images.max_upload_kb'), 1024)]) }}"
              data-not-stored="{{ __('This device could not store the task. Please try again with fewer or smaller photos.') }}">
            @csrf
            <input type="hidden" name="id" value="">
            <div>
                <label for="task-title" class="field-label">{{ __('What needs doing?') }}</label>
                <input id="task-title" name="title" type="text" required maxlength="200" class="input" value="{{ old('title') }}" @error('title') aria-invalid="true" aria-describedby="task-title-error" @enderror>
                @error('title')<p id="task-title-error" class="error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="task-due" class="field-label">{{ __('Due (optional)') }}</label>
                <div class="flex items-center gap-2">
                    <input id="task-due" name="due_on" type="date" class="input min-w-0 flex-1" value="{{ old('due_on') }}">
                    {{-- Quick picks need JavaScript (the device's date); without it the date field is enough. --}}
                    <button type="button" class="chip" data-due-offset="0" hidden>{{ __('Today') }}</button>
                    <button type="button" class="chip" data-due-offset="1" hidden>{{ __('Tomorrow') }}</button>
                </div>
                @error('due_on')<p class="error">{{ $message }}</p>@enderror
            </div>

            @include('tasks.repeat', ['days' => null, 'key' => 'new', 'old' => true])

            <fieldset>
                <legend class="field-label">{{ __('For') }}</legend>
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($members as $member)
                        <label class="member-pick">
                            <input type="checkbox" name="assignee_ids[]" value="{{ $member->id }}" class="sr-only" @checked(in_array($member->id, old('assignee_ids', []), true))>
                            <x-avatar :member="$member" aria-hidden="true" />
                            <span>{{ $member->is($me) ? __('Me') : $member->name }}</span>
                        </label>
                    @endforeach
                    <button type="button" class="chip" data-assign-all hidden>{{ __('All') }}</button>
                </div>
                <p class="mt-1 text-sm text-muted">{{ __('Nobody chosen: for everyone.') }}</p>
                @error('assignee_ids')<p class="error">{{ $message }}</p>@enderror
            </fieldset>

            <div>
                <label for="task-notes" class="field-label">{{ __('Note (optional)') }}</label>
                <textarea id="task-notes" name="notes" rows="2" maxlength="2000" class="input" placeholder="{{ __('Note, link, …') }}">{{ old('notes') }}</textarea>
                @error('notes')<p class="error">{{ $message }}</p>@enderror
            </div>

            <fieldset>
                <legend class="field-label">{{ __('Photos (optional)') }}</legend>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="chip cursor-pointer has-focus-visible:ring-2 has-focus-visible:ring-brand/40">
                        <svg class="mr-1.5 size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="m3 16 5-5 4 4 3-3 6 6"/><circle cx="15.5" cy="8.5" r="1.5"/></svg>
                        {{ __('Gallery') }}
                        <input type="file" name="images[]" accept="image/*" multiple class="sr-only" data-photo-input>
                    </label>
                    <label class="chip cursor-pointer has-focus-visible:ring-2 has-focus-visible:ring-brand/40">
                        <svg class="mr-1.5 size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
                        {{ __('Camera') }}
                        <input type="file" name="images[]" accept="image/*" capture="environment" class="sr-only" data-photo-input>
                    </label>
                    <span class="text-sm text-muted" data-photo-count data-template="{{ __(':count photo(s) chosen') }}" aria-live="polite"></span>
                </div>
                <p class="mt-1 text-sm text-muted">{{ __('Up to :count photos, :size MB each. Location and camera data are removed.', ['count' => config('familyos.task_images.max_per_task'), 'size' => intdiv((int) config('familyos.task_images.max_upload_kb'), 1024)]) }}</p>
                @error('images')<p class="error">{{ $message }}</p>@enderror
                @error('images.*')<p class="error">{{ $message }}</p>@enderror
                @error('image')<p class="error">{{ $message }}</p>@enderror
            </fieldset>

            <details @if (old('subtasks_text')) open @endif>
                <summary class="btn-link cursor-pointer">{{ __('Subtasks') }}</summary>
                <label for="task-subtasks" class="field-label mt-2">{{ __('One step per line') }}</label>
                <textarea id="task-subtasks" name="subtasks_text" rows="3" class="input" placeholder="{{ __('Towel') }}&#10;{{ __('Swimsuit') }}">{{ old('subtasks_text') }}</textarea>
                @error('subtasks')<p class="error">{{ $message }}</p>@enderror
                @error('subtasks.*.title')<p class="error">{{ $message }}</p>@enderror
            </details>

            <label class="flex items-center gap-2">
                <input type="checkbox" name="pinned" value="1" class="size-5 accent-brand" @checked(old('pinned'))>
                <span>{{ __('Pin to the top') }}</span>
            </label>

            <x-notice type="error" data-form-error hidden></x-notice>
            <button type="submit" class="btn-primary">{{ __('Add task') }}</button>
        </form>
    </dialog>

    {{-- One tap shows one person's tasks; on a phone the row scrolls sideways. Search and order stay as they are. --}}
    <nav aria-label="{{ __('Show tasks for') }}" class="person-bar" data-person-bar>
        <ul class="flex w-max gap-2 sm:w-auto sm:flex-wrap">
            @foreach ([null, $me, ...$members->reject(fn ($member) => $member->is($me)), \App\Services\Tasks\TaskFilter::EVERYONE] as $person)
                @php($value = $person instanceof \App\Models\Member ? $person->id : $person)
                <li>
                    <a href="{{ route('tasks.index', array_filter(['assignee' => $value, 'q' => $filter->search, 'sort' => $filter->sort === 'smart' ? null : $filter->sort])) }}" class="filter-chip gap-2 whitespace-nowrap" @if ($filter->assignee === $value) aria-current="true" @endif>
                        @if ($person instanceof \App\Models\Member)
                            <x-avatar :member="$person" class="-ml-2" aria-hidden="true" />
                            {{ $person->is($me) ? __('Me') : $person->name }}
                        @else
                            {{ $person === null ? __('All') : __('Only tasks for everyone') }}
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <form method="GET" action="{{ route('tasks.index') }}" class="grid grid-cols-2 gap-3 sm:grid-cols-[minmax(0,1fr)_auto]" role="search" data-task-filter>
        @if ($filter->assignee !== null)
            <input type="hidden" name="assignee" value="{{ $filter->assignee }}">
        @endif
        <div>
            <label for="task-search" class="field-label">{{ __('Search tasks') }}</label>
            <input id="task-search" name="q" type="search" maxlength="{{ \App\Services\Tasks\TaskFilter::MAX_SEARCH }}" class="input" placeholder="{{ __('Title, note or subtask') }}" value="{{ $filter->search }}">
        </div>
        <div>
            <label for="task-sort" class="field-label">{{ __('Sort') }}</label>
            <select id="task-sort" name="sort" class="input pr-1 pl-3">
                @foreach ([
                    'smart' => __('Pinned first'),
                    'due' => __('Overdue first'),
                    'due_latest' => __('Latest due date first'),
                    'newest' => __('Last added first'),
                    'oldest' => __('First added first'),
                    'title' => __('A to Z'),
                ] as $value => $label)
                    <option value="{{ $value }}" @selected($filter->sort === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-span-2 flex items-center gap-4" data-filter-actions>
            {{-- Without JavaScript the list updates with this button; with it, on every change. --}}
            <button type="submit" class="btn-link" data-filter-submit>{{ __('Apply') }}</button>
            @if ($filter->search !== null || $filter->sort !== 'smart')
                <a href="{{ route('tasks.index') }}" class="btn-link">{{ __('Reset') }}</a>
            @endif
        </div>
    </form>

    <section class="card" aria-labelledby="open-tasks-title">
        <h2 id="open-tasks-title" class="text-lg font-semibold">{{ __('To do') }}</h2>
        {{-- Without a person chosen: what I have to do first, then the others' tasks. A group without tasks hides itself (app.css). --}}
        <div class="task-groups" data-me="{{ $me->id }}">
            <div class="task-group">
                @if ($filter->assignee === null)
                    <h3 class="task-group-title">{{ __('My tasks') }}</h3>
                @endif
                <ul id="open-tasks" class="mt-1 divide-y divide-line">
                    @foreach ($openTasks as $task)
                        @include('tasks.item', ['task' => $task, 'me' => $me])
                    @endforeach
                </ul>
            </div>
            @if ($filter->assignee === null)
                <div class="task-group">
                    <h3 class="task-group-title">{{ __('Tasks of the others') }}</h3>
                    <ul id="others-tasks" class="mt-1 divide-y divide-line">
                        @foreach ($othersTasks as $task)
                            @include('tasks.item', ['task' => $task, 'me' => $me])
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
        <p id="no-open-tasks" class="mt-2 text-muted" @if ($openTasks->isNotEmpty() || $othersTasks->isNotEmpty()) hidden @endif>{{ $filter->narrows() ? __('No open tasks match.') : __('Nothing to do. Enjoy the day!') }}</p>
    </section>

    {{-- Done tasks stay folded away until someone wants to see them. --}}
    <details id="done-section" class="card fold">
        <summary class="flex cursor-pointer items-center justify-between gap-3">
            <h2 class="text-lg font-semibold">{{ __('Done recently') }} <span class="font-normal text-muted">(<span data-done-count>{{ $doneTasks->count() }}</span>)</span></h2>
            <svg class="fold-icon size-5 text-muted transition" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </summary>
        <ul id="done-tasks" class="mt-1 divide-y divide-line">
            @foreach ($doneTasks as $task)
                @include('tasks.item', ['task' => $task, 'me' => $me])
            @endforeach
        </ul>
    </details>

    {{-- Shown for tasks created on this device that the server has not confirmed yet. --}}
    <template id="pending-task">
        <li class="task flex items-start gap-3 py-3" data-pending="1">
            <span class="task-check" aria-hidden="true"></span>
            <div class="min-w-0 flex-1">
                <p class="task-title break-words font-medium"></p>
                <p class="text-sm text-muted" data-pending-text data-photos="{{ __('Saved. The photos are still being uploaded…') }}">{{ __('Waiting to be sent…') }}</p>
            </div>
        </li>
    </template>
</x-layouts.app>
