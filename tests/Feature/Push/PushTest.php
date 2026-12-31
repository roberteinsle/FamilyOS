<?php

use App\Models\Member;
use App\Models\PushSubscription;
use App\Models\Task;
use App\Models\User;
use App\Services\Push\PushMessage;
use App\Services\Push\PushSender;
use App\Services\Push\PushSubscriptionService;
use App\Services\Push\WebPushSender;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Minishlink\WebPush\VAPID;
use Tests\Support\FakePushSender;

function subscriptionPayload(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc123'): array
{
    return [
        'endpoint' => $endpoint,
        // Made-up keys in the browser's format (base64url), generated so no key-like literal sits in the repo.
        'keys' => [
            'p256dh' => rtrim(strtr(base64_encode(str_repeat('p', 65)), '+/', '-_'), '='),
            'auth' => rtrim(strtr(base64_encode(str_repeat('a', 16)), '+/', '-_'), '='),
        ],
        'content_encoding' => 'aes128gcm',
    ];
}

function fakePush(): FakePushSender
{
    $fake = new FakePushSender;
    app()->instance(PushSender::class, $fake);

    return $fake;
}

it('stores a browser subscription for the signed-in user', function () {
    $erika = parentUser();

    $this->actingAs($erika)->postJson('/api/push-subscriptions', subscriptionPayload())->assertNoContent();
    $this->actingAs($erika)->postJson('/api/push-subscriptions', subscriptionPayload())->assertNoContent();

    expect($erika->pushSubscriptions()->count())->toBe(1)
        ->and($erika->pushSubscriptions()->first()->endpoint)->toBe('https://fcm.googleapis.com/fcm/send/abc123');
});

it('moves a shared browser to the account that subscribed last', function () {
    $erika = parentUser();
    $max = User::factory()->create();

    $this->actingAs($erika)->postJson('/api/push-subscriptions', subscriptionPayload())->assertNoContent();
    $this->actingAs($max)->postJson('/api/push-subscriptions', subscriptionPayload())->assertNoContent();

    expect(PushSubscription::count())->toBe(1)
        ->and(PushSubscription::first()->user_id)->toBe($max->id);
});

it('validates subscriptions and only accepts https endpoints', function (array $payload, string $field) {
    $this->actingAs(parentUser())->postJson('/api/push-subscriptions', $payload)
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'http endpoint' => [subscriptionPayload('http://127.0.0.1:6379/'), 'endpoint'],
    'no url' => [subscriptionPayload('not a url'), 'endpoint'],
    'internal host' => [subscriptionPayload('https://127.0.0.1/send/abc'), 'endpoint'],
    'unknown host' => [subscriptionPayload('https://evil.example.com/send/abc'), 'endpoint'],
    'lookalike host' => [subscriptionPayload('https://fcm.googleapis.com.evil.example/send/abc'), 'endpoint'],
    'suffix trick' => [subscriptionPayload('https://notfcm.googleapis.com/send/abc'), 'endpoint'],
    'custom port' => [subscriptionPayload('https://fcm.googleapis.com:8443/send/abc'), 'endpoint'],
    'too long' => [subscriptionPayload('https://fcm.googleapis.com/'.str_repeat('a', 1000)), 'endpoint'],
    'bad key' => [array_replace_recursive(subscriptionPayload(), ['keys' => ['p256dh' => '<script>']]), 'keys.p256dh'],
    'missing auth' => [array_replace_recursive(subscriptionPayload(), ['keys' => ['auth' => '']]), 'keys.auth'],
    'bad encoding' => [array_replace(subscriptionPayload(), ['content_encoding' => 'gzip']), 'content_encoding'],
]);

it('removes only the own subscription', function () {
    $erika = parentUser();
    $max = User::factory()->create();
    $this->actingAs($erika)->postJson('/api/push-subscriptions', subscriptionPayload())->assertNoContent();

    $this->actingAs($max)->deleteJson('/api/push-subscriptions', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc123'])->assertNoContent();
    expect(PushSubscription::count())->toBe(1);

    $this->actingAs($erika)->deleteJson('/api/push-subscriptions', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc123'])->assertNoContent();
    expect(PushSubscription::count())->toBe(0);
});

it('accepts the push services of all major browsers', function (string $endpoint) {
    $this->actingAs(parentUser())->postJson('/api/push-subscriptions', subscriptionPayload($endpoint))->assertNoContent();
})->with([
    'https://fcm.googleapis.com/fcm/send/abc',
    'https://updates.push.services.mozilla.com/wpush/v2/abc',
    'https://web.push.apple.com/QGabc',
    'https://wns2-par02p.notify.windows.com/w/?token=abc',
]);

it('requires sign-in for subscriptions', function () {
    $this->postJson('/api/push-subscriptions', subscriptionPayload())->assertUnauthorized();
});

it('pushes to the creator when someone else ticks their task off, in the creator\'s language', function () {
    $push = fakePush();
    $erika = parentUser();
    $erika->forceFill(['locale' => 'de'])->save();
    $max = User::factory()->create();
    Member::factory()->child()->withUser($max)->create(['family_id' => $erika->member->family_id, 'name' => 'Max']);
    $this->actingAs($erika)->postJson('/api/push-subscriptions', subscriptionPayload())->assertNoContent();
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $erika->member->id, 'title' => 'Spülmaschine ausräumen']);

    $this->actingAs($max)->putJson("/api/tasks/{$task->id}/done")->assertOk();
    $this->actingAs($max)->putJson("/api/tasks/{$task->id}/done")->assertOk(); // replay: no second push

    expect($push->sent)->toHaveCount(1);
    /** @var PushMessage $message */
    $message = $push->sent[0]['message'];
    expect($push->sent[0]['endpoints'])->toBe(['https://fcm.googleapis.com/fcm/send/abc123'])
        ->and($message->title)->toBe('Max hat eine Aufgabe erledigt')
        ->and($message->body)->toBe('Spülmaschine ausräumen')
        ->and($message->url)->toBe('/tasks')
        ->and($message->tag)->toBe('task-'.$task->id);
});

it('does not push when the creator ticks off their own task or has no account', function () {
    $push = fakePush();
    $erika = parentUser();
    $this->actingAs($erika)->postJson('/api/push-subscriptions', subscriptionPayload())->assertNoContent();
    $own = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $erika->member->id]);
    $kid = Member::factory()->child()->create(['family_id' => $erika->member->family_id]);
    $byKid = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $kid->id]);

    $this->actingAs($erika)->putJson("/api/tasks/{$own->id}/done")->assertOk();
    $this->actingAs($erika)->putJson("/api/tasks/{$byKid->id}/done")->assertOk();

    expect($push->sent)->toBe([]);
});

