<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FamilyMailRequest;
use App\Http\Resources\FamilyMailSettingsResource;
use App\Models\User;
use App\Services\Mail\FamilyMailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The family's own SMTP account for family notifications (parents only). */
class FamilyMailController extends Controller
{
    public function __construct(private FamilyMailService $mail) {}

    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $settings = $this->mail->settingsFor($user);

        return response()->json(['data' => $settings ? (new FamilyMailSettingsResource($settings))->resolve() : null]);
    }

    public function update(FamilyMailRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        // PUT replaces the one account of the family: always 200, also the first time.
        return (new FamilyMailSettingsResource($this->mail->save($user, $request->settings())))->response()->setStatusCode(200);
    }

    public function destroy(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->mail->delete($user);

        return response()->noContent();
    }

    public function test(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->mail->sendTest($user);

        return response()->json(['data' => ['sent_to' => $user->email]]);
    }
}
