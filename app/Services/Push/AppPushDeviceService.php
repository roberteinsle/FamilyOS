<?php

namespace App\Services\Push;

use App\Models\AppPushDevice;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

/** Which signed-in iPhone apps get push notifications. */
class AppPushDeviceService
{
    /** Apple may hand out a new device token at any time, so apps send it on every start. */
    public function register(User $user, PersonalAccessToken $app, string $deviceToken): void
    {
        $deviceToken = strtolower($deviceToken);

        DB::transaction(function () use ($user, $app, $deviceToken) {
            // The same iPhone after a new sign-in, maybe with another account: only the latest counts.
            AppPushDevice::query()->where('device_token', $deviceToken)
                ->where('personal_access_token_id', '!=', $app->getKey())->delete();

            AppPushDevice::query()->upsert([[
                'user_id' => $user->id,
                'personal_access_token_id' => $app->getKey(),
                'device_token' => $deviceToken,
            ]], ['personal_access_token_id'], ['device_token']);
        });
    }

    public function unregister(PersonalAccessToken $app): void
    {
        AppPushDevice::query()->where('personal_access_token_id', $app->getKey())->delete();
    }

    /** @return Collection<int, AppPushDevice> devices whose app is still signed in */
    public function forUser(User $user): Collection
    {
        return AppPushDevice::query()->where('user_id', $user->id)
            ->whereIn('personal_access_token_id', $user->tokens()->where('expires_at', '>', now())->select('id'))
            ->get();
    }
}
