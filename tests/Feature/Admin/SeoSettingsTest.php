<?php

use App\Filament\Pages\SeoSettingsPage;
use App\Filament\Widgets\SeoOverviewWidget;
use App\Models\User;
use App\Services\Seo\SeoSettings;
use App\Support\AdminArea;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function seoAdmin(): User
{
    $admin = User::factory()->create(['is_admin' => true]);
    $admin->passkeys()->create(['name' => 'Test device', 'credential_id' => Str::random(32), 'credential' => ['test' => true]]);

    return $admin;
}

/** @param  array<string, mixed>  $data */
function saveSeo(array $data): void
{
    app(SeoSettings::class)->update($data + ['indexed_locales' => ['en', 'de', 'fr', 'es']]);
}

it('shows the SEO page and the dashboard overview to admins', function () {
    $this->actingAs(seoAdmin())->withSession([AdminArea::PASSKEY_VERIFIED => true]);

    $this->get('/verwaltung/seo')->assertOk()->assertSee('SEO settings')->assertSee('Always excluded (cannot be changed)');
    $this->get('/verwaltung')->assertOk()->assertSeeLivewire(SeoOverviewWidget::class);
});

it('keeps the SEO page for admins only', function () {
    $user = User::factory()->create();
    $user->passkeys()->create(['name' => 'Test device', 'credential_id' => Str::random(32), 'credential' => ['test' => true]]);

    $this->actingAs($user)->withSession([AdminArea::PASSKEY_VERIFIED => true])->get('/verwaltung/seo')->assertForbidden();
    expect(SeoSettingsPage::canAccess())->toBeFalse();
});

it('uses the defaults from the code when nothing is set', function () {
    $html = (string) $this->get('/de')->assertOk()->getContent();

    expect($html)
        ->toContain('<title>Mental Load teilen: kostenlose Aufgaben-App · '.config('app.name').'</title>')
        ->toContain('property="og:image" content="'.url(SeoSettings::DEFAULT_OG_IMAGE).'"');

    $this->get('/sitemap.xml')->assertOk()->assertSee('<loc>'.url('/fr').'</loc>', false);
});

