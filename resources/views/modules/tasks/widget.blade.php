{{--
    Home page card of the tasks module (App\Modules\Tasks\OpenTasksWidget). Ticked tasks stay on the
    card until the next load, so a wrong tap is undone with a second one (resources/js/tasks.js).
--}}
<section class="card" data-widget="tasks" data-open="{{ $openCount }}" data-overdue="{{ $overdueCount }}">
    <div class="flex items-baseline justify-between gap-3">
        <h2 class="text-lg font-semibold">{{ __('Tasks') }}</h2>
        <a href="{{ route('tasks.index') }}" class="btn-link">{{ __('Show all') }}</a>
    </div>
    <div aria-live="polite" aria-atomic="true">
        <p class="mt-1 flex flex-wrap items-baseline gap-x-5" data-task-counts @if ($openCount === 0) hidden @endif>
            <span data-count="open">
                <span class="text-4xl font-semibold tabular-nums" data-count-number>{{ $openCount }}</span>
                <span class="font-medium" data-count-label data-one="{{ trans_choice('{1} open|[2,*] open', 1) }}" data-other="{{ trans_choice('{1} open|[2,*] open', 2) }}">{{ trans_choice('{1} open|[2,*] open', max(1, $openCount)) }}</span>
            </span>
            <span class="text-danger" data-count="overdue" @if ($overdueCount === 0) hidden @endif>
                <span class="text-4xl font-semibold tabular-nums" data-count-number>{{ $overdueCount }}</span>
                <span class="font-medium" data-count-label data-one="{{ trans_choice('{1} overdue|[2,*] overdue', 1) }}" data-other="{{ trans_choice('{1} overdue|[2,*] overdue', 2) }}">{{ trans_choice('{1} overdue|[2,*] overdue', max(1, $overdueCount)) }}</span>
            </span>
        </p>
        <p class="mt-1 text-muted" data-task-counts-empty @if ($openCount > 0) hidden @endif>{{ __('Nothing to do. Enjoy the day!') }}</p>
    </div>
    <p id="offline-notice" class="notice mt-3" role="status" hidden>{{ __('You are offline. Your changes are saved on this device and sent as soon as you are back online.') }}</p>
    <p id="sync-error" class="error" role="alert" hidden></p>
    @if ($tasks->isNotEmpty())
        <ul class="mt-2 divide-y divide-line">
            @foreach ($tasks as $task)
                @php($overdue = $task->isOverdue())
                <li class="task flex items-start gap-3 py-3" data-task-id="{{ $task->id }}" data-done="0" data-task-overdue="{{ $overdue ? '1' : '0' }}">
                    @include('tasks.check', ['task' => $task, 'from' => 'home'])
                    <div class="min-w-0 flex-1">
                        <p class="task-title break-words font-medium">
                            @if ($task->isPinned())
                                <span class="sr-only">{{ __('Pinned:') }}</span>
                                <svg class="mr-0.5 inline size-4 -translate-y-px text-brand" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 17v5M8 3h8l-1 6 3 4H6l3-4z"/></svg>
                            @endif
                            {{ $task->title }}
                        </p>
                        <p class="text-sm text-muted">
                            @include('tasks.assignees', ['task' => $task, 'me' => $me])
                            @if ($task->due_on)
                                @php($date = $task->due_on->locale(app()->getLocale())->isoFormat('ll'))
                                · <span class="{{ $overdue ? 'text-danger' : '' }}">{{ $overdue ? __('overdue since :date', ['date' => $date]) : __('due :date', ['date' => $date]) }}</span>
                            @endif
                        </p>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
    <a href="{{ route('tasks.index', ['new' => 1]) }}#new-task" class="btn-secondary mt-4">{{ __('Add task') }}</a>
</section>
