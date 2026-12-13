<x-layouts.app :title="__('Tasks')">
    <div>
        <p class="text-sm text-muted">{{ $family->name }}</p>
        <h1 class="text-2xl font-semibold">{{ __('Tasks') }}</h1>
    </div>

    <p id="offline-notice" class="notice" role="status" hidden>{{ __('You are offline. Your changes are saved on this device and sent as soon as you are back online.') }}</p>
    <p id="sync-error" class="error" role="alert" hidden></p>

    <section class="card">
        <h2 class="text-lg font-semibold">{{ __('New task') }}</h2>
        <form method="POST" action="{{ route('tasks.store') }}" enctype="multipart/form-data" class="mt-3 flex flex-col gap-4" data-task-action="create">
            @csrf
            <input type="hidden" name="id" value="">
            <div>
                <label for="task-title" class="sr-only">{{ __('What needs doing?') }}</label>
                <input id="task-title" name="title" type="text" required maxlength="200" class="input" placeholder="{{ __('What needs doing?') }}" value="{{ old('title') }}">
                @error('title')<p class="error">{{ $message }}</p>@enderror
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

            <fieldset>
                <legend class="field-label">{{ __('For') }}</legend>
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($members as $member)
                        <label class="member-pick">
                            <input type="checkbox" name="assignee_ids[]" value="{{ $member->id }}" class="sr-only" @checked(in_array($member->id, old('assignee_ids', []), true))>
                            <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}</span>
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

            <button type="submit" class="btn-primary">{{ __('Add task') }}</button>
        </form>
    </section>

    <section class="card">
        <h2 class="text-lg font-semibold">{{ __('To do') }}</h2>
        <ul id="open-tasks" class="mt-1 divide-y divide-line">
            @foreach ($openTasks as $task)
                @include('tasks.item', ['task' => $task, 'me' => $me])
            @endforeach
        </ul>
        <p id="no-open-tasks" class="mt-2 text-muted" @if ($openTasks->isNotEmpty()) hidden @endif>{{ __('Nothing to do. Enjoy the day!') }}</p>
    </section>

    <section class="card">
        <h2 class="text-lg font-semibold">{{ __('Done recently') }}</h2>
        <ul id="done-tasks" class="mt-1 divide-y divide-line">
            @foreach ($doneTasks as $task)
                @include('tasks.item', ['task' => $task, 'me' => $me])
            @endforeach
        </ul>
    </section>

    {{-- Shown for tasks created on this device that the server has not confirmed yet. --}}
    <template id="pending-task">
        <li class="task flex items-start gap-3 py-3" data-pending="1">
            <span class="task-check" aria-hidden="true"></span>
            <div class="min-w-0 flex-1">
                <p class="task-title break-words font-medium"></p>
                <p class="text-sm text-muted">{{ __('Waiting to be sent…') }}</p>
            </div>
        </li>
    </template>
</x-layouts.app>
