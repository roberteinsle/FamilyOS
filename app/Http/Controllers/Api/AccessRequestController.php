<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AccessRequestRequest;
use App\Services\Access\AccessRequestService;
use App\Services\Mail\SystemMailLimits;
use App\Support\Registration;
use Illuminate\Http\JsonResponse;

use function Illuminate\Support\defer;

/** Asks for an invitation to this instance; the answer never reveals whether the address is known. */
class AccessRequestController extends Controller
{
    public function store(AccessRequestRequest $request, AccessRequestService $requests, SystemMailLimits $limits): JsonResponse
    {
        abort_unless(Registration::acceptsRequests(), 404);

        if (! $request->isSpam()) {
            $limits->takeAccessRequest();
            $details = $request->details();
            $locale = app()->getLocale();
            defer(fn () => $requests->submit($details, $locale));
        }

        return response()->json(['message' => __('Almost done: please confirm your email address')], 202);
    }

    /** Confirms the address with the token from the mail; the admins then hear about the request. */
    public function confirm(string $token, AccessRequestService $requests): JsonResponse
    {
        abort_unless(Registration::acceptsRequests(), 404);

        return $requests->confirm($token)
            ? response()->json(['message' => __('Thank you. Your request has been sent.')])
            : response()->json(['message' => __('This link is no longer valid')], 410);
    }
}
