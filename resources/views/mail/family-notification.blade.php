<x-mail::message>
# {{ $subjectLine }}

{{ $body }}

<x-mail::button :url="$url">
{{ __('Open :app', ['app' => config('app.name')]) }}
</x-mail::button>

<small>{{ __('You get this email because you chose email for this notification in :app. Change it under Notifications in your profile menu.', ['app' => config('app.name')]) }}</small>

@include('mail.partials.legal')

</x-mail::message>
