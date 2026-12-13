<?php

use App\Mail\MagicLinkMail;
use App\Models\LegalPage;

function legalPage(string $type, string $locale = 'en', string $content = '## Operator'): LegalPage
{
    return LegalPage::create(['type' => $type, 'locale' => $locale, 'content' => $content]);
}

it('shows no legal links when nothing is configured', function () {
    $this->get('/login')->assertOk()->assertDontSee(__('Imprint'))->assertDontSee('/legal/');
});

it('links the legal pages written in the admin area in the footer', function () {
    legalPage('imprint');
    legalPage('privacy');

    $this->get('/login')
        ->assertSee(route('legal.show', 'imprint'))
        ->assertSee(route('legal.show', 'privacy'))
        ->assertDontSee(route('legal.show', 'terms'));
});

it('prefers an external URL from the config', function () {
    config(['familyos.instance.imprint_url' => 'https://example.com/imprint']);

    $this->get('/login')->assertSee('https://example.com/imprint');
    $this->get('/legal/imprint')->assertRedirect('https://example.com/imprint');
});

it('ignores configured URLs that are not http(s)', function () {
    config(['familyos.instance.imprint_url' => 'javascript:alert(1)']);

    $this->get('/login')->assertDontSee('javascript:alert(1)', false);
    $this->get('/legal/imprint')->assertNotFound();
});

it('shows a legal page in the visitor language with English as fallback', function () {
    legalPage('privacy', 'en', '## Privacy in English');
    legalPage('privacy', 'de', '## Datenschutz auf Deutsch');

    $this->withHeader('Accept-Language', 'de')->get('/legal/privacy')->assertOk()->assertSee('Datenschutz auf Deutsch');
    $this->withHeader('Accept-Language', 'fr')->get('/legal/privacy')->assertOk()->assertSee('Privacy in English')
        ->assertSee(__('This page is not available in your language yet.', [], 'fr'));
});

it('escapes HTML in legal pages', function () {
    legalPage('terms', 'en', "Hello <script>alert(1)</script>\n\n[click](javascript:alert(2))");

    $this->get('/legal/terms')->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('javascript:alert(2)', false);
});

it('answers 404 for unknown or missing legal pages', function () {
    $this->get('/legal/imprint')->assertNotFound();
    $this->get('/legal/cookies')->assertNotFound();
});

it('puts the legal links into mails', function () {
    legalPage('imprint');

    $html = (new MagicLinkMail('https://example.com/login/'.str_repeat('a', 64), false, 15))->render();

    expect($html)->toContain(route('legal.show', 'imprint'));
});

it('shows the instance notice on every page', function () {
    config(['familyos.instance.notice' => 'Maintenance on Saturday <b>8 pm</b>']);

    $this->get('/login')->assertSee('Maintenance on Saturday &lt;b&gt;8 pm&lt;/b&gt;', false);
});

it('describes the instance publicly through the API', function () {
    config([
        'familyos.instance.operator' => 'Erika Mustermann',
        'familyos.instance.contact_email' => 'hello@example.com',
        'familyos.registration_open' => true,
    ]);
    legalPage('privacy');

    $this->getJson('/api/instance')
        ->assertOk()
        ->assertJsonPath('data.name', config('app.name'))
        ->assertJsonPath('data.operator', 'Erika Mustermann')
        ->assertJsonPath('data.contact_email', 'hello@example.com')
        ->assertJsonPath('data.registration_open', true)
        ->assertJsonPath('data.legal.privacy', route('legal.show', 'privacy'))
        ->assertJsonPath('data.modules.0.key', 'tasks')
        ->assertJsonMissingPath('data.push.private_key');
});

it('never exposes the VAPID private key', function () {
    config(['familyos.push.public_key' => 'public-key-value', 'familyos.push.private_key' => 'private-key-value']);

    $this->getJson('/api/instance')
        ->assertJsonPath('data.push.web_push', true)
        ->assertJsonPath('data.push.vapid_public_key', 'public-key-value')
        ->assertDontSee('private-key-value');
});
