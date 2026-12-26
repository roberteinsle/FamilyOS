{{--
    Picture of the task list for the landing page hero: one task gets ticked off, then the push
    notification arrives (CSS in app.css, .hero-*). Same classes as the real list (tasks/item),
    sample data only. It is an image for assistive technology, nothing in it can be focused.
--}}
@php
    $tasks = [
        ['title' => __('Pack the swimming bags'), 'who' => ['M', 'B'], 'state' => 'open'],
        ['title' => __('Take out the rubbish'), 'who' => ['M'], 'state' => 'ticking'],
        ['title' => __('Buy a present for Grandma'), 'who' => ['E'], 'state' => 'open'],
    ];
@endphp
<div class="hero-phone" role="img" aria-label="{{ __('Preview of the task list: Mia ticks off a task and the person who created it gets a notification.') }}">
    <div class="hero-push">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand text-white">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11 12 3.5 21 11"/><path d="M5 9.5V20h14V9.5"/></svg>
        </span>
        <span class="min-w-0">
            <span class="block truncate text-sm font-semibold">{{ __(':name finished a task', ['name' => 'Mia']) }}</span>
            <span class="block truncate text-sm text-muted">{{ __('Take out the rubbish') }}</span>
        </span>
    </div>

    <div class="hero-screen">
        <span class="absolute inset-x-0 top-6 mx-auto h-1.5 w-16 rounded-full bg-ink"></span>
        <div class="flex items-center justify-between">
            <span class="text-2xl font-semibold">{{ __('Tasks') }}</span>
            <span class="flex size-10 items-center justify-center rounded-full bg-brand text-white">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            </span>
        </div>
        <div class="mt-4 rounded-2xl border border-line bg-surface px-4 py-2">
            @foreach ($tasks as $task)
                <div class="hero-task {{ $loop->first ? '' : 'border-t border-line' }}" data-state="{{ $task['state'] }}">
                    <span class="hero-check">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="m5 12 5 5 9-10"/></svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="hero-task-title">{{ $task['title'] }}</span>
                        <span class="avatar-stack mt-1">
                            @foreach ($task['who'] as $initial)
                                <span class="avatar avatar-sm {{ $initial === 'E' ? 'avatar-me' : '' }}">{{ $initial }}</span>
                            @endforeach
                        </span>
                    </span>
                </div>
            @endforeach
        </div>
    </div>
</div>
