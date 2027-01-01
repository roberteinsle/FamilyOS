<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmailRequest;
use App\Services\Auth\MagicLinkService;
use App\Support\Registration;
use App\Support\SafeRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

use function Illuminate\Support\defer;

class LoginController extends Controller
{
    public function show(Request $request): View
    {
        if ($next = SafeRedirect::internalPath($request->query('next'))) {
            $request->session()->put('url.intended', $next);
        }

        return view('auth.login', [
            'registration' => Registration::mode(),
        ]);
    }

    public function send(EmailRequest $request, MagicLinkService $magicLinks): RedirectResponse
    {
        $email = $request->email();
        $locale = app()->getLocale();

        // Lookup and mail happen after the response: same answer and timing for every address.
        defer(fn () => $magicLinks->request($email, $locale));

        return redirect()->route('login')->with('status', 'link-sent');
    }
}
