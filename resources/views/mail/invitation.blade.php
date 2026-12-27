<x-mail::message>
# {{ __('Join :family', ['family' => $familyName]) }}

{{ __(':name invited you to plan tasks together on :app.', ['name' => $inviterName, 'app' => config('app.name')]) }}
{{ __('The invitation is valid for :days days.', ['days' => $days]) }}

<x-mail::button :url="$url">
{{ __('Accept invitation') }}
</x-mail::button>

{{ __('If you were not expecting this, you can ignore this email.') }}

@include('mail.partials.legal')

<x-slot:subcopy>
{{ __('If the button does not work, copy this link into your browser:') }}
<span class="break-all">[{{ $url }}]({{ $url }})</span>
</x-slot:subcopy>
</x-mail::message>
