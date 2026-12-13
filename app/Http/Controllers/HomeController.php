<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\ModuleRegistry;
use App\Support\LandingPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Home page "/". Signed-in users get a small dashboard built from the widgets
 * of the active modules; guests are sent to the landing page in their
 * language (LandingController), which makes "/" the hreflang x-default.
 */
class HomeController extends Controller
{
    public function __invoke(Request $request, ModuleRegistry $modules): View|RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            // Old links (?lang=de) moved for good; otherwise SetLocale picked the
            // language (last choice, then browser), so the target depends on the visitor.
            $permanent = LandingPage::isLocale($request->query('lang'));

            return redirect()
                ->to(LandingPage::url(app()->getLocale()), $permanent ? 301 : 302)
                ->header('Vary', 'Accept-Language, Cookie');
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
