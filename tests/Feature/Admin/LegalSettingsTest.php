<?php

use App\Filament\Pages\LegalSettingsPage;
use App\Models\LegalPage;
use App\Models\User;
use App\Services\Instance\InstanceService;
use App\Services\Instance\LegalSettings;
use App\Support\AdminArea;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function legalAdmin(array $attributes = []): User
{
    $admin = User::factory()->create(['is_admin' => true] + $attributes);
    $admin->passkeys()->create(['name' => 'Test device', 'credential_id' => Str::random(32), 'credential' => ['test' => true]]);

    return $admin;
}

/** @return array<string, mixed> */
function legalDetails(array $overrides = []): array
{
    return $overrides + [
        'name' => 'Erika Mustermann',
        'street' => 'Musterstraße 1',
        'postcode_city' => '12345 Musterstadt',
        'email' => 'hello@example.com',
        'log_retention_days' => 14,
    ];
}

it('shows the legal page in German to a German admin', function () {
    $this->actingAs(legalAdmin(['locale' => 'de']))->withSession([AdminArea::PASSKEY_VERIFIED => true]);

    $this->get('/verwaltung/legal')->assertOk()
        ->assertSee('Impressum und Datenschutz')
        ->assertSee('Name bzw. Firma mit Rechtsform')
        ->assertSee('Impressum neu erzeugen')
        ->assertSee('Datenschutzerklärung neu erzeugen')
        ->assertSee('ersetzen keine Rechtsberatung');

    // The whole admin area follows the admin's language, not only this page.
    $this->get('/verwaltung')->assertOk()->assertSee('Zurück zur App');
});

it('keeps the legal page for admins only', function () {
    $user = User::factory()->create();
    $user->passkeys()->create(['name' => 'Test device', 'credential_id' => Str::random(32), 'credential' => ['test' => true]]);

    $this->actingAs($user)->withSession([AdminArea::PASSKEY_VERIFIED => true])->get('/verwaltung/legal')->assertForbidden();
    expect(LegalSettingsPage::canAccess())->toBeFalse();
});

it('saves the details once and generates the imprint in every language', function () {
    $this->actingAs(legalAdmin())->withSession([AdminArea::PASSKEY_VERIFIED => true]);

    Livewire::test(LegalSettingsPage::class)
        ->fillForm(legalDetails([
            'represented_by' => 'Max Mustermann',
            'phone' => '+49 30 1234567',
            'vat_id' => 'DE123456789',
            'imprint_outro' => '## Bildnachweise'."\n\nFotos: Beispiel",
        ]))
        ->call('generate', 'imprint')
        ->assertHasNoFormErrors();

    expect(LegalPage::where('type', 'imprint')->pluck('locale')->sort()->values()->all())->toBe(['de', 'en', 'es', 'fr']);

    $this->withHeader('Accept-Language', 'de')->get('/legal/imprint')->assertOk()
        ->assertSee('Angaben gemäß § 5 DDG')
        ->assertSee('Erika Mustermann')
        ->assertSee('Musterstraße 1')
        ->assertSee('Vertreten durch: Max Mustermann')
        ->assertSee('href="mailto:hello%40example.com"', false)
        ->assertSee('href="tel:+49301234567"', false)
        ->assertSee('DE123456789')
        ->assertSee('<h2>Bildnachweise</h2>', false)
        ->assertSee('nicht verpflichtet, an Streitbeilegungsverfahren');

    $this->withHeader('Accept-Language', 'fr')->get('/legal/imprint')->assertOk()->assertSee('Informations selon le § 5 DDG');
    $this->withHeader('Accept-Language', 'es')->get('/legal/imprint')->assertOk()->assertSee('Información según el § 5 DDG');
    $this->withHeader('Accept-Language', 'en')->get('/legal/imprint')->assertOk()->assertSee('Information according to § 5 DDG');

    // Optional parts that were left empty do not appear.
    expect(LegalPage::where('type', 'imprint')->where('locale', 'de')->value('content'))
        ->not->toContain('Registereintrag')
        ->not->toContain('Aufsichtsbehörde')
        ->not->toContain('MStV');
});

