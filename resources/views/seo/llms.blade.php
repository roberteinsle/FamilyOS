# {{ config('app.name') }}

> {{ __('Get the mental load out of your head: with :app, mothers share tasks with the whole family and hear when something is done. Free, without ads, works offline too.', ['app' => config('app.name')]) }}

{{ config('app.name') }} is a small app for families: share tasks, tick them off and know when something is done. On every phone and computer, even offline.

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

- Price: free of charge, no ads, no subscription.
- Installable web app (PWA) with push notifications; works offline and syncs later.
- Sign-in with a passkey or an email link, no passwords.
- No ads, no tracking, no external fonts.
- Languages: English, German, French, Spanish.
- Open source under the AGPL-3.0 licence; can be self-hosted with Docker.
- Registration: {{ ['open' => 'open to every family.', 'invite' => 'by invitation; request one at '.route('access-request.create').' or host the app yourself.'][$registration] ?? 'by invitation only for now.' }}

## Frequently asked questions

@foreach (\App\Support\LandingFaq::items() as $item)
### {{ $item['question'] }}

{{ $item['answer'] }}

@endforeach
## Links

@foreach ($urls as $code => $url)
- [Landing page ({{ $code }})]({{ $url }})
@endforeach
- [Sign in]({{ route('login') }})
@foreach ($legalLinks as $link)
- [{{ $link['label'] }}]({{ $link['url'] }})
@endforeach
@if ($sourceUrl)
- [Source code]({{ $sourceUrl }})
@endif
