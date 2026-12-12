<?php

namespace App\Http\Responses;

use App\Support\AdminArea;
use App\Support\SafeRedirect;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Passkeys\Contracts\PasskeyConfirmationResponse as Contract;
use Symfony\Component\HttpFoundation\Response;

/** Confirming with a passkey (password.confirm) goes back to where the user came from. */
class PasskeyConfirmationResponse implements Contract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        $request->session()->passwordConfirmed();
        $request->session()->put(AdminArea::PASSKEY_VERIFIED, true);
        $target = SafeRedirect::fromIntendedUrl($request->session()->pull('url.intended')) ?? route('home', absolute: false);

        return $request->wantsJson()
            ? new JsonResponse(['redirect' => $target])
            : redirect($target);
    }
}
