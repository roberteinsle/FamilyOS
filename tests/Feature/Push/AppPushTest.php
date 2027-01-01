<?php

use App\Models\AppPushDevice;
use App\Models\Member;
use App\Models\Task;
use App\Models\User;
use App\Services\Auth\AppTokenService;
use App\Services\Instance\LegalSettings;
use App\Services\Instance\SetupCheck;
use App\Services\Mail\HostResolver;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Support\FakeHostResolver;

beforeEach(function () {
    Http::preventStrayRequests();
    $this->withoutDefer();
});

/** Headers of a signed-in iPhone app. */
function appHeaders(User $user): array
{
    Auth::forgetGuards();

    return ['Authorization' => 'Bearer '.$user->createToken('iPhone', [AppTokenService::ABILITY], now()->addDay())->plainTextToken];
}

function deviceToken(string $char = 'a'): string
{
    return str_repeat($char, 64);
}

/** A key like Apple's, generated so none sits in the repository. */
function configureApns(): OpenSSLAsymmetricKey
{
    $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    openssl_pkey_export($key, $pem);
    config([
        'familyos.push.apns' => ['key' => base64_encode($pem), 'key_id' => 'KEY1234567', 'production' => true],
        'familyos.apps.ios_app_id' => 'ABCDE12345.com.example.familyos',
    ]);

    return $key;
}

/** Erika's task, ticked off by Max: pushes to Erika. */
function tickOffErikasTask($test, User $erika): Task
{
    $max = User::factory()->create();
    Member::factory()->child()->withUser($max)->create(['family_id' => $erika->member->family_id, 'name' => 'Max']);
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $erika->member->id, 'title' => 'Feed the cat']);
    Auth::forgetGuards();
    $test->flushHeaders()->actingAs($max)->putJson("/api/tasks/{$task->id}/done")->assertOk();

    return $task;
}

it('registers the iPhone of a signed-in app once and follows a changed token', function () {
    $headers = appHeaders($erika = parentUser());

    $this->putJson('/api/push-device', ['device_token' => strtoupper(deviceToken())], $headers)->assertNoContent();
    $this->putJson('/api/push-device', ['device_token' => deviceToken()], $headers)->assertNoContent();
    expect(AppPushDevice::query()->pluck('device_token', 'user_id')->all())->toBe([$erika->id => deviceToken()]);

    $this->putJson('/api/push-device', ['device_token' => deviceToken('b')], $headers)->assertNoContent();
    expect(AppPushDevice::query()->pluck('device_token')->all())->toBe([deviceToken('b')]);

    $this->deleteJson('/api/push-device', [], $headers)->assertNoContent();
    expect(AppPushDevice::query()->count())->toBe(0);
});

it('moves an iPhone to the account that signed in last', function () {
    $this->putJson('/api/push-device', ['device_token' => deviceToken()], appHeaders(parentUser()))->assertNoContent();
    $max = User::factory()->create();
    $this->putJson('/api/push-device', ['device_token' => deviceToken()], appHeaders($max))->assertNoContent();

    expect(AppPushDevice::query()->pluck('user_id')->all())->toBe([$max->id]);
});

it('only accepts device tokens as Apple writes them', function (mixed $token) {
    $this->putJson('/api/push-device', ['device_token' => $token], appHeaders(parentUser()))->assertUnprocessable()->assertJsonValidationErrors('device_token');
})->with([null, '', 'abc', '../../'.str_repeat('a', 64), str_repeat('a', 201), str_repeat('g', 64), "' OR '1'='1", [['a']]]);

it('is only for signed-in apps', function () {
    $this->putJson('/api/push-device', ['device_token' => deviceToken()])->assertUnauthorized();
    $this->actingAs(parentUser())->putJson('/api/push-device', ['device_token' => deviceToken()])->assertForbidden();
});

