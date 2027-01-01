<?php

namespace App\Services\Push;

use App\Models\AppPushDevice;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Jose\Component\Core\AlgorithmManager;
use Jose\Component\KeyManagement\JWKFactory;
use Jose\Component\Signature\Algorithm\ES256;
use Jose\Component\Signature\JWSBuilder;
use Jose\Component\Signature\Serializer\CompactSerializer;
use Throwable;

/**
 * Pushes to the iPhone app straight through Apple (APNs, HTTP/2, token
 * authentication). Without a key it does nothing. Failures are logged without
 * device token or content and never break the action behind the push.
 */
class ApnsSender
{
    private const PROVIDER_TOKEN = 'push:apns-provider-token';

    public static function configured(): bool
    {
        return self::key() !== null && filled(config('familyos.push.apns.key_id')) && self::appId() !== null;
    }

    /** @param  iterable<AppPushDevice>  $devices */
    public function send(iterable $devices, PushMessage $message): void
    {
        if (! self::configured()) {
            return;
        }

        foreach ($devices as $device) {
            try {
                $response = $this->post($device, $message);
                if (in_array($response->json('reason'), ['ExpiredProviderToken', 'InvalidProviderToken'], true)) {
                    Cache::forget(self::PROVIDER_TOKEN);
                    $response = $this->post($device, $message);
                }
                if ($response->status() === 410) {
                    $device->delete(); // The app was removed from this iPhone.
                } elseif (! $response->successful()) {
                    // BadDeviceToken usually means APNS_PRODUCTION does not match the build, so the device stays.
                    Log::warning('Apple push failed', ['status' => $response->status(), 'reason' => $response->json('reason')]);
                }
            } catch (Throwable $e) {
                // Not the message: it may quote the key or the device token.
                Log::warning('Apple push failed', ['error' => $e::class]);
            }
        }
    }

    private function post(AppPushDevice $device, PushMessage $message): Response
    {
        $host = config('familyos.push.apns.production') ? 'api.push.apple.com' : 'api.sandbox.push.apple.com';

        return Http::withOptions(['version' => 2.0])
            ->withToken($this->providerToken())
            ->withHeaders(array_filter([
                'apns-topic' => self::appId()['bundle'] ?? null,
                'apns-push-type' => 'alert',
                'apns-priority' => '10',
                'apns-expiration' => (string) (time() + 86400),
                'apns-collapse-id' => $message->tag === null ? null : substr($message->tag, 0, 64),
            ]))
            ->connectTimeout(3)->timeout(5)
            ->post("https://{$host}/3/device/{$device->device_token}", [
                'aps' => ['alert' => ['title' => $message->title, 'body' => $message->body], 'sound' => 'default'],
                // expo-notifications hands "body" to the app as the data of the notification.
                'body' => array_filter(['url' => $message->url, 'app_path' => $message->appPath]),
            ]);
    }

    /** Apple accepts a token for an hour and refuses new ones more often than every 20 minutes. */
    private function providerToken(): string
    {
        return Cache::remember(self::PROVIDER_TOKEN, now()->addMinutes(45), function (): string {
            $jws = (new JWSBuilder(new AlgorithmManager([new ES256])))
                ->withPayload((string) json_encode(['iss' => self::appId()['team'] ?? '', 'iat' => time()]))
                ->addSignature((new JWKFactory)->fromKey((string) self::key()), ['alg' => 'ES256', 'kid' => (string) config('familyos.push.apns.key_id')])
                ->build();

            return (new CompactSerializer)->serialize($jws, 0);
        });
    }

    /** @return array{team: string, bundle: string}|null */
    private static function appId(): ?array
    {
        $parts = explode('.', (string) config('familyos.apps.ios_app_id'), 2);

        return count($parts) === 2 ? ['team' => $parts[0], 'bundle' => $parts[1]] : null;
    }

    /** The .p8 file from Apple, base64 encoded because environment variables have one line. */
    private static function key(): ?string
    {
        $key = base64_decode((string) config('familyos.push.apns.key'), true);

        return is_string($key) && str_contains($key, 'PRIVATE KEY') ? $key : null;
    }
}
