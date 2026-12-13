<?php

namespace App\Http\Controllers;

use App\Modules\ModuleRegistry;
use App\Modules\PlannedModules;
use App\Support\LandingPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public landing page in one language (/en, /de, /fr, /es). SetLocale takes
 * the language from the path. Signed-in users have nothing to do here and go
 * to their dashboard.
 */
class LandingController extends Controller
{
    public function __invoke(Request $request, ModuleRegistry $modules): View|RedirectResponse
    {
        if ($request->user() !== null) {
            return redirect()->route('home');
        }

        return view('landing', [
            'activeModules' => $modules->active(),
            'upcoming' => PlannedModules::upcoming($modules),
            'registrationOpen' => (bool) config('familyos.registration_open'),
            'sourceUrl' => LandingPage::sourceUrl(),
        ]);
    }
}
