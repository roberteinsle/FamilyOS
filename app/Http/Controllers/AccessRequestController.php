<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccessRequestRequest;
use App\Services\Access\AccessRequestService;
use App\Services\Access\RegistrationSettings;
use App\Services\Mail\SystemMailLimits;
use App\Support\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

use function Illuminate\Support\defer;

/** "Request an invitation": only while the instance works with invitations. */
class AccessRequestController extends Controller
{
    public function create(RegistrationSettings $settings): View
    {
        abort_unless(Registration::acceptsRequests(), 404);

        return view('auth.request-invitation', ['question' => $settings->question()]);
    }

    public function store(AccessRequestRequest $request, AccessRequestService $requests, SystemMailLimits $limits): RedirectResponse
    {
        abort_unless(Registration::acceptsRequests(), 404);

        if (! $request->isSpam()) {
            $limits->takeAccessRequest();
            $details = $request->details();
            $locale = app()->getLocale();

            // Lookup and mail happen after the response: same answer and timing for every address.
            defer(fn () => $requests->submit($details, $locale));
        }

        return redirect()->route('access-request.create')->with('status', 'request-sent');
    }
}