it('forgets the iPhone when the app signs out or the account is deleted', function () {
    $erika = parentUser();
    $headers = appHeaders($erika);
    $this->putJson('/api/push-device', ['device_token' => deviceToken()], $headers)->assertNoContent();
    $this->deleteJson('/api/auth/token', [], $headers)->assertNoContent();
    expect(AppPushDevice::query()->count())->toBe(0);

    $headers = appHeaders($erika);
    $this->putJson('/api/push-device', ['device_token' => deviceToken()], $headers)->assertNoContent();
    $this->deleteJson('/api/me', ['confirmation' => $erika->email], $headers)->assertSuccessful();
    expect(AppPushDevice::query()->count())->toBe(0);
});

it('pushes through Apple with a signed provider token', function () {
    $key = configureApns();
    Http::fake(['api.push.apple.com/*' => Http::response()]);
    $erika = parentUser();
    $this->putJson('/api/push-device', ['device_token' => deviceToken()], appHeaders($erika))->assertNoContent();

    $task = tickOffErikasTask($this, $erika);

    Http::assertSentCount(1);
    Http::assertSent(function (Request $request) use ($key, $task) {
        [$head, $claims, $signature] = explode('.', substr($request->header('Authorization')[0], 7));
        $decode = fn (string $part) => base64_decode(strtr($part, '-_', '+/'));
        // ES256 is r and s side by side, OpenSSL wants them as DER integers.
        $int = function (string $bytes): string {
            $bytes = ltrim($bytes, "\0");
            $bytes = ord($bytes[0]) > 127 ? "\0".$bytes : $bytes;

            return "\x02".chr(strlen($bytes)).$bytes;
        };
        $der = implode('', array_map($int, str_split($decode($signature), 32)));

        expect($request->url())->toBe('https://api.push.apple.com/3/device/'.deviceToken())
            ->and($request->header('apns-topic'))->toBe(['com.example.familyos'])
            ->and($request->header('apns-push-type'))->toBe(['alert'])
            ->and($request->data())->toBe([
                'aps' => ['alert' => ['title' => 'Max finished a task', 'body' => 'Feed the cat'], 'sound' => 'default'],
                'body' => ['url' => '/tasks', 'app_path' => '/tasks/'.$task->id],
            ])
            ->and($request->header('apns-collapse-id'))->toBe(['task-'.$task->id])
            ->and(json_decode($decode($head), true))->toMatchArray(['alg' => 'ES256', 'kid' => 'KEY1234567'])
            ->and(json_decode($decode($claims), true)['iss'])->toBe('ABCDE12345')
            ->and(openssl_verify("{$head}.{$claims}", "\x30".chr(strlen($der)).$der, openssl_pkey_get_details($key)['key'], OPENSSL_ALGO_SHA256))->toBe(1);

        return true;
    });
});

it('does not push to an app whose sign-in expired', function () {
    configureApns();
    $erika = parentUser();
    $this->putJson('/api/push-device', ['device_token' => deviceToken()], appHeaders($erika))->assertNoContent();
    $erika->tokens()->update(['expires_at' => now()->subMinute()]);

    tickOffErikasTask($this, $erika);

    Http::assertNothingSent();
});

it('forgets iPhones without the app, but not after other errors', function (int $status, string $reason, int $left) {
    configureApns();
    Log::spy();
    Http::fake(['*' => Http::response(['reason' => $reason], $status)]);
    $erika = parentUser();
    $this->putJson('/api/push-device', ['device_token' => deviceToken()], appHeaders($erika))->assertNoContent();

    tickOffErikasTask($this, $erika);

    expect(AppPushDevice::query()->count())->toBe($left);
    if ($left === 1) {
        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $text, array $context) => ! str_contains(json_encode([$text, $context]), deviceToken()));
    }
})->with([[410, 'Unregistered', 0], [400, 'BadDeviceToken', 1], [503, 'ServiceUnavailable', 1]]);

it('renews a provider token Apple no longer accepts', function () {
    configureApns();
    Http::fake(['*' => Http::sequence()->push(['reason' => 'ExpiredProviderToken'], 403)->push()]);
    $erika = parentUser();
    $this->putJson('/api/push-device', ['device_token' => deviceToken()], appHeaders($erika))->assertNoContent();

    tickOffErikasTask($this, $erika);

    Http::assertSentCount(2);
});

