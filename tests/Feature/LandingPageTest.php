<?php

use App\Models\User;
use App\Modules\ModuleRegistry;
use App\Modules\Tasks\TasksModule;
use App\Services\Seo\SeoSettings;
use App\Support\LandingFaq;

it('shows the landing page to guests on /en', function () {
    $this->get('/en')
        ->assertOk()
        ->assertViewIs('landing')
        ->assertSee(route('login'), false)
        ->assertSee('You don’t have to think of everything alone')
        ->assertSee('Free of charge')
        ->assertDontSee('noindex', false);
});

it('keeps the dashboard for signed-in users', function () {
    $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('family.create'));
});

it('sends signed-in users from the landing page to their dashboard', function () {
    $this->actingAs(User::factory()->create())->get('/de')->assertRedirect(route('home'));
});

it('sends guests on / to the landing page in their language', function () {
    $this->get('/')->assertStatus(302)->assertRedirect(url('/en'))->assertHeader('Vary', 'Accept-Language, Cookie');
    $this->withHeader('Accept-Language', 'de-DE,de;q=0.9')->get('/')->assertStatus(302)->assertRedirect(url('/de'));
    $this->withHeader('Accept-Language', 'it-IT')->get('/')->assertRedirect(url('/en'));
});

it('remembers the language a guest opened last', function () {
    $this->get('/fr')->assertOk();

    $this->get('/')->assertRedirect(url('/fr'));
    $this->get('/login')->assertSee('<html lang="fr"', false);
});

it('moves old ?lang= links permanently to the language path', function (string $locale) {
    $this->get('/?lang='.$locale)->assertStatus(301)->assertRedirect(url('/'.$locale));
})->with(['en', 'de', 'fr', 'es']);

it('ignores unknown languages in old links and paths', function () {
    $this->get('/?lang=it')->assertStatus(302)->assertRedirect(url('/en'));
    $this->get('/it')->assertNotFound();
});

it('lists the active modules from the registry and the planned ones as coming soon', function () {
    $this->get('/en')
        ->assertOk()
        ->assertSee('data-module="tasks"', false)
        ->assertSee(app(ModuleRegistry::class)->active()[0]->description())
        ->assertSee('data-module="shopping"', false)
        ->assertSee('data-module="recipes"', false)
        ->assertSee('data-planned-module="meal-plan"', false);
});

it('drops a planned module from "coming soon" once it is active', function () {
    config(['familyos.modules' => ['tasks', 'meal-plan']]);
    app(ModuleRegistry::class)->register(new class extends TasksModule
    {
        public function key(): string
        {
            return 'meal-plan';
        }
    });

    $this->get('/en')->assertOk()->assertDontSee('data-planned-module="meal-plan"', false)->assertSee('data-module="meal-plan"', false);
});

it('invites to register when registration is open', function () {
    config(['familyos.registration_mode' => 'open']);

    $this->get('/en')->assertOk()->assertSee('Get started')->assertSee('Create your family')
        ->assertDontSee('Registration is by invitation only for now.');
});

it('says registration is by invitation when it is closed', function () {
    config(['familyos.registration_mode' => 'closed']);

    $this->get('/en')->assertOk()->assertSee('Registration is by invitation only for now.')->assertDontSee('Get started');
});

it('offers two ways when people can ask for an invitation', function (string $locale, string $title, string $action) {
    config(['familyos.registration_mode' => 'invite', 'familyos.source_url' => 'https://github.com/example/familyos']);

    $this->get('/'.$locale)->assertOk()
        ->assertSee($title)
        ->assertSee($action)
        ->assertSee('href="'.route('access-request.create').'"', false)
        ->assertSee('href="https://github.com/example/familyos/wiki/Self-hosting"', false)
        ->assertSee('data-way="hosted"', false)
        ->assertSee('data-way="self-host"', false);
})->with([
    ['en', 'Two ways to', 'Request an invitation'],
    ['de', 'Zwei Wege zu', 'Einladung anfragen'],
    ['fr', 'Deux façons d’utiliser', 'Demander une invitation'],
    ['es', 'Dos formas de usar', 'Solicitar una invitación'],
]);

it('is translated into every UI language', function (string $locale, string $headline) {
    $this->get('/'.$locale)->assertOk()->assertSee('<html lang="'.$locale.'"', false)->assertSee($headline);
})->with([
    ['de', 'Du musst nicht allein an alles denken'],
    ['fr', 'Vous n’avez pas à penser à tout toute seule'],
    ['es', 'No tienes que pensar en todo tú sola'],
]);

it('explains the mental load in every UI language', function (string $locale, string $title) {
    $this->get('/'.$locale)->assertOk()->assertSee('id="mental-load"', false)->assertSee($title);
})->with([
    ['en', 'Mental load: the work nobody sees'],
    ['de', 'Mental Load: die Arbeit, die keiner sieht'],
    ['fr', 'La charge mentale : le travail que personne ne voit'],
    ['es', 'Carga mental: el trabajo que nadie ve'],
]);

