<?php

namespace App\Http\Controllers;

use App\Services\Instance\InstanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Imprint, privacy policy and terms of use, as generated in the admin area,
 * one URL per language (/de/legal/imprint). SetLocale takes the language from
 * the path.
 */
class LegalPageController extends Controller
{
    public function show(string $locale, string $type, InstanceService $instance): View|RedirectResponse
    {
        if ($external = $instance->externalLegalUrl($type)) {
            return redirect()->away($external);
        }

        $page = $instance->legalPage($type, $locale);
        abort_if($page === null, 404);

        return view('legal.show', [
            'title' => $instance->legalLabel($type),
            'html' => $instance->render($page),
            'updatedAt' => $page->updated_at,
            'fallback' => $page->locale !== $locale,
        ]);
    }

    /** Old link without a language (/legal/imprint): to the page in the visitor's language. */
    public function redirect(string $type, InstanceService $instance): RedirectResponse
    {
        if ($external = $instance->externalLegalUrl($type)) {
            return redirect()->away($external);
        }

        abort_if($instance->legalPage($type, app()->getLocale()) === null, 404);

        return redirect()->route('legal.show', ['locale' => app()->getLocale(), 'type' => $type]);
    }
}
