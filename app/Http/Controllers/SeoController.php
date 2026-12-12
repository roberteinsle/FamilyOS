<?php

namespace App\Http\Controllers;

use App\Modules\ModuleRegistry;
use App\Modules\PlannedModules;
use App\Support\AdminArea;
use App\Support\LandingPage;
use Illuminate\Http\Response;

/**
 * Files for search engines and AI crawlers: robots.txt, sitemap.xml and
 * llms.txt. Only the landing page is public; app, sign-in, API and admin stay
 * out (robots.txt here, X-Robots-Tag in SecurityHeaders).
 */
class SeoController extends Controller
{
    /** Areas crawlers must not visit. /login stays crawlable so its noindex is seen. */
    public const DISALLOWED = ['/admin', '/api/', '/tasks', '/family', '/account', '/invite/', '/login/'];

    public function robots(): Response
    {
        $lines = ['User-agent: *', 'Allow: /$'];
        foreach (array_unique([...self::DISALLOWED, '/'.AdminArea::path()]) as $path) {
            $lines[] = 'Disallow: '.$path;
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return $this->text(implode("\n", $lines)."\n");
    }

    public function sitemap(): Response
    {
        return response()
            ->view('seo.sitemap', ['urls' => LandingPage::urls()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /** Markdown summary for AI crawlers (llmstxt.org), always in English. */
    public function llms(ModuleRegistry $modules): Response
    {
        app()->setLocale('en');

        return response()
            ->view('seo.llms', [
                'activeModules' => $modules->active(),
                'upcoming' => PlannedModules::upcoming($modules),
                'urls' => LandingPage::urls(),
                'sourceUrl' => LandingPage::sourceUrl(),
                'registrationOpen' => (bool) config('familyos.registration_open'),
            ])
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    private function text(string $body): Response
    {
        return response($body)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