it('needs the required details before anything is generated', function () {
    $this->actingAs(legalAdmin())->withSession([AdminArea::PASSKEY_VERIFIED => true]);

    Livewire::test(LegalSettingsPage::class)
        ->fillForm(['name' => 'Erika Mustermann', 'email' => 'no-email'])
        ->call('generate', 'privacy')
        ->assertHasFormErrors(['street' => 'required', 'postcode_city' => 'required', 'email' => 'email', 'log_retention_days' => 'required']);

    expect(LegalPage::count())->toBe(0);
    expect(fn () => app(LegalSettings::class)->generate('privacy'))->toThrow(ValidationException::class);
});

it('covers what FamilyOS really processes in the privacy policy', function () {
    config(['familyos.push.public_key' => 'public', 'familyos.push.private_key' => 'private']);
    $settings = app(LegalSettings::class);
    $settings->update(legalDetails([
        'hosting_provider' => "Beispiel Hosting GmbH\nHauptstraße 5, 10115 Berlin",
        'mail_provider' => 'Amazon Web Services EMEA SARL (Amazon SES)',
        'cdn_provider' => 'Beispiel CDN Inc.',
        'backup_retention_days' => 30,
        'privacy_outro' => 'Eigener Abschnitt am Ende.',
    ]));

    $settings->generate('privacy');
    $de = (string) LegalPage::where('type', 'privacy')->where('locale', 'de')->value('content');

    expect($de)
        ->toContain('Beispiel Hosting GmbH')
        ->toContain('Auftragsverarbeitung')
        ->toContain('nach 14 Tagen gelöscht')
        ->toContain('Sicherungen: 30 Tage')
        ->toContain('Anmeldelink per E-Mail')
        ->toContain('Passkey')
        ->toContain('Push-Benachrichtigungen')
        ->toContain('Amazon SES')
        ->toContain('Beispiel CDN Inc\\.')
        ->toContain('Fotos')
        ->toContain('eigenes E-Mail-Konto')
        ->toContain('exportieren')
        ->toContain('Art. 15 bis 21 DSGVO');

    // Own text closes the page (the date follows below it on the page).
    expect(trim($de))->toEndWith('Eigener Abschnitt am Ende.');

    // Without web push the section is left out.
    config(['familyos.push.public_key' => null, 'familyos.push.private_key' => null]);
    expect($settings->render('privacy', 'en'))->not->toContain('Push notifications');
});

it('generates the terms of use with the operator details', function () {
    app(LegalSettings::class)->update(legalDetails());
    app(LegalSettings::class)->generate('terms');

    $this->withHeader('Accept-Language', 'de')->get('/legal/terms')->assertOk()
        ->assertSee('Erika Mustermann')
        ->assertSee('mailto:hello%40example.com', false);
    expect(app(InstanceService::class)->legalLinks())->toHaveKey('terms');
});

it('escapes HTML and Markdown in the details', function () {
    app(LegalSettings::class)->update(legalDetails([
        'name' => '<script>alert(1)</script> *Mustermann* [click](javascript:alert(2))',
        'imprint_intro' => '<img src=x onerror=alert(3)> **Willkommen**',
    ]));
    app(LegalSettings::class)->generate('imprint');

    $html = (string) $this->get('/legal/imprint')->assertOk()->getContent();

    expect($html)
        ->not->toContain('<script>alert(1)')
        ->not->toContain('<img src=x')
        ->not->toContain('href="javascript')
        ->not->toContain('<em>Mustermann</em>')
        ->toContain('*Mustermann*')
        ->toContain('<strong>Willkommen</strong>');
});

it('replaces the pages when they are generated again', function () {
    $settings = app(LegalSettings::class);
    $settings->update(legalDetails());
    $settings->generate('imprint');

    $settings->update(legalDetails(['name' => 'Familie Mustermann e. V.']));
    $settings->generate('imprint');

    expect(LegalPage::where('type', 'imprint')->count())->toBe(4)
        ->and(LegalPage::where('type', 'imprint')->where('locale', 'en')->value('content'))->toContain('Familie Mustermann e\\. V\\.');
});

it('ships a template for every page in every UI language', function () {
    foreach (InstanceService::LEGAL_TYPES as $type) {
        foreach (array_keys((array) config('familyos.locales')) as $locale) {
            expect(is_file(resource_path("legal/{$type}/{$locale}.blade.php")))->toBeTrue("{$type}/{$locale} missing");
        }
    }

    expect(fn () => app(LegalSettings::class)->generate('../../.env'))->toThrow(InvalidArgumentException::class);
});
