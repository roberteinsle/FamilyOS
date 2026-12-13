<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Services\Mail\FamilyMailService;
use App\Services\Notifications\NotificationPreferenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Choose push, email, both or nothing per notification type. */
class NotificationController extends Controller
{
    public function __construct(private NotificationPreferenceService $preferences) {}

    public function show(Request $request, FamilyMailService $mail): View
    {
        /** @var User $user */
        $user = $request->user();
        $family = $user->member()->with('family')->first()?->family;

        return view('account.notifications', [
            'types' => $this->preferences->types(),
            'channels' => $this->preferences->for($user),
            'mailReady' => $family !== null && $mail->activeFor($family) !== null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'preferences' => ['required', 'array', 'max:50'],
            'preferences.*' => ['required', 'string', 'in:'.implode(',', NotificationPreference::CHANNELS)],
        ]);
        /** @var User $user */
        $user = $request->user();
        /** @var array<string, string> $preferences */
        $preferences = $request->input('preferences');
        $this->preferences->update($user, $preferences);

        return redirect()->route('account.notifications')->with('status', 'notifications-saved');
    }
}
