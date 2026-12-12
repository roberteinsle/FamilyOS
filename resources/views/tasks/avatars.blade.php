{{-- Who has to do an open task, as avatars (initials). Expects $task->assignees loaded. --}}
@php
    $shown = $task->assignees->sortBy(fn ($member) => $member->is($me) ? 0 : 1)->values();
    $extra = max(0, $shown->count() - 3);
@endphp
<span class="avatar-stack" role="img" aria-label="{{ \Illuminate\Support\Str::squish(view('tasks.assignees', ['task' => $task, 'me' => $me])->render()) }}">
    @if ($shown->isEmpty())
        <span class="avatar avatar-sm avatar-everyone" title="{{ __('for everyone') }}">
            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.2c2.8.4 5 2.8 5 5.8"/></svg>
        </span>
    @else
        @foreach ($shown->take($extra > 0 ? 2 : 3) as $member)
            <span class="avatar avatar-sm {{ $member->is($me) ? 'avatar-me' : '' }}" title="{{ $member->is($me) ? __('Me') : $member->name }}">{{ mb_strtoupper(mb_substr(trim($member->name), 0, 1)) }}</span>
        @endforeach
        @if ($extra > 0)
            <span class="avatar avatar-sm" title="{{ $shown->slice(2)->pluck('name')->implode(', ') }}">+{{ $extra + 1 }}</span>
        @endif
    @endif
</span>
