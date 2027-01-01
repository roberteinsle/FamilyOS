<x-mail::message>
# {{ __('Hello :name, please confirm your email address', ['name' => $firstName]) }}

{{ __('You asked for an invitation to :app. We pass your request on as soon as you confirm that this address is yours.', ['app' => config('app.name')]) }}
{{ __('The link is valid for :days days.', ['days' => $days]) }}

<x-mail::button :url="$url">
{{ __('Confirm email address') }}
</x-mail::button>

{{ __('If you did not ask for this, you can ignore this email. Your details are then deleted automatically.') }}

@include('mail.partials.legal')

<x-slot:subcopy>
{{ __('If the button does not work, copy this link into your browser:') }}
<span class="break-all">[{{ $url }}]({{ $url }})</span>
</x-slot:subcopy>
</x-mail::message>
