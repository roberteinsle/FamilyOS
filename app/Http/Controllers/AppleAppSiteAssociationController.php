<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/** Lets iOS open sign-in and invitation links in the app (Universal Links). */
class AppleAppSiteAssociationController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $appId = (string) config('familyos.apps.ios_app_id');
        abort_unless(preg_match('/\A[A-Z0-9]{10}\.[A-Za-z0-9.-]+\z/', $appId) === 1, 404);

        return response()->json([
            'applinks' => [
                'details' => [[
                    'appIDs' => [$appId],
                    'components' => [
                        ['/' => '/app/login/*', 'comment' => 'Sign-in links requested in the app'],
                        ['/' => '/invite/*', 'comment' => 'Invitations into a family'],
                    ],
                ]],
            ],
        ]);
    }
}