it('pushes to newly assigned members with an account, in their language', function () {
    $push = fakePush();
    $erika = parentUser();
    $max = User::factory()->create(['locale' => 'fr']);
    $maxMember = Member::factory()->child()->withUser($max)->create(['family_id' => $erika->member->family_id, 'name' => 'Max']);
    $baby = Member::factory()->child()->create(['family_id' => $erika->member->family_id]);
    $this->actingAs($max)->postJson('/api/push-subscriptions', subscriptionPayload())->assertNoContent();
    $this->actingAs($erika)->postJson('/api/push-subscriptions', subscriptionPayload('https://web.push.apple.com/erika'))->assertNoContent();

    $this->actingAs($erika)->postJson('/api/tasks', [
        'title' => 'Ranger la chambre',
        'assignee_ids' => [$erika->member->id, $maxMember->id, $baby->id],
    ])->assertCreated();

    expect($push->sent)->toHaveCount(1);
    /** @var PushMessage $message */
    $message = $push->sent[0]['message'];
    expect($push->sent[0]['endpoints'])->toBe(['https://fcm.googleapis.com/fcm/send/abc123'])
        ->and($message->title)->toBe('Erika vous a confié une tâche')
        ->and($message->body)->toBe('Ranger la chambre')
        ->and($message->url)->toBe('/tasks');
});

