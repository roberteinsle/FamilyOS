<?php

use App\Models\User;
use App\Modules\ModuleRegistry;
use App\Modules\Tasks\TasksModule;

it('shows the landing page to guests on /', function () {
    $this->get('/')
        ->assertOk()
        ->assertViewIs('landing')
        ->assertSee(route('login'), false)
        ->assertSee('Get things done together as a family')
        ->assertDontSee('noindex', false);
});

it('keeps the dashboard for signed-in users', function () {
    $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('family.create'));
});

it('lists the active modules from the registry and the planned ones as coming soon', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('data-module="tasks"', false)
        ->assertSee(app(ModuleRegistry::class)->active()[0]->description())
        ->assertSee('data-planned-module="shopping"', false)
        ->assertSee('data-planned-module="recipes"', false);
});

it('drops a planned module from "coming soon" once it is active', function () {
    config(['familyos.modules' => ['tasks', 'shopping']]);
    app(ModuleRegistry::class)->register(new class extends TasksModule
    {
        public function key(): string
        {
            return 'shopping';
        }
    });

    $this->get('/')->assertOk()->assertDontSee('data-planned-module="shopping"', false)->assertSee('data-module="shopping"', false);
});

it('invites to register when registration is open', function () {
    config(['familyos.registration_open' => true]);

    $this->get('/')->assertOk()->assertSee('Get started')->assertSee('Create your family')
        ->assertDontSee('Registration is by invitation only for now.');
});

it('says registration is by invitation when it is closed', function () {
    config(['familyos.registration_open' => false]);

    $this->get('/')->assertOk()->assertSee('Registration is by invitation only for now.')->assertDontSee('Get started');
});

it('is translated into every UI language', function (string $locale, string $headline) {
    $this->get('/?lang='.$locale)->assertOk()->assertSee('<html lang="'.$locale.'"', false)->assertSee($headline);
})->with([
    ['de', 'Gemeinsam als Familie mehr schaffen'],
    ['fr', 'Avancer ensemble, en famille'],
    ['es', 'Hacer las cosas juntos, en familia'],
]);

it('has canonical, hreflang, Open Graph and JSON-LD for search engines', function () {
    $html = $this->get('/?lang=de')->assertOk()->getContent();

    expect($html)
        ->toContain('<link rel="canonical" href="'.url('/').'?lang=de">')
        ->toContain('hreflang="en" href="'.url('/').'"')
        ->toContain('hreflang="fr" href="'.url('/').'?lang=fr"')
        ->toContain('hreflang="x-default"')
        ->toContain('<meta name="description"')
        ->toContain('property="og:locale" content="de_DE"')
        ->toContain('"@type":"SoftwareApplication"');

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', (string) $html, $match);
    expect(json_decode($match[1], true, flags: JSON_THROW_ON_ERROR))->toMatchArray(['name' => config('app.name')]);
});

it('only links the source code when an https URL is configured', function () {
    config(['familyos.source_url' => null]);
    $this->get('/')->assertDontSee('View the source code');

    config(['familyos.source_url' => 'javascript:alert(1)']);
    $this->get('/')->assertDontSee('javascript:alert', false);

    config(['familyos.source_url' => 'https://example.com/familyos']);
    $this->get('/')->assertSee('href="https://example.com/familyos"', false);
});

it('keeps the app, sign-in, API and admin out of search engines', function () {
    $this->get('/')->assertHeaderMissing('X-Robots-Tag');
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
        ->assertHeaderMissing('X-Robots-Tag');
});

it('serves a sitemap with every language version of the landing page', function () {
    $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();

    $doc = simplexml_load_string((string) $xml);
    expect($doc)->not->toBeFalse()->and($doc->url)->toHaveCount(4)
        ->and((string) $xml)->toContain('<loc>'.url('/').'?lang=es</loc>');
});

it('serves llms.txt in English with the modules', function () {
    $this->withHeader('Accept-Language', 'de')->get('/llms.txt')
        ->assertOk()
        ->assertSee('# '.config('app.name'))
        ->assertSee('Tasks: Create tasks')
        ->assertSee('Shopping list:')
        ->assertHeaderMissing('X-Robots-Tag');
});
