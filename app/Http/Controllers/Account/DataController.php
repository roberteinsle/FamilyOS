<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Family\FamilyDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** "Your data": export, delete the family, delete the account. Logic in FamilyDataService. */
class DataController extends Controller
{
    public function __construct(private FamilyDataService $data) {}

    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->member()->with('family')->first();

        return view('account.data', [
            'user' => $user,
            'member' => $member,
            'family' => $member?->family,
        ]);
    }

    /** Public page for app stores: how to delete an account. Signed-in people go straight to the form. */
    public function deletionInfo(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('account.data');
        }

        return view('account.deletion-info');
    }

    public function export(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $export = $this->data->export($user);
        $name = Str::slug((string) config('app.name')).'-export-'.now()->format('Y-m-d').'.json';

        return response()->json($export, 200, [
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['confirmation' => ['required', 'string', 'max:255']]);
        /** @var User $user */
        $user = $request->user();
        $this->data->deleteAccount($user, $request->string('confirmation')->toString());

        // Not logout(): it would save the deleted user again to rotate its remember token.
        Auth::guard('web')->forgetUser();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'account-deleted');
    }

    public function requestFamilyDeletion(Request $request): RedirectResponse
    {
        $request->validate(['confirmation' => ['required', 'string', 'max:255']]);
        /** @var User $user */
        $user = $request->user();
        $this->data->requestFamilyDeletion($user, $request->string('confirmation')->toString());

        return redirect()->route('account.data')->with('status', 'family-deletion-requested');
    }

    public function cancelFamilyDeletion(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->data->cancelFamilyDeletion($user);

        return redirect()->route('account.data')->with('status', 'family-deletion-cancelled');
    }
}
