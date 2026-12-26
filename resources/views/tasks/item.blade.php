@props(['task', 'me'])
@php
    $done = $task->isDone();
    $mayChange = $me->isParent() || $task->created_by_id === $me->id;
    $subtasksDone = $task->subtasks->filter->isDone()->count();
@endphp
<li class="task flex items-start gap-3 py-3" data-task-id="{{ $task->id }}" data-done="{{ $done ? '1' : '0' }}">
    <form method="POST" action="{{ $done ? route('tasks.reopen', $task) : route('tasks.complete', $task) }}" data-task-action="toggle">
        @csrf
        @method($done ? 'DELETE' : 'PUT')
        <button type="submit" class="task-check" aria-pressed="{{ $done ? 'true' : 'false' }}"
                aria-label="{{ $done ? __('Mark as not done: :title', ['title' => $task->title]) : __('Mark as done: :title', ['title' => $task->title]) }}"
                data-label-done="{{ __('Mark as not done: :title', ['title' => $task->title]) }}"
                data-label-open="{{ __('Mark as done: :title', ['title' => $task->title]) }}">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
        </button>
    </form>
    <div class="min-w-0 flex-1">
        <p class="task-title break-words font-medium">
            @if ($task->isPinned() && ! $done)
                <span class="sr-only">{{ __('Pinned:') }}</span>
                <svg class="mr-0.5 inline size-4 -translate-y-px text-brand" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 17v5M8 3h8l-1 6 3 4H6l3-4z"/></svg>
            @endif
            {{ $task->title }}
        </p>
        <p class="flex flex-wrap items-center gap-x-1.5 gap-y-1 text-sm text-muted">
            @if ($done)
                <span>@include('tasks.assignees', ['task' => $task, 'me' => $me])</span>
            @else
                @include('tasks.avatars', ['task' => $task, 'me' => $me])
            @endif
            @if ($task->due_on)
                <span aria-hidden="true">·</span> <span class="{{ ! $done && $task->due_on->isPast() && ! $task->due_on->isToday() ? 'text-danger' : '' }}">{{ __('due :date', ['date' => $task->due_on->locale(app()->getLocale())->isoFormat('ll')]) }}</span>
            @endif
            @if ($task->subtasks->isNotEmpty())
                <span aria-hidden="true">·</span> <span>{{ __(':done of :total steps', ['done' => $subtasksDone, 'total' => $task->subtasks->count()]) }}</span>
            @endif
            @if ($done && $task->completer)
                <span aria-hidden="true">·</span> <span>{{ $task->completer->is($me) ? __('done by you') : __('done by :name', ['name' => $task->completer->name]) }}</span>
            @endif
        </p>
        @if ($task->notes)
            <p class="mt-1 text-sm break-words whitespace-pre-line">{{ \App\Support\Linkify::html($task->notes) }}</p>
        @endif
        @if ($task->images->isNotEmpty())
            <ul class="mt-4 flex flex-wrap gap-4">
                @foreach ($task->images as $image)
                    <li class="relative">
                        <a href="{{ route('tasks.images.show', [$task, $image]) }}" target="_blank" rel="noopener">
                            <img src="{{ route('tasks.images.show', [$task, $image]) }}" alt="{{ __('Photo :number of :title', ['number' => $loop->iteration, 'title' => $task->title]) }}"
                                 width="{{ $image->width }}" height="{{ $image->height }}" loading="lazy" class="size-20 rounded-lg border border-line object-cover">
                        </a>
                        @if ($mayChange)
                            <form method="POST" action="{{ route('tasks.images.destroy', [$task, $image]) }}" class="absolute -top-1.5 -right-1.5" data-task-action="image-delete"
                                  data-confirm-title="{{ __('Delete photo?') }}"
                                  data-confirm-text="{{ __('The photo will be deleted for the whole family.') }}"
                                  data-confirm-action="{{ __('Delete photo') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="relative flex size-6 items-center justify-center rounded-full border border-line bg-surface text-muted shadow-sm after:absolute after:-inset-[0.6875rem] after:content-[''] hover:text-danger"
                                        aria-label="{{ __('Delete photo :number of :title', ['number' => $loop->iteration, 'title' => $task->title]) }}">
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                                </button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($task->subtasks->isNotEmpty())
            <ul class="mt-1 flex flex-col">
                @foreach ($task->subtasks as $subtask)
                    @php($subDone = $subtask->isDone())
                    <li class="subtask flex min-h-11 items-center gap-2" data-subtask-id="{{ $subtask->id }}" data-done="{{ $subDone ? '1' : '0' }}">
                        <form method="POST" action="{{ $subDone ? route('tasks.subtasks.reopen', [$task, $subtask]) : route('tasks.subtasks.complete', [$task, $subtask]) }}" data-task-action="subtask-toggle">
                            @csrf
                            @method($subDone ? 'DELETE' : 'PUT')
                            <button type="submit" class="task-check subtask-check" aria-pressed="{{ $subDone ? 'true' : 'false' }}"
                                    aria-label="{{ $subDone ? __('Mark as not done: :title', ['title' => $subtask->title]) : __('Mark as done: :title', ['title' => $subtask->title]) }}"
                                    data-label-done="{{ __('Mark as not done: :title', ['title' => $subtask->title]) }}"
                                    data-label-open="{{ __('Mark as done: :title', ['title' => $subtask->title]) }}">
                                <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
                            </button>
                        </form>
                        <span class="subtask-title break-words text-sm">{{ $subtask->title }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
    @if ($mayChange)
        <div class="-mt-2.5 -mr-3 flex shrink-0 items-center">
            @unless ($done)
                <form method="POST" action="{{ route('tasks.pin', $task) }}" data-task-action="pin">
                    @csrf
                    @method($task->isPinned() ? 'DELETE' : 'PUT')
                    <button type="submit" class="btn-icon {{ $task->isPinned() ? 'text-brand' : 'text-muted' }}" aria-pressed="{{ $task->isPinned() ? 'true' : 'false' }}"
                            aria-label="{{ $task->isPinned() ? __('Unpin: :title', ['title' => $task->title]) : __('Pin to the top: :title', ['title' => $task->title]) }}">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 17v5M8 3h8l-1 6 3 4H6l3-4z"/></svg>
                    </button>
                </form>
            @endunless
            <form method="POST" action="{{ route('tasks.destroy', $task) }}" data-task-action="delete"
                  data-confirm-title="{{ __('Delete task?') }}"
                  data-confirm-text="{{ $task->images->isNotEmpty() || $task->subtasks->isNotEmpty()
                      ? __('":title" will be deleted for the whole family, including its photos and subtasks.', ['title' => $task->title])
                      : __('":title" will be deleted for the whole family.', ['title' => $task->title]) }}"
                  data-confirm-action="{{ __('Delete task') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-icon text-muted hover:text-danger" aria-label="{{ __('Delete: :title', ['title' => $task->title]) }}">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                </button>
            </form>
        </div>
    @endif
</li>
