<?php

use App\Models\User;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->withoutDefer();
    Mail::fake();
    config(['familyos.registration_mode' => 'open']);
    User::factory()->create(['email' => 'admin@example.com', 'is_admin' => true]);
});

$payloads = [
    "' OR '1'='1",
    "' OR 1=1 --",
    "admin'--",
    "'; DROP TABLE users; --",
    '" OR ""="',
    "1' UNION SELECT NULL--",
    "admin@example.com' OR '1'='1",
    "admin@example.com'--",
];

it('rejects SQL injection payloads in the email field', function (string $payload) {
    foreach ([$payload, rawurlencode($payload)] as $value) {
        $response = $this->post('/login', ['email' => $value]);

        expect($response->status())->toBeLessThan(500);
        expect($response->getContent())
            ->not->toContain('SQLSTATE')
            ->not->toContain('syntax error')
            ->not->toContain('pgsql');
    }

    $this->assertGuest();
    Mail::assertNothingSent();
    expect(User::count())->toBe(1);
})->with($payloads);

it('rejects SQL injection payloads in the token', function (string $payload) {
    foreach (['/login/', '/invite/'] as $prefix) {
        foreach (['get', 'post'] as $method) {
            $response = $this->{$method}($prefix.rawurlencode($payload));

            $response->assertNotFound();
            expect($response->getContent())->not->toContain('SQLSTATE');
        }
    }

    $this->assertGuest();
})->with($payloads);

it('rejects SQL injection payloads in the app sign-in', function (string $payload) {
    foreach ([$payload, rawurlencode($payload)] as $value) {
        $responses = [
            $this->postJson('/api/auth/magic-link', ['email' => $value, 'code_challenge' => str_repeat('a', 64)]),
            $this->postJson('/api/auth/magic-link', ['email' => 'admin@example.com', 'code_challenge' => $value]),
            $this->postJson('/api/auth/token', ['token' => $value, 'code_verifier' => str_repeat('a', 43), 'device_name' => 'Phone']),
            $this->postJson('/api/auth/token', ['token' => str_repeat('a', 64), 'code_verifier' => $value, 'device_name' => 'Phone']),
        ];
        foreach ($responses as $response) {
            $response->assertUnprocessable();
            expect($response->getContent())->not->toContain('SQLSTATE')->not->toContain('pgsql');
        }
    }
    $this->postJson('/api/invitations/'.rawurlencode($payload), ['code_challenge' => str_repeat('a', 64)])->assertNotFound();
    $this->withToken($payload)->getJson('/api/me')->assertUnauthorized();
    $this->withoutToken()->actingAs(User::sole())->deleteJson('/api/auth/tokens/'.rawurlencode($payload))->assertNotFound();

    Mail::assertNothingSent();
    $this->assertDatabaseCount('personal_access_tokens', 0);
    expect(User::count())->toBe(1);
})->with($payloads);

it('rejects SQL injection payloads in UUID route parameters', function (string $payload) {
    $this->actingAs(parentUser());

    $this->deleteJson('/api/members/'.rawurlencode($payload))->assertNotFound();
    $this->patchJson('/api/members/'.rawurlencode($payload), ['name' => 'X'])->assertNotFound();
})->with($payloads);
