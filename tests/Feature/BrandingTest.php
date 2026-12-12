<?php

it('takes the app name from the configuration', function () {
    config(['app.name' => 'Family Mustermann OS']);

    $this->get('/login')->assertOk()->assertSee('Family Mustermann OS')->assertDontSee('FamilyTask');
});

it('names the PWA FamilyOS', function () {
    $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true);

    expect($manifest['name'])->toBe('FamilyOS')
        ->and($manifest['short_name'])->toBe('FamilyOS')
        ->and((string) file_get_contents(public_path('sw.js')))->not->toContain('FamilyTask');
});

it('uses the Kivo colours for the PWA', function () {
    $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true);

    expect($manifest['theme_color'])->toBe('#4a2343')
        ->and($manifest['background_color'])->toBe('#fbf4e2');
});

it('sets the Kivo theme colour in the layout', function () {
    $this->get('/login')->assertOk()->assertSee('<meta name="theme-color" content="#4a2343">', false);
});

it('bumps the service worker cache version for the new colours', function () {
    expect((string) file_get_contents(public_path('sw.js')))->not->toContain("'v3'");
});