it('saves titles and descriptions per language for the landing page', function () {
    $this->actingAs(seoAdmin())->withSession([AdminArea::PASSKEY_VERIFIED => true]);

    Livewire::test(SeoSettingsPage::class)
        ->fillForm([
            'titles' => ['de' => 'Familien-App für Erika Mustermann'],
            'descriptions' => ['de' => 'Aufgaben teilen und abhaken.'],
            'indexed_locales' => ['en', 'de', 'fr', 'es'],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    auth()->logout();

    $this->get('/de')->assertOk()
        ->assertSee('<title>Familien-App für Erika Mustermann</title>', false)
        ->assertSee('<meta name="description" content="Aufgaben teilen und abhaken.">', false)
        ->assertSee('property="og:title" content="Familien-App für Erika Mustermann"', false);

    // Other languages keep the default.
    $this->get('/fr')->assertOk()->assertDontSee('Erika Mustermann');
});

it('drops a language from the sitemap and hreflang and marks it noindex', function () {
    saveSeo(['indexed_locales' => ['en', 'de']]);

    $xml = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
    $doc = simplexml_load_string($xml);
    expect($doc->url)->toHaveCount(2)->and($xml)->not->toContain(url('/fr'));

    $this->get('/en')->assertOk()->assertDontSee('rel="alternate" hreflang="fr"', false)->assertSee('rel="alternate" hreflang="de"', false);
    $this->get('/fr')->assertOk()->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('rel="canonical"', false);
});

it('always keeps admin area, API and app out of robots.txt', function () {
    saveSeo(['robots_extra' => "User-agent: ExampleBot\nDisallow: /"]);

    $robots = (string) $this->get('/robots.txt')->assertOk()->getContent();

    expect($robots)
        ->toContain('Disallow: /verwaltung')
        ->toContain('Disallow: /admin')
        ->toContain('Disallow: /api/')
        ->toContain('Disallow: /tasks')
        ->toContain('Disallow: /family')
        ->toContain("User-agent: ExampleBot\nDisallow: /")
        ->toContain('Sitemap: '.url('/sitemap.xml'));

    // The fixed rules come first.
    expect(strpos($robots, 'Disallow: /verwaltung'))->toBeLessThan(strpos($robots, 'ExampleBot'));
});

it('rejects robots.txt rules that would open a protected area', function (string $rules) {
    expect(fn () => saveSeo(['robots_extra' => $rules]))->toThrow(ValidationException::class);
    expect(app(SeoSettings::class)->robotsExtra())->toBeNull();
})->with([
    'admin area' => ["User-agent: *\nAllow: /verwaltung"],
    'admin subpath' => ['Allow: /verwaltung/users'],
    'api' => ['Allow: /api/tasks'],
    'app page' => ['Allow: /tasks'],
    'wildcard' => ['Allow: /*'],
    'unknown directive' => ['Noindex: /'],
    'html' => ['<script>alert(1)</script>'],
]);

it('shows robots.txt errors in the admin form', function () {
    $this->actingAs(seoAdmin())->withSession([AdminArea::PASSKEY_VERIFIED => true]);

    Livewire::test(SeoSettingsPage::class)
        ->fillForm(['robots_extra' => 'Allow: /verwaltung'])
        ->call('save')
        ->assertHasFormErrors(['robots_extra']);
});

it('serves an own llms.txt and falls back to the generated one', function () {
    saveSeo(['llms' => "# Family Mustermann\n\nOwn text."]);
    $this->get('/llms.txt')->assertOk()->assertSee('Own text.')->assertDontSee('## Modules available today');

    saveSeo(['llms' => '']);
    $this->get('/llms.txt')->assertOk()->assertSee('## Modules available today');
});

it('serves the uploaded Open Graph image and uses it on the landing page', function () {
    Storage::fake(SeoSettings::OG_DISK);
    $path = UploadedFile::fake()->createWithContent('share.png', (string) file_get_contents(public_path('icons/icon-192.png')))->store(SeoSettings::OG_DIRECTORY, SeoSettings::OG_DISK);

    saveSeo(['og_image' => $path]);

    $this->get('/en')->assertOk()
        ->assertSee('property="og:image" content="'.route('seo.og-image').'"', false)
        ->assertSee('content="summary_large_image"', false);
    $this->get('/og-image')->assertOk()->assertHeader('Content-Type', 'image/png');

    // Removing it deletes the file and goes back to the social preview.
    saveSeo(['og_image' => null]);
    Storage::disk(SeoSettings::OG_DISK)->assertMissing($path);
    $this->get('/og-image')->assertNotFound();
    $this->get('/en')->assertSee('property="og:image" content="'.url(SeoSettings::DEFAULT_OG_IMAGE).'"', false);
});

it('only accepts image paths it stored itself', function (string $path) {
    expect(fn () => saveSeo(['og_image' => $path]))->toThrow(ValidationException::class);
})->with(['../.env', 'seo/../../.env', '/etc/passwd', 'seo/x.php', 'other/x.png']);

it('limits the length of titles and descriptions', function () {
    expect(fn () => saveSeo(['titles' => ['en' => str_repeat('a', SeoSettings::TITLE_MAX + 1)]]))->toThrow(ValidationException::class);
    expect(fn () => saveSeo(['descriptions' => ['en' => str_repeat('a', SeoSettings::DESCRIPTION_MAX + 1)]]))->toThrow(ValidationException::class);
});

it('escapes titles on the landing page', function () {
    saveSeo(['titles' => ['en' => '<script>alert(1)</script>']]);

    $this->get('/en')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
});

it('adds the site verification meta tags to every landing page', function () {
    saveSeo(['verification' => [
        'google' => 'example-google_Code123',
        'bing' => '<meta name="msvalidate.01" content="EXAMPLE0123456789ABCDEF" />',
    ]]);

    foreach (['/en', '/de', '/fr', '/es'] as $path) {
        $this->get($path)->assertOk()
            ->assertSee('<meta name="google-site-verification" content="example-google_Code123">', false)
            ->assertSee('<meta name="msvalidate.01" content="EXAMPLE0123456789ABCDEF">', false);
    }

    // Only the bare code is stored, also when the whole tag was pasted.
    expect(app(SeoSettings::class)->formState()['verification'])
        ->toBe(['google' => 'example-google_Code123', 'bing' => 'EXAMPLE0123456789ABCDEF']);
});

it('leaves the verification tags out until a code is set', function () {
    saveSeo(['verification' => ['google' => '', 'bing' => null]]);

    $this->get('/en')->assertOk()
        ->assertDontSee('google-site-verification', false)
        ->assertDontSee('msvalidate.01', false);
});

it('rejects verification codes that are not plain tokens', function (string $input) {
    expect(fn () => saveSeo(['verification' => ['bing' => $input]]))->toThrow(ValidationException::class);

    $this->get('/en')->assertOk()->assertDontSee('msvalidate.01', false);
})->with([
    '"><script>alert(1)</script>',
    'abc def',
    'abc"onload="x',
    '<meta name="msvalidate.01" content="a&quot;b">',
    // A Google tag pasted into the Bing field.
    '<meta name="google-site-verification" content="example123">',
]);

it('validates verification codes in the admin form', function () {
    $this->actingAs(seoAdmin())->withSession([AdminArea::PASSKEY_VERIFIED => true]);

    Livewire::test(SeoSettingsPage::class)
        ->fillForm(['verification' => ['google' => 'not valid!'], 'indexed_locales' => ['en']])
        ->call('save')
        ->assertHasFormErrors(['verification.google']);

    Livewire::test(SeoSettingsPage::class)
        ->fillForm(['verification' => ['bing' => '<meta name="msvalidate.01" content="EXAMPLE0123456789ABCDEF" />'], 'indexed_locales' => ['en']])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(SeoSettings::class)->verification('bing'))->toBe('EXAMPLE0123456789ABCDEF');
});
