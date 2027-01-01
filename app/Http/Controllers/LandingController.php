<?php

namespace App\Http\Controllers;

use App\Modules\ModuleRegistry;
use App\Modules\PlannedModules;
use App\Services\Access\RegistrationSettings;
use App\Support\LandingPage;
use App\Support\Registration;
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
    public function __invoke(Request $request, ModuleRegistry $modules, RegistrationSettings $settings): Response|RedirectResponse
    {
        if ($request->user() !== null) {
            return redirect()->route('home');
        }

        // Guests only: tells the service worker that nobody is signed in on this device.
        return response()->view('landing', [
            'activeModules' => $modules->active(),
            'upcoming' => PlannedModules::upcoming($modules),
            'registration' => Registration::mode(),
            'sourceUrl' => LandingPage::sourceUrl(),
            'guideUrl' => LandingPage::guideUrl(),
            'serverGuideUrl' => $settings->serverGuideUrl(app()->getLocale()),
        ])->header(HomeController::SIGNED_OUT_HEADER, '1');
    }
}
