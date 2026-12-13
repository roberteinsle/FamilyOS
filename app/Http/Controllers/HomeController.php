<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\ModuleRegistry;
use App\Modules\PlannedModules;
use App\Support\LandingPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Home page. Guests get the public landing page; signed-in users a small
 * dashboard built from the widgets of the active modules.
 */
class HomeController extends Controller
{
    /** Header on the guest page: the service worker drops its offline copies of signed-in pages. */
    public const SIGNED_OUT_HEADER = 'X-Signed-Out';

    public function __invoke(Request $request, ModuleRegistry $modules): Response|View|RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return response()->view('landing', [
                'activeModules' => $modules->active(),
                'upcoming' => PlannedModules::upcoming($modules),
                'registrationOpen' => (bool) config('familyos.registration_open'),
                'sourceUrl' => LandingPage::sourceUrl(),
            ])->header(self::SIGNED_OUT_HEADER, '1');
        }

        $member = $user->member()->with('family')->first();

        if ($member === null) {
            return redirect()->route('family.create');
        }

        $widgets = [];
        foreach ($modules->homeWidgets() as $widget) {
            $widgets[] = ['view' => $widget->view(), 'data' => $widget->data($member)];
        }

        return view('home', [
            'me' => $member,
            'family' => $member->family,
            'widgets' => $widgets,
        ]);
    }
}
