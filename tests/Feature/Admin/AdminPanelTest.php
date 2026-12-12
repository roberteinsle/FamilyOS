<?php

use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Models\User;
use App\Support\AdminArea;
use Illuminate\Support\Str;

it('draws avatars locally instead of loading them from ui-avatars.com', function () {
    $admin = User::factory()->create(['is_admin' => true, 'name' => 'Erika Mustermann']);
    $admin->passkeys()->create(['name' => 'Test device', 'credential_id' => Str::random(32), 'credential' => ['test' => true]]);

    $html = (string) $this->actingAs($admin)->withSession([AdminArea::PASSKEY_VERIFIED => true])
        ->get('/verwaltung')->assertOk()->getContent();

    expect($html)->not->toContain('ui-avatars.com')->toContain('data:image/svg+xml;base64,');
});

it('builds initials from names and email addresses', function (string $name, string $initials) {
    expect(InitialsAvatarProvider::initials($name))->toBe($initials);
})->with([
    ['Erika Mustermann', 'EM'],
    ['erika', 'E'],
    ['erika.mustermann@example.com', 'EM'],
    ['Max Moritz Mustermann', 'MM'],
    ['[SYSTEM] Admin', 'SA'],
    ['', '?'],
]);

it('puts only the initials and a valid colour into the SVG', function () {
    $svg = base64_decode(Str::after(InitialsAvatarProvider::dataUri('Erika Mustermann', '"/><script>'), 'base64,'));

    expect($svg)->toContain('>EM</text>')->toContain('fill="#4338ca"')->not->toContain('<script>');
});

it('links back to the app right below the dashboard', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $admin->passkeys()->create(['name' => 'Test device', 'credential_id' => Str::random(32), 'credential' => ['test' => true]]);
    $admin->forceFill(['locale' => 'de'])->save();

    $html = (string) $this->actingAs($admin)->withSession([AdminArea::PASSKEY_VERIFIED => true])
        ->get('/verwaltung')->assertOk()->getContent();

    expect($html)->toContain('href="'.route('home').'"');
    expect(strpos($html, 'Dashboard'))->toBeLessThan(strpos($html, 'Back to the app') ?: strpos($html, 'Zurück zur App'));
});
