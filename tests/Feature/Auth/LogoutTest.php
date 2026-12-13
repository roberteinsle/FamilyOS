<?php

use App\Http\Controllers\HomeController;
use App\Models\User;
use App\Support\AdminArea;
use Illuminate\Support\Str;

it('ends on the landing page after signing out in the app', function () {
    $this->actingAs(User::factory()->create())
        ->post('/logout')
        ->assertRedirect(route('home'));

    $this->assertGuest();
    $this->get('/')->assertRedirect(url('/en'))->assertHeader(HomeController::SIGNED_OUT_HEADER, '1');
    $this->get('/en')->assertOk()->assertViewIs('landing');
});

it('ends on the landing page after signing out in the admin area', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $admin->passkeys()->create([
        'name' => 'Test device',
        'credential_id' => Str::random(32),
        'credential' => ['test' => true],
    ]);

    $this->actingAs($admin)
        ->withSession([AdminArea::PASSKEY_VERIFIED => true])
        ->post(route('filament.admin.auth.logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

it('tells the service worker on the landing page that nobody is signed in', function () {
    $this->get('/de')
        ->assertOk()
        ->assertHeader(HomeController::SIGNED_OUT_HEADER, '1')
        ->assertSee('name="familyos-signed-out"', false);

    expect((string) file_get_contents(public_path('sw.js')))->toContain("headers.get('".HomeController::SIGNED_OUT_HEADER."')");
});

it('never marks a signed-in page as signed out', function () {
    $this->actingAs(parentUser())
        ->get('/')
        ->assertOk()
        ->assertHeaderMissing(HomeController::SIGNED_OUT_HEADER)
        ->assertDontSee('name="familyos-signed-out"', false);
});
