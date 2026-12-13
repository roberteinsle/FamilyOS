<?php

use App\Support\Brand;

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
    expect((string) file_get_contents(public_path('sw.js')))->not->toContain("'v3'")->not->toContain("'v4'");
});

it('ships a favicon.ico in the brand colour', function () {
    // ICO directory: 6-byte header, then 16 bytes per image; each image here is a 32-bit DIB
    // (40-byte header, BGRA rows bottom-up). Check the centre pixel of every size.
    $ico = (string) file_get_contents(public_path('favicon.ico'));
    $count = unpack('v', $ico, 4)[1];
    expect($count)->toBeGreaterThan(0);

    for ($i = 0; $i < $count; $i++) {
        $entry = unpack('Cwidth/Cheight/Ccolors/Creserved/vplanes/vbpp/Vsize/Voffset', $ico, 6 + 16 * $i);
        $width = $entry['width'] ?: 256;
        expect($entry['bpp'])->toBe(32);

        // A pixel on the left edge, halfway down: background, away from the white glyph.
        $x = intdiv($width, 16) + 1;
        $y = intdiv($width, 2);
        $pixel = unpack('Cb/Cg/Cr', $ico, $entry['offset'] + 40 + ($y * $width + $x) * 4);

        expect(sprintf('#%02x%02x%02x', $pixel['r'], $pixel['g'], $pixel['b']))->toBe('#4a2343');
    }
});

it('versions the icon URLs so new colours replace cached icons', function () {
    $this->get('/login')->assertOk()
        ->assertSee('href="/favicon.svg?v='.Brand::ICON_VERSION.'"', false)
        ->assertSee('href="/favicon.ico?v='.Brand::ICON_VERSION.'"', false)
        ->assertSee('href="/icons/apple-touch-icon.png?v='.Brand::ICON_VERSION.'"', false);

    $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true);
    foreach ($manifest['icons'] as $icon) {
        expect($icon['src'])->toEndWith('?v='.Brand::ICON_VERSION);
    }
});
