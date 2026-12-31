@props(['member'])
{{-- Round profile picture of a member, or the initial without one. The name always stands next to it or in a label. --}}
<span {{ $attributes->class(['avatar']) }}>@if ($url = $member->avatarUrl())<img src="{{ $url }}" alt="" class="avatar-img">@else{{ $member->initial() }}@endif</span>
