{{--
    Public landing page for guests, one URL per UI language (/en, /de, /fr, /es; see LandingPage).
    Module cards come from the ModuleRegistry ($activeModules) and PlannedModules ($upcoming),
    so a new or changed module shows up here through its label() and description().
    Only promise what exists or is planned in an issue.
--}}
@php
    use App\Services\Seo\SeoSettings;
    use App\Support\LandingFaq;
    use App\Support\LandingPage;

    $app = config('app.name');
    $locale = app()->getLocale();
    $urls = LandingPage::urls();
    // Title, description, image and indexed languages: admin settings (SeoSettings) with defaults from the code.
    $seo = app(SeoSettings::class);
    $title = $seo->title($locale);
    $description = $seo->description($locale);
    $ogImage = $seo->ogImageUrl();
    $indexed = $seo->isIndexed($locale);
    $alternates = $seo->indexedUrls();
    $canonical = $urls[$locale] ?? LandingPage::defaultUrl();

    // Features of the platform itself, independent of a module (fixed markup for the icons).
    $features = [
        [
            'title' => __('Works offline'),
            'text' => __('Install :app on your phone’s home screen. Without signal you can keep working; changes sync later.', ['app' => $app]),
            'icon' => '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/>',
        ],
        [
            'title' => __('Private by design'),
            'text' => __('No ads, no tracking, no external fonts. Sign in with a passkey or an email link, no password needed.'),
            'icon' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/>',
        ],
        [
            'title' => __('In your language'),
            'text' => __('Available in English, German, French and Spanish, matching each person’s browser language.'),
            'icon' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15 15 0 0 1 0 20a15 15 0 0 1 0-20"/>',
        ],
    ];

    // Mental load: what goes round in a mother's head and what the app does about it.
    // Notifications depend on each person's settings, so the texts say "can".
    $thoughts = [
        ['thought' => __('“I mustn’t forget that.”'), 'answer' => __('Write it down the moment you think of it, with a due date, a note or a photo. Then it is on the list and no longer in your head.')],
        ['thought' => __('“If I don’t do it, nobody will.”'), 'answer' => __('Hand the task over to one person or to several, children included. Everyone sees who is doing what, and whoever it is assigned to can get a message on their phone.')],
        ['thought' => __('“Have you done it yet?”'), 'answer' => __('No more asking. When someone ticks off a task you created, :app can let you know straight away.', ['app' => $app])],
    ];

    // The main action depends on who can create an account (App\Support\Registration).
    $start = match ($registration) {
        'open' => ['url' => route('login'), 'hero' => __('Get started'), 'label' => __('Create your family'), 'text' => __('Enter your email and create your family in a minute.')],
        'invite' => ['url' => route('access-request.create'), 'hero' => __('Request an invitation'), 'label' => __('Request an invitation'), 'text' => __('Request an invitation or run :app on your own server.', ['app' => $app])],
        default => ['url' => route('login'), 'hero' => __('Sign in'), 'label' => __('Sign in'), 'text' => __('Got an invitation? Sign in with the email address it was sent to.')],
    };

    $faq = LandingFaq::items();

    // Structured data: only facts that are visible on this page, no ratings or invented details.
    $software = array_filter([
        '@type' => 'SoftwareApplication',
        '@id' => $canonical.'#app',
        'name' => $app,
        'description' => $description,
        'url' => $canonical,
        'applicationCategory' => 'LifestyleApplication',
        'operatingSystem' => 'Web browser (installable PWA)',
        'inLanguage' => array_keys($urls),
        'image' => $ogImage,
        'isAccessibleForFree' => true,
        'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
        'license' => 'https://www.gnu.org/licenses/agpl-3.0.html',
        'featureList' => array_merge(
            array_map(fn ($module) => $module->label().': '.$module->description(), $activeModules),
            array_column($features, 'title'),
        ),
        'sameAs' => $sourceUrl ? [$sourceUrl] : null,
    ]);

    $jsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebSite',
                '@id' => LandingPage::defaultUrl().'#website',
                'name' => $app,
                'url' => LandingPage::defaultUrl(),
                'inLanguage' => array_keys($urls),
            ],
            $software,
            [
                '@type' => 'FAQPage',
                '@id' => $canonical.'#faq',
                'inLanguage' => $locale,
                'about' => ['@id' => $canonical.'#app'],
                'isPartOf' => ['@id' => LandingPage::defaultUrl().'#website'],
                'mainEntity' => array_map(fn (array $item) => [
                    '@type' => 'Question',
                    'name' => $item['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
                ], $faq),
            ],
        ],
    ];