it('shows the app preview in the hero as one translated image', function (string $locale, string $task, string $push) {
    $this->get('/'.$locale)->assertOk()
        ->assertSee('class="hero-phone" role="img"', false)
        ->assertSee($task)
        ->assertSee($push);
})->with([
    ['en', 'Take out the rubbish', 'Mia finished a task'],
    ['de', 'Müll rausbringen', 'Mia hat eine Aufgabe erledigt'],
    ['fr', 'Sortir les poubelles', 'Mia a terminé une tâche'],
    ['es', 'Sacar la basura', 'Mia ha terminado una tarea'],
]);

it('has canonical, hreflang, Open Graph and JSON-LD for search engines', function () {
    $html = $this->get('/de')->assertOk()->getContent();

    expect($html)
        ->toContain('<link rel="canonical" href="'.url('/de').'">')
        ->toContain('hreflang="en" href="'.url('/en').'"')
        ->toContain('hreflang="fr" href="'.url('/fr').'"')
        ->toContain('hreflang="x-default" href="'.url('/').'"')
        ->toContain('<meta property="og:url" content="'.url('/de').'">')
        ->not->toContain('?lang=')
        ->toContain('<meta name="description"')
        ->toContain('property="og:locale" content="de_DE"')
        ->toContain('"@type":"SoftwareApplication"');

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', (string) $html, $match);
    $graph = collect(json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['@graph'])->keyBy('@type');
    expect($graph->keys()->all())->toBe(['WebSite', 'SoftwareApplication', 'FAQPage'])
        ->and($graph['SoftwareApplication'])->toMatchArray(['name' => config('app.name'), 'url' => url('/de')])
        ->and($graph['SoftwareApplication']['offers']['price'])->toBe('0');
});

it('answers the same questions on the page and in the structured data', function (string $locale, string $question) {
    $html = (string) $this->get('/'.$locale)->assertOk()->assertSee($question)->getContent();

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match);
    $faq = collect(json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['@graph'])->firstWhere('@type', 'FAQPage');

    expect($faq['inLanguage'])->toBe($locale)->and($faq['mainEntity'])->toHaveCount(count(LandingFaq::items()));
    foreach ($faq['mainEntity'] as $item) {
        expect($html)->toContain('>'.e($item['name']).'</h3>')->toContain('>'.e($item['acceptedAnswer']['text']).'</p>');
    }
})->with([
    ['en', 'What does '],
    ['de', 'Können Kinder mitmachen?'],
    ['fr', 'Les enfants peuvent-ils participer ?'],
    ['es', '¿Pueden participar los niños?'],
]);

it('describes the default preview image with its real size', function () {
    [$width, $height] = getimagesize(public_path(SeoSettings::DEFAULT_OG_IMAGE));

    $this->get('/en')
        ->assertSee('property="og:image:width" content="'.$width.'"', false)
        ->assertSee('property="og:image:height" content="'.$height.'"', false)
        ->assertSee('property="og:image:alt"', false);
});

it('only links the source code when an https URL is configured', function () {
    config(['familyos.source_url' => null]);
    $this->get('/en')->assertDontSee('View the source code');

    config(['familyos.source_url' => 'javascript:alert(1)']);
    $this->get('/en')->assertDontSee('javascript:alert', false);

    config(['familyos.source_url' => 'https://example.com/familyos']);
    $this->get('/en')->assertSee('href="https://example.com/familyos"', false);
});

it('keeps the app, sign-in, API and admin out of search engines', function () {
    $this->get('/en')->assertHeaderMissing('X-Robots-Tag');
    $this->get('/de')->assertHeaderMissing('X-Robots-Tag');
    $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('noindex', false);
    $this->getJson('/api/modules')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('serves robots.txt with the sitemap and the private areas disallowed', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('Sitemap: '.url('/sitemap.xml'))
        ->assertSee('Disallow: /admin')
        ->assertSee('Disallow: /verwaltung')
        ->assertSee('Disallow: /api/')
        ->assertSee('Disallow: /login/')
        ->assertSee('Allow: /de$')
        ->assertHeaderMissing('X-Robots-Tag');
});

it('serves a sitemap with every language version of the landing page', function () {
    $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();

    $doc = simplexml_load_string((string) $xml);
    expect($doc)->not->toBeFalse()->and($doc->url)->toHaveCount(4)
        ->and((string) $xml)->toContain('<loc>'.url('/es').'</loc>')
        ->toContain('hreflang="x-default" href="'.url('/').'"')
        ->not->toContain('?lang=');
});

it('serves llms.txt in English with the modules', function () {
    $this->withHeader('Accept-Language', 'de')->get('/llms.txt')
        ->assertOk()
        ->assertSee('# '.config('app.name'))
        ->assertSee('Tasks: Create tasks')
        ->assertSee('Shopping: One shared shopping list')
        ->assertSee('Price: free of charge')
        ->assertSee('### Can children take part?')
        ->assertHeaderMissing('X-Robots-Tag');
});