it('tells apps and the operator whether push is set up', function () {
    $check = fn () => collect(app(SetupCheck::class)->items())->firstWhere('key', 'app_push');
    config(['familyos.push.apns.key' => null, 'familyos.apps.ios_app_id' => null]);
    $this->getJson('/api/instance')->assertJsonPath('data.push.app_push', false);
    expect($check())->toBeNull();

    config(['familyos.apps.ios_app_id' => 'ABCDE12345.com.example.familyos']);
    expect($check()['ok'])->toBeFalse();

    configureApns();
    $this->getJson('/api/instance')->assertJsonPath('data.push.app_push', true);
    expect($check()['ok'])->toBeTrue();
});

it('mentions Apple in the privacy policy only when push is set up', function (string $locale, string $text) {
    config(['familyos.push.apns.key' => null, 'familyos.push.public_key' => null]);
    $policy = fn () => app(LegalSettings::class)->render('privacy', $locale);
    expect($policy())->not->toContain($text);

    configureApns();
    expect($policy())->toContain($text);
})->with([['en', 'Apple can technically read'], ['de', 'Apple kann ihren Inhalt'], ['fr', 'Apple peut techniquement lire'], ['es', 'Apple puede leer']]);

describe('a shared recipe', function () {
    beforeEach(function () {
        configureApns();
        app()->instance(HostResolver::class, new FakeHostResolver);
        $this->erika = parentUser();
        $this->erika->forceFill(['locale' => 'de'])->save();
        $this->headers = appHeaders($this->erika);
        $this->putJson('/api/push-device', ['device_token' => deviceToken()], $this->headers)->assertNoContent();
    });

    it('pushes when it was read', function () {
        $recipe = json_encode(['@type' => 'Recipe', 'name' => 'Kartoffelsuppe', 'recipeIngredient' => ['500 g Kartoffeln'], 'recipeInstructions' => 'Kochen.']);
        Http::fake([
            'api.push.apple.com/*' => Http::response(),
            '*' => Http::response('<html><script type="application/ld+json">'.$recipe.'</script></html>', 200, ['Content-Type' => 'text/html']),
        ]);

        $id = $this->postJson('/api/recipe-imports', ['url' => 'https://example.com/suppe'], $this->headers)->assertAccepted()->json('data.id');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'apple.com')
            && $request['aps']['alert'] === ['title' => 'Dein Rezept ist bereit zum Prüfen', 'body' => 'Kartoffelsuppe']
            && $request['body'] === ['url' => "/recipes/import/{$id}"]);
    });

    it('pushes when it could not be read, unless turned off', function () {
        Http::fake(['api.push.apple.com/*' => Http::response(), '*' => Http::response('', 404)]);

        $this->postJson('/api/recipe-imports', ['url' => 'https://example.com/weg'], $this->headers)->assertAccepted();
        $pushes = fn () => Http::recorded(fn (Request $request) => str_contains($request->url(), 'apple.com'));
        expect($pushes())->toHaveCount(1)
            ->and($pushes()->first()[0]['aps']['alert']['title'])->toBe('Das Rezept ließ sich nicht lesen')
            ->and($pushes()->first()[0]['aps']['alert']['body'])->toStartWith('Die Seite ließ sich nicht öffnen');

        $this->putJson('/api/me/notifications', ['preferences' => ['recipe_import' => 'none']], $this->headers)->assertOk();
        $this->postJson('/api/recipe-imports', ['url' => 'https://example.com/weg'], $this->headers)->assertAccepted();
        expect($pushes())->toHaveCount(1);
    });

    it('does not push for an import in the browser', function () {
        Http::fake(['*' => Http::response('', 404)]);
        Auth::forgetGuards();

        $this->flushHeaders()->actingAs($this->erika)->postJson('/api/recipe-imports', ['url' => 'https://example.com/weg'])->assertAccepted();

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'apple.com'));
    });
});
