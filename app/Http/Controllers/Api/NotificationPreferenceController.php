<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Services\Notifications\NotificationPreferenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** How the signed-in account gets each notification type: push, mail, both, none. */
class NotificationPreferenceController extends Controller
{
    public function __construct(private NotificationPreferenceService $preferences) {}

    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->respond($this->preferences->for($user));
    }

    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'preferences' => ['required', 'array', 'max:50'],
            'preferences.*' => ['required', 'string', 'in:'.implode(',', NotificationPreference::CHANNELS)],
        ]);
        /** @var User $user */
        $user = $request->user();
        /** @var array<string, string> $preferences */
        $preferences = $request->input('preferences');

        return $this->respond($this->preferences->update($user, $preferences));
    }

    /** @param  array<string, string>  $channels */
    private function respond(array $channels): JsonResponse
    {
        $types = $this->preferences->types();

        return response()->json(['data' => array_map(fn (string $type) => [
            'type' => $type,
            'label' => $types[$type],
            'channel' => $channels[$type],
        ], array_keys($channels))]);
    }
}
