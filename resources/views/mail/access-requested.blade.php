<x-mail::message>
# {{ __('New request for an invitation') }}

{{ __(':name would like to use :app. Read the request in the admin area, then send an invitation or decline.', ['name' => $name, 'app' => config('app.name')]) }}

<x-mail::button :url="$url">
{{ __('Open requests') }}
</x-mail::button>

@include('mail.partials.legal')

<x-slot:subcopy>
{{ __('If the button does not work, copy this link into your browser:') }}
<span class="break-all">[{{ $url }}]({{ $url }})</span>
</x-slot:subcopy>
</x-mail::message>