it('never pushes to devices of other accounts', function () {
    $push = fakePush();
    $erika = parentUser();
    $stranger = User::factory()->create();
    $this->actingAs($stranger)->postJson('/api/push-subscriptions', subscriptionPayload('https://fcm.googleapis.com/fcm/send/stranger'))->assertNoContent();
    $max = User::factory()->create();
    Member::factory()->child()->withUser($max)->create(['family_id' => $erika->member->family_id]);
    $this->actingAs($erika)->postJson('/api/push-subscriptions', subscriptionPayload())->assertNoContent();
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $erika->member->id]);

    $this->actingAs($max)->putJson("/api/tasks/{$task->id}/done")->assertOk();

    expect($push->sent[0]['endpoints'])->toBe(['https://fcm.googleapis.com/fcm/send/abc123']);
});

it('does nothing without VAPID keys and hides the key from the page', function () {
    config(['familyos.push.public_key' => null, 'familyos.push.private_key' => null]);
    $erika = parentUser();
    $erika->pushSubscriptions()->forceCreate([
        'endpoint' => 'https://push.example.com/x', 'endpoint_hash' => hash('sha256', 'https://push.example.com/x'),
        'public_key' => 'a', 'auth_token' => 'b',
    ]);

    app(WebPushSender::class)->send($erika->pushSubscriptions()->get(), new PushMessage('t', 'b'));

    $this->actingAs($erika)->get('/')->assertOk()->assertDontSee('vapid-public-key');
});

it('shows the public key to signed-in users when configured', function () {
    config(['familyos.push.public_key' => 'BPublicKeyForTests', 'familyos.push.private_key' => 'private']);

    $this->actingAs(parentUser())->get('/')->assertSee('content="BPublicKeyForTests"', false)->assertDontSee('private"', false);
    $this->get('/login')->assertDontSee('vapid-public-key');
});

it('generates VAPID keys without writing them anywhere', function () {
    $this->artisan('push:vapid-keys')
        ->expectsOutputToContain('VAPID_PUBLIC_KEY=')
        ->expectsOutputToContain('VAPID_PRIVATE_KEY=')
        ->assertSuccessful();
});

it('encrypts and sends pushes and forgets subscriptions the push service reports as gone', function () {
    $keys = VAPID::createVapidKeys();
    config(['familyos.push.public_key' => $keys['publicKey'], 'familyos.push.private_key' => $keys['privateKey'], 'familyos.push.subject' => 'https://familyos.example.com']);

    // A real browser key pair, generated for the test.
    $browser = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    $ec = openssl_pkey_get_details($browser)['ec'];
    $b64 = fn (string $bytes) => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    $erika = parentUser();
    $service = app(PushSubscriptionService::class);
    foreach (['https://fcm.googleapis.com/fcm/send/alive', 'https://fcm.googleapis.com/fcm/send/gone'] as $endpoint) {
        $service->subscribe($erika, $endpoint, $b64("\x04".$ec['x'].$ec['y']), $b64(random_bytes(16)), 'aes128gcm');
    }

    $history = [];
    $stack = HandlerStack::create(new MockHandler([
        new Response(201),
        new Response(410),
    ]));
    $stack->push(Middleware::history($history));
    $sender = new WebPushSender($service, new Client(['handler' => $stack]));

    $sender->send($erika->pushSubscriptions()->orderBy('id')->get(), new PushMessage('Max finished a task', 'Feed the cat'));

    expect($history)->toHaveCount(2);
    $request = $history[0]['request'];
    expect($request->getHeaderLine('Content-Encoding'))->toBe('aes128gcm')
        ->and($request->getHeaderLine('Authorization'))->toStartWith('vapid t=')
        ->and((string) $request->getBody())->not->toContain('Feed the cat'); // encrypted
    expect($erika->pushSubscriptions()->pluck('endpoint')->all())->toBe(['https://fcm.googleapis.com/fcm/send/alive']);
});

it('offers the switch for this device on the notifications page only', function () {
    $erika = parentUser();

    $this->actingAs($erika)->get('/account/notifications')->assertOk()
        ->assertSee('data-push-settings', false)
        ->assertSee('data-push-user="'.$erika->id.'"', false)
        ->assertSee('data-push-action="off"', false);
    $this->actingAs($erika)->get('/')->assertOk()
        ->assertSee('id="push-card"', false)
        ->assertDontSee('data-push-settings', false)
        ->assertDontSee('data-push-action="off"', false);
});
