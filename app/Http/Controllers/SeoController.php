<?php

namespace App\Http\Controllers;

use App\Modules\ModuleRegistry;
use App\Modules\PlannedModules;
use App\Services\Instance\InstanceService;
use App\Services\Seo\SeoSettings;
use App\Support\LandingPage;
use App\Support\Registration;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Files for search engines and AI crawlers: robots.txt, sitemap.xml, llms.txt
 * and the Open Graph image. Only the landing page is public; app, sign-in, API
 * and admin stay out (robots.txt here, X-Robots-Tag in SecurityHeaders).
 * Admins adjust them in the admin area (SeoSettings); without settings the
 * defaults from the code apply.
 */
class SeoController extends Controller
{
    public function robots(SeoSettings $seo): Response
    {
        return $this->text($seo->robots());
    }

    public function sitemap(SeoSettings $seo): Response
    {
        return response()
            ->view('seo.sitemap', ['urls' => $seo->indexedUrls(), 'xDefault' => $seo->xDefaultUrl()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /** Markdown summary for AI crawlers (llmstxt.org), always in English. */
    public function llms(ModuleRegistry $modules, SeoSettings $seo, InstanceService $instance): Response
    {
        if (($custom = $seo->customLlms()) !== null) {
            return $this->text($custom);
        }

        app()->setLocale('en');

        return response()
            ->view('seo.llms', [
                'activeModules' => $modules->active(),
                'upcoming' => PlannedModules::upcoming($modules),
                'urls' => $seo->indexedUrls(),
                'legalLinks' => $instance->legalLinks(),
                'sourceUrl' => LandingPage::sourceUrl(),
                'registration' => Registration::mode(),
            ])
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** The Open Graph image uploaded in the admin area; 404 when there is none. */
    public function ogImage(SeoSettings $seo): BinaryFileResponse
    {
        $path = $seo->ogImagePath();
        abort_if($path === null, 404);

        $mime = Storage::disk(SeoSettings::OG_DISK)->mimeType($path);
        abort_unless(in_array($mime, SeoSettings::OG_MIME_TYPES, true), 404);

        return response()->file(Storage::disk(SeoSettings::OG_DISK)->path($path), [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function text(string $body): Response
    {
        return response($body)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
