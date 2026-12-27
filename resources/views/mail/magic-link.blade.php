<x-mail::message>
# {{ $isRegistration ? __('Welcome to :app', ['app' => config('app.name')]) : __('Sign in to :app', ['app' => config('app.name')]) }}

{{ $isRegistration ? __('Click the button to create your account.') : __('Click the button to sign in.') }}
{{ __('The link is valid for :minutes minutes and works only once.', ['minutes' => $minutes]) }}

<x-mail::button :url="$url">
{{ $isRegistration ? __('Create account') : __('Sign in') }}
</x-mail::button>

{{ __('If you did not request this, you can ignore this email.') }}

@include('mail.partials.legal')

<x-slot:subcopy>
{{ __('If the button does not work, copy this link into your browser:') }}
<span class="break-all">[{{ $url }}]({{ $url }})</span>
</x-slot:subcopy>
</x-mail::message>