@endphp
<x-layouts.app :document-title="$title" :description="$description" :indexable="$indexed" wide>
    <x-slot:head>
        {{-- Guests only: app.js forgets any offline data left from a signed-in session. --}}
        <meta name="familyos-signed-out" content="1">
        @if ($indexed)
            <link rel="canonical" href="{{ $canonical }}">
            @foreach ($alternates as $code => $href)
                <link rel="alternate" hreflang="{{ $code }}" href="{{ $href }}">
            @endforeach
            @if ($xDefault = $seo->xDefaultUrl())
                <link rel="alternate" hreflang="x-default" href="{{ $xDefault }}">
            @endif
        @endif
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $app }}">
        <meta property="og:title" content="{{ $title }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:url" content="{{ $canonical }}">
        <meta property="og:image" content="{{ $ogImage }}">
        <meta property="og:image:alt" content="{{ $title }}">
        @unless ($seo->hasCustomOgImage())
            <meta property="og:image:width" content="{{ SeoSettings::DEFAULT_OG_IMAGE_WIDTH }}">
            <meta property="og:image:height" content="{{ SeoSettings::DEFAULT_OG_IMAGE_HEIGHT }}">
        @endunless
        <meta property="og:locale" content="{{ LandingPage::ogLocale($locale) }}">
        @foreach (array_keys($alternates) as $code)
            @if ($code !== $locale)
                <meta property="og:locale:alternate" content="{{ LandingPage::ogLocale($code) }}">
            @endif
        @endforeach
        <meta name="twitter:card" content="summary_large_image">
        {{-- Site verification (Google, Bing): codes are checked against [A-Za-z0-9_-] when saved and read. --}}
        @foreach ($seo->verificationTags() as $name => $code)
            <meta name="{{ $name }}" content="{{ $code }}">
        @endforeach
        <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) !!}</script>
    </x-slot:head>

    {{-- Hero: split screen, the message on the left, the app at work on the right --}}
    <section class="hero" aria-labelledby="hero-title">
        <div class="hero-copy">
            <p class="text-sm font-semibold text-canvas/80">{{ __('For mothers who keep track of everything') }}</p>
            <h1 id="hero-title" class="mt-3 text-4xl font-semibold tracking-tight text-balance sm:text-5xl">{{ __('You don’t have to think of everything alone') }}</h1>
            <p class="mt-4 max-w-xl text-lg text-pretty text-canvas/80">
                {{ __('Swimming bags, a call to the doctor, a present for Grandma: your family’s mental load often ends up with you. With :app it moves out of your head into a shared list, and everyone does their part.', ['app' => $app]) }}
            </p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="{{ $start['url'] }}" class="btn-on-brand">{{ $start['hero'] }}</a>
                <a href="#mental-load" class="btn-on-brand-quiet">{{ __('Learn more') }}</a>
            </div>
            <p class="mt-4 text-sm font-semibold">{{ __('Free of charge, without ads or a subscription.') }}</p>
            @if ($registration === 'closed')
                <p class="mt-2 text-sm text-canvas/80">{{ __('Registration is by invitation only for now.') }}</p>
            @endif
        </div>
        <div class="hero-stage">
            @include('landing-preview')
        </div>
    </section>

    {{-- The problem in the words of the people it is for, each thought with what the app does about it --}}
    <section id="mental-load" class="mt-10 scroll-mt-6 sm:mt-16" aria-labelledby="mental-load-title">
        <h2 id="mental-load-title" class="text-center text-2xl font-semibold text-balance">{{ __('Mental load: the work nobody sees') }}</h2>
        <p class="mx-auto mt-3 max-w-2xl text-center text-pretty text-muted">
            {{ __('Remembering, planning, asking again: mental load is the thinking behind everyday family life. It is on no list and often rests on one person, very often on Mum. :app makes it visible, so that you can share it.', ['app' => $app]) }}
        </p>
        <ul class="mt-6 grid gap-4 md:grid-cols-3">
            @foreach ($thoughts as $item)
                <li class="card">
                    <h3 class="text-lg font-semibold text-balance text-brand">{{ $item['thought'] }}</h3>
                    <p class="mt-2 text-pretty text-muted">{{ $item['answer'] }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- What works today: active modules from the registry, then the platform features --}}
    <section id="features" class="mt-10 scroll-mt-6 sm:mt-16" aria-labelledby="features-title">
        <h2 id="features-title" class="text-center text-2xl font-semibold">{{ __('What :app does today', ['app' => $app]) }}</h2>
        <ul class="mt-6 grid gap-4 sm:grid-cols-2">
            @foreach ($activeModules as $module)
                <li class="card flex gap-4" data-module="{{ $module->key() }}">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand">@include($module->icon())</span>
                    <div>
                        <h3 class="font-semibold">{{ $module->label() }}</h3>
                        <p class="mt-1 text-muted">{{ $module->description() }}</p>
                    </div>
                </li>
            @endforeach
            @foreach ($features as $feature)
                <li class="card flex gap-4">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $feature['icon'] !!}</svg>
                    </span>
                    <div>
                        <h3 class="font-semibold">{{ $feature['title'] }}</h3>
                        <p class="mt-1 text-muted">{{ $feature['text'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Planned modules (App\Modules\PlannedModules) --}}
    @if ($upcoming !== [])
        <section class="mt-6" aria-labelledby="upcoming-title">
            <h2 id="upcoming-title" class="text-center text-2xl font-semibold">{{ __('Coming soon') }}</h2>
            <ul class="mt-6 grid gap-4 sm:grid-cols-2">
                @foreach ($upcoming as $module)
                    <li class="card border-dashed" data-planned-module="{{ $module['key'] }}">
                        <h3 class="font-semibold">{{ $module['label'] }} <span class="ml-1 rounded-full bg-brand-soft px-2 py-0.5 align-middle text-xs font-medium text-brand-strong">{{ __('Planned') }}</span></h3>
                        <p class="mt-1 text-muted">{{ $module['description'] }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- How to get the app: host it yourself, or use this instance (depends on the registration mode) --}}
    <section id="get-started" class="mt-10 scroll-mt-6 sm:mt-16" aria-labelledby="get-started-title">
        <h2 id="get-started-title" class="text-center text-2xl font-semibold text-balance">{{ $registration === 'closed' ? __('Open source, your choice') : __('Two ways to :app', ['app' => $app]) }}</h2>
        <div @class(['mt-6 grid gap-4', 'sm:grid-cols-2' => $registration !== 'closed'])>
            @if ($registration !== 'closed')
                <div class="card flex flex-col" data-way="hosted">
                    <h3 class="text-lg font-semibold">{{ $start['label'] }}</h3>
                    <p class="mt-2 text-pretty text-muted">
                        {{ $registration === 'invite'
                            ? __('Use :app right here, without any setup. Fill in a short form; the invitation comes by email. Then you create your family and invite the others yourself.', ['app' => $app])
                            : __('Use :app right here, without any setup: enter your email, create your family and invite the others.', ['app' => $app]) }}
                    </p>
                    <p class="mt-auto pt-5"><a href="{{ $start['url'] }}" class="btn-primary">{{ $start['label'] }}</a></p>
                </div>
            @endif
            <div class="card flex flex-col" data-way="self-host">
                <h3 class="text-lg font-semibold">{{ __('Host it yourself') }}</h3>
                <p class="mt-2 text-pretty text-muted">{{ __('Run :app with Docker on your own server, a NAS or a Raspberry Pi. It is open source under the AGPL-3.0 licence and free of charge, and your data stays with you.', ['app' => $app]) }}</p>
                {{-- An own server guide (admin area) comes first; the handbook then has the details of this app. --}}
                @php($mainGuide = $serverGuideUrl ?? $guideUrl)
                <div class="mt-auto flex flex-col items-center gap-3 pt-5">
                    @if ($mainGuide)
                        <a href="{{ $mainGuide }}" class="btn-secondary" rel="noopener">{{ __('Open the guide') }}</a>
                    @endif
                    @if ($serverGuideUrl && $guideUrl)
                        <a href="{{ $guideUrl }}" class="text-link text-sm" rel="noopener">{{ __('Settings for :app', ['app' => $app]) }}</a>
                    @endif
                    @if ($sourceUrl)
                        <a href="{{ $sourceUrl }}" class="text-link text-sm" rel="noopener">{{ __('View the source code') }}</a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Frequently asked questions (App\Support\LandingFaq), always open: also for search engines and AI assistants --}}
    <section id="faq" class="mt-10 sm:mt-16 scroll-mt-6" aria-labelledby="faq-title">
        <h2 id="faq-title" class="text-center text-2xl font-semibold">{{ __('Frequently asked questions') }}</h2>
        <div class="card mx-auto mt-6 max-w-3xl divide-y divide-line">
            @foreach ($faq as $item)
                <div class="py-4 first:pt-0 last:pb-0">
                    <h3 class="font-semibold">{{ $item['question'] }}</h3>
                    <p class="mt-1 text-pretty text-muted">{{ $item['answer'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Closing call to action --}}
    <section class="py-10 text-center sm:py-14">
        <h2 class="text-2xl font-semibold">{{ __('Ready to share the mental load?') }}</h2>
        <p class="mt-2 text-muted">
            {{ $start['text'] }}
        </p>
        <div class="mx-auto mt-6 max-w-xs">
            <a href="{{ $start['url'] }}" class="btn-primary">{{ $start['label'] }}</a>
        </div>
    </section>

    <footer class="border-t border-line pt-6 text-center text-sm text-muted">
        <nav aria-label="{{ __('Language') }}" class="flex flex-wrap justify-center gap-4">
            @foreach (config('familyos.locales') as $code => $name)
                <a href="{{ LandingPage::url($code) }}" lang="{{ $code }}" hreflang="{{ $code }}"
                   @class(['font-semibold text-ink' => $locale === $code, 'hover:text-ink' => $locale !== $code])
                   @if ($locale === $code) aria-current="true" @endif>{{ $name }}</a>
            @endforeach
        </nav>
    </footer>
</x-layouts.app>
