<x-mail::message>
# {{ __('Hello :name, you are invited', ['name' => $firstName]) }}

{{ __('You asked for an invitation to :app. Create your account now, then set up your family and invite the others yourself.', ['app' => config('app.name')]) }}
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
