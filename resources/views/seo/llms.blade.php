# {{ config('app.name') }}

> {{ __(':app helps families share tasks, tick them off and stay in the loop. Open source, works offline.', ['app' => config('app.name')]) }}

{{ __(':app is a small app for families: share tasks, tick them off and know when something is done. On every phone and computer, even offline.', ['app' => config('app.name')]) }}

## Modules available today

@foreach ($activeModules as $module)
- {{ $module->label() }}: {{ $module->description() }}
@endforeach

## Planned modules

@forelse ($upcoming as $module)
- {{ $module['label'] }}: {{ $module['description'] }}
@empty
- None at the moment.
@endforelse

## Facts

- Installable web app (PWA) with push notifications; works offline and syncs later.
- Sign-in with a passkey or an email link, no passwords.
- No ads, no tracking, no external fonts.
- Languages: English, German, French, Spanish.
- Open source under the AGPL-3.0 licence; can be self-hosted with Docker.
- Registration: {{ $registrationOpen ? 'open to every family.' : 'by invitation only for now.' }}

## Links

@foreach ($urls as $code => $url)
- [Landing page ({{ $code }})]({{ $url }})
@endforeach
- [Sign in or register]({{ route('login') }})
@if ($sourceUrl)
- [Source code]({{ $sourceUrl }})
@endif
