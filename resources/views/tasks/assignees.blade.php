{{-- "for you and Max" / "for everyone": who a task is meant for. Expects $task->assignees loaded. --}}
@php
    $forMe = $task->assignees->contains(fn ($member) => $member->is($me));
    $others = $task->assignees->reject(fn ($member) => $member->is($me))->pluck('name')->implode(', ');
@endphp
@if ($task->assignees->isEmpty())
    {{ __('for everyone') }}
@elseif ($forMe && $others === '')
    {{ __('for you') }}
@elseif ($forMe)
    {{ __('for you and :names', ['names' => $others]) }}
@else
    {{ __('for :names', ['names' => $others]) }}
@endif
