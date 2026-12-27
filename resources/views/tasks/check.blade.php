{{--
    Round check box of a task: ticks it off or reopens it. resources/js/tasks.js sends it to the API;
    without JavaScript it is a plain form. $from = 'home' returns to the home page afterwards.
--}}
@php($done = $task->isDone())
<form method="POST" action="{{ $done ? route('tasks.reopen', $task) : route('tasks.complete', $task) }}" data-task-action="toggle">
    @csrf
    @method($done ? 'DELETE' : 'PUT')
    @isset($from)
        <input type="hidden" name="from" value="{{ $from }}">
    @endisset
    <button type="submit" class="task-check" aria-pressed="{{ $done ? 'true' : 'false' }}"
            aria-label="{{ $done ? __('Mark as not done: :title', ['title' => $task->title]) : __('Mark as done: :title', ['title' => $task->title]) }}"
            data-label-done="{{ __('Mark as not done: :title', ['title' => $task->title]) }}"
            data-label-open="{{ __('Mark as done: :title', ['title' => $task->title]) }}">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
    </button>
</form>
