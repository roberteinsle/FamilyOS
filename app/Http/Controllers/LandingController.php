<?php

namespace App\Http\Controllers;

use App\Modules\ModuleRegistry;
use App\Modules\PlannedModules;
use App\Support\LandingPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Public landing page in one language (/en, /de, /fr, /es). SetLocale takes
 * the language from the path. Signed-in users have nothing to do here and go
 * to their dashboard.
 */
class LandingController extends Controller
{
    public function __invoke(Request $request, ModuleRegistry $modules): Response|RedirectResponse
    {
        if ($request->user() !== null) {
            return redirect()->route('home');
        }

        // Guests only: tells the service worker that nobody is signed in on this device.
        return response()->view('landing', [
            'activeModules' => $modules->active(),
            'upcoming' => PlannedModules::upcoming($modules),
            'registrationOpen' => (bool) config('familyos.registration_open'),
            'sourceUrl' => LandingPage::sourceUrl(),
        ])->header(HomeController::SIGNED_OUT_HEADER, '1');
    }
}
