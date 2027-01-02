@props(['title' => null, 'documentTitle' => null, 'description' => null, 'indexable' => false, 'wide' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @if ($indexable)
        @if ($description)<meta name="description" content="{{ $description }}">@endif
    @else
        <meta name="robots" content="noindex, nofollow">
    @endif
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ \App\Support\Brand::THEME_COLOR }}">
    <link rel="manifest" href="{{ \App\Support\Brand::asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ \App\Support\Brand::asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ \App\Support\Brand::asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ \App\Support\Brand::asset('icons/apple-touch-icon.png') }}">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
    <meta name="mobile-web-app-capable" content="yes">
    @auth
        @if (\App\Services\Push\WebPushSender::configured())
            <meta name="vapid-public-key" content="{{ config('familyos.push.public_key') }}">
        @endif
    @endauth
    <title>{{ $documentTitle ?? ($title ? $title.' · ' : '').config('app.name') }}</title>
    {{ $head ?? '' }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh">
    {{-- Shown by resources/js/page-loading.js while the next page takes its time. --}}
    <div id="page-loading" class="page-loading" role="progressbar" aria-label="{{ __('One moment…') }}" hidden></div>
    @auth
        @php
            // Navigation built from the module registry (App\Modules\ModuleRegistry): home and the active modules. Family lives in the profile menu.
            $nav = [['route' => 'home', 'label' => __('Home'), 'icon' => 'components.icons.home', 'active' => request()->routeIs('home')]];
            foreach ($modules ?? [] as $module) {
                $nav[] = ['route' => $module->routeName(), 'label' => $module->label(), 'icon' => $module->icon(), 'active' => request()->routeIs(\Illuminate\Support\Str::before($module->routeName(), '.').'.*')];
            }
        @endphp
    @endauth
    <header class="border-b border-line bg-surface">
        <div class="mx-auto flex {{ $wide ? 'max-w-5xl' : 'max-w-2xl' }} items-center justify-between gap-4 px-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold text-brand">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11 12 3.5 21 11"/><path d="M5 9.5V20h14V9.5"/><path d="M9.5 12.5h2v2h-2zM12.5 12.5h2v2h-2zM9.5 15.5h2v2h-2zM12.5 15.5h2v2h-2z"/></svg>
                {{ config('app.name') }}
            </a>
            @auth
                <nav class="hidden items-center gap-5 text-sm sm:flex" aria-label="{{ __('Main navigation') }}">
                    @foreach ($nav as $item)
                        <a href="{{ route($item['route']) }}" @class(['font-semibold text-brand' => $item['active'], 'text-muted hover:text-ink' => ! $item['active']]) @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
                    @endforeach
                </nav>
                @php
                    $me = auth()->user();
                    $initial = mb_strtoupper(mb_substr(trim((string) ($me->name ?: $me->email)), 0, 1));
                @endphp
                {{-- Profile menu: native <details>, works without JavaScript and with the keyboard. --}}
                <details class="profile-menu" data-profile-menu>
                    <summary class="profile-button" aria-label="{{ __('Profile menu') }}" title="{{ $me->name ?: $me->email }}">
                        @if ($avatarUrl = $me->member?->avatarUrl())
                            <img src="{{ $avatarUrl }}" alt="" class="avatar-img">
                        @else
                            <span aria-hidden="true">{{ $initial }}</span>
                        @endif
                    </summary>
                    <div class="profile-panel">
                        <p class="truncate px-4 pt-3 pb-2 text-sm text-muted">{{ $me->name ?: $me->email }}</p>
                        <nav aria-label="{{ __('Profile menu') }}">
                            <a href="{{ route('family.show') }}" class="profile-item">{{ __('Family') }}</a>
                            @if ($me->member)
                                <a href="{{ route('family.members.avatar.edit', $me->member) }}" class="profile-item">{{ __('Profile picture') }}</a>
                            @endif
                            <a href="{{ route('account.passkeys') }}" class="profile-item">{{ __('Passkeys') }}</a>
                            <a href="{{ route('account.notifications') }}" class="profile-item">{{ __('Notifications') }}</a>
                            <a href="{{ route('account.data') }}" class="profile-item">{{ __('Your data') }}</a>
                            {{-- Runs the instance, not the own account: a section of its own. --}}
                            @if ($me->is_admin)
                                <a href="{{ \App\Support\AdminArea::url() }}" class="profile-item border-t border-line">{{ __('Admin area') }}</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" data-logout class="border-t border-line">
                                @csrf
                                <button type="submit" class="profile-item w-full text-left">{{ __('Sign out') }}</button>
                            </form>
                        </nav>
                    </div>
                </details>
            @endauth
            @guest
                @unless (request()->routeIs('login'))
                    <a href="{{ route('login') }}" class="btn-link">{{ __('Sign in') }}</a>
                @endunless
            @endguest
        </div>
    </header>

    @php($instance = app(\App\Services\Instance\InstanceService::class))
    @if ($notice = $instance->notice())
        <div class="border-b border-line bg-brand-soft" role="status">
            <p class="mx-auto {{ $wide ? 'max-w-5xl' : 'max-w-2xl' }} px-4 py-2 text-sm">{{ $notice }}</p>
        </div>
    @endif

    <main class="mx-auto flex {{ $wide ? 'max-w-5xl' : 'max-w-2xl' }} flex-col gap-6 px-4 pt-6 @auth pb-28 sm:pb-16 @else pb-16 @endauth">
        {{ $slot }}

        {{-- Legal pages of this instance (config or admin area); nothing when none exist. --}}
        @if ($legalLinks = $instance->legalLinks())
            <footer class="text-center text-xs text-muted">
                <nav aria-label="{{ __('Legal') }}" class="flex flex-wrap justify-center gap-4">
                    @foreach ($legalLinks as $link)
                        <a href="{{ $link['url'] }}" class="hover:text-ink">{{ $link['label'] }}</a>
                    @endforeach
                </nav>
            </footer>
        @endif
    </main>

    @auth
        {{-- Mobile: bottom tab bar with the main areas. --}}
        <nav class="tab-bar sm:hidden" aria-label="{{ __('Main navigation') }}">
            @foreach ($nav as $item)
                <a href="{{ route($item['route']) }}" @class(['tab', 'tab-active' => $item['active']]) @if ($item['active']) aria-current="page" @endif>
                    @include($item['icon'])
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <x-confirm-dialog />
        <template id="toast-template"><x-toast /></template>
    @endauth
</body>
</html>
