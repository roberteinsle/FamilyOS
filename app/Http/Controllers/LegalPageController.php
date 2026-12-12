<?php

namespace App\Http\Controllers;

use App\Services\Instance\InstanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Imprint, privacy policy and terms of use, as written by the operator. */
class LegalPageController extends Controller
{
    public function show(string $type, InstanceService $instance): View|RedirectResponse
    {
        if ($external = $instance->externalLegalUrl($type)) {
            return redirect()->away($external);
        }

        $page = $instance->legalPage($type, app()->getLocale());
        abort_if($page === null, 404);

        return view('legal.show', [
            'title' => $instance->legalLabel($type),
            'html' => $instance->render($page),
            'updatedAt' => $page->updated_at,
            'fallback' => $page->locale !== app()->getLocale(),
        ]);
    }
}
