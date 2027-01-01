<?php

use App\Models\LegalPage;
use App\Models\User;
use App\Services\Instance\SetupCheck;
use App\Support\AdminArea;
use Illuminate\Support\Str;

function checkItem(string $key): array
{
    return collect(app(SetupCheck::class)->items())->firstWhere('key', $key);
}

it('reports missing configuration', function () {
    config([
        'app.url' => 'http://familyos.example.com',
        'familyos.admin_email' => null,
        'mail.default' => 'log',
        'app.debug' => true,
        'familyos.push.public_key' => null,
    ]);

    expect(checkItem('https')['ok'])->toBeFalse()
        ->and(checkItem('admin')['ok'])->toBeFalse()
        ->and(checkItem('mail')['ok'])->toBeFalse()
        ->and(checkItem('debug')['ok'])->toBeFalse()
        ->and(checkItem('push')['ok'])->toBeFalse()
        ->and(checkItem('push')['required'])->toBeFalse()
        ->and(app(SetupCheck::class)->hasProblems())->toBeTrue();
});

it('is happy with a complete configuration', function () {
    config([
        'app.url' => 'https://familyos.example.com',
        'familyos.admin_email' => 'admin@example.com',
        'mail.default' => 'smtp',
        'mail.mailers.smtp.host' => 'smtp.example.com',
        'mail.from.address' => 'familyos@example.com',
        'app.debug' => false,
        'familyos.registration_mode' => 'open',
    ]);
    LegalPage::create(['type' => 'imprint', 'locale' => 'en', 'content' => 'x']);
    LegalPage::create(['type' => 'privacy', 'locale' => 'en', 'content' => 'x']);

    expect(app(SetupCheck::class)->hasProblems())->toBeFalse();
});

it('requires legal pages only once registration is open', function () {
    config(['familyos.registration_mode' => 'closed']);
    expect(checkItem('legal')['required'])->toBeFalse();

    config(['familyos.registration_mode' => 'open']);
    expect(checkItem('legal')['required'])->toBeTrue()->and(checkItem('legal')['ok'])->toBeFalse();
});

it('shows the setup check on the admin dashboard without secret values', function () {
    config(['mail.mailers.smtp.password' => 'smtp-secret-value', 'familyos.push.private_key' => 'vapid-secret-value']);
    $admin = User::factory()->create(['is_admin' => true]);
    $admin->passkeys()->create(['name' => 'Test', 'credential_id' => Str::random(32), 'credential' => ['test' => true]]);

    $this->actingAs($admin)->withSession([AdminArea::PASSKEY_VERIFIED => true])
        ->get('/verwaltung')
        ->assertOk()
        ->assertSee(__('Setup check'))
        ->assertDontSee('smtp-secret-value')
        ->assertDontSee('vapid-secret-value');
});
