<?php

namespace App\Services\Seo;

use App\Models\Setting;
use App\Modules\ModuleRegistry;
use App\Support\AdminArea;
use App\Support\LandingPage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * SEO settings of the public landing page, edited by admins in the admin area
 * (App\Filament\Pages\SeoSettingsPage). Everything that is not set falls back
 * to the defaults from the code, so a fresh instance needs no setup.
 *
 * Admin area, API and the app itself always stay out of robots.txt and the
 * sitemap; no setting can change that (protectedPaths()).
 */
class SeoSettings
{
    public const KEY = 'seo';

    public const CACHE_KEY = 'settings.seo';

    /** Uploaded Open Graph image: private disk, served by SeoController::ogImage. */
    public const OG_DISK = 'local';

    public const OG_DIRECTORY = 'seo';

    /** @var list<string> */
    public const OG_MIME_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

    public const OG_MAX_KB = 2048;

    public const TITLE_MAX = 120;

    public const DESCRIPTION_MAX = 320;

    public const ROBOTS_MAX = 5000;

    public const LLMS_MAX = 20000;

    /**
     * Search engines whose site verification meta tag the landing page carries:
     * key in the settings => meta name.
     *
     * @var array<string, string>
     */
    public const VERIFICATION_SERVICES = [
        'google' => 'google-site-verification',
        'bing' => 'msvalidate.01',
    ];

    public const VERIFICATION_MAX = 100;

    /** Verification codes are plain tokens: nothing else ever reaches the HTML. */
    private const VERIFICATION_PATTERN = '/^[A-Za-z0-9_-]{1,'.self::VERIFICATION_MAX.'}$/';

    /** robots.txt directives allowed in the additional rules. */
    private const ROBOTS_DIRECTIVES = ['user-agent', 'allow', 'disallow', 'crawl-delay', 'sitemap'];

    /** @var array<string, mixed>|null */
    private ?array $stored = null;

    public function __construct(private readonly ModuleRegistry $modules) {}

    /** @return list<string> UI languages, the first is the default. */
    public function locales(): array
    {
        return array_keys((array) config('familyos.locales'));
    }

    public function defaultTitle(string $locale): string
    {
        return __('Share the mental load: free family task app', [], $locale).' · '.config('app.name');
    }

    public function defaultDescription(string $locale): string
    {
        return __('Get the mental load out of your head: with :app, mothers share tasks with the whole family and hear when something is done. Free, without ads, works offline too.', ['app' => config('app.name')], $locale);
    }

    public function customTitle(string $locale): ?string
    {
        return $this->localized('titles', $locale);
    }

    public function customDescription(string $locale): ?string
    {
        return $this->localized('descriptions', $locale);
    }

    /** Meta title of the landing page in a language (the whole <title>). */
    public function title(string $locale): string
    {
        return $this->customTitle($locale) ?? $this->defaultTitle($locale);
    }

    public function description(string $locale): string
    {
        return $this->customDescription($locale) ?? $this->defaultDescription($locale);
    }

    /** Relative path of the uploaded Open Graph image on OG_DISK, if there is one. */
    public function ogImagePath(): ?string
    {
        $path = $this->stored()['og_image'] ?? null;

        return is_string($path) && self::isOgImagePath($path) && Storage::disk(self::OG_DISK)->exists($path) ? $path : null;
    }

    public function hasCustomOgImage(): bool
    {
        return $this->ogImagePath() !== null;
    }

    /** Default Open Graph image (1200×630, no text, so it fits every language), built by scripts/build-social-preview.sh. */
    public const DEFAULT_OG_IMAGE = '/images/link-preview.png';

    public const DEFAULT_OG_IMAGE_WIDTH = 1200;

    public const DEFAULT_OG_IMAGE_HEIGHT = 630;

    /** Absolute URL of the Open Graph image: the upload, or the built-in image. */
    public function ogImageUrl(): string
    {
        return $this->hasCustomOgImage() ? route('seo.og-image') : url(self::DEFAULT_OG_IMAGE);
    }

    /** Languages whose landing page is in the sitemap, the hreflang links and indexable. */
    public function indexedLocales(): array
    {
        $stored = $this->stored()['indexed_locales'] ?? null;
        if (! is_array($stored)) {
            return $this->locales();
        }

        return array_values(array_intersect($this->locales(), $stored));
    }

    public function isIndexed(string $locale): bool
    {
        return in_array($locale, $this->indexedLocales(), true);
    }

    /** @return array<string, string> locale => URL, only indexed languages */
    public function indexedUrls(): array
    {
        return array_intersect_key(LandingPage::urls(), array_flip($this->indexedLocales()));
    }

    /**
     * hreflang x-default: "/", which sends each visitor to their language.
     * Only announced while the default language (English) is indexed, so it
     * never leads search engines to a page that is not indexed.
     */
    public function xDefaultUrl(): ?string
    {
        return $this->isIndexed(LandingPage::defaultLocale()) ? LandingPage::defaultUrl() : null;
    }

    /**
     * Paths that never get indexed: admin area, API, sign-in tokens and every
     * page of the app (one per active module). /login stays crawlable so its
     * noindex is seen.
     *
     * @return list<string>
     */
    public function protectedPaths(): array
    {
        $paths = ['/'.AdminArea::path(), '/admin', '/api/', '/account', '/family', '/invite/', '/login/', '/request-invitation', '/app/'];

        foreach ($this->modules->active() as $module) {
            try {
                $path = parse_url(route($module->routeName()), PHP_URL_PATH);
            } catch (Throwable) {
                continue;
            }
            if (is_string($path) && $path !== '' && $path !== '/') {
                $paths[] = $path;
            }
        }

        return array_values(array_unique($paths));
    }

    public function robotsExtra(): ?string
    {
        $extra = $this->stored()['robots_extra'] ?? null;

        return is_string($extra) && trim($extra) !== '' ? trim($extra) : null;
    }

    /** The robots.txt as served: fixed rules first, then the admin's additional rules. */
    public function robots(): string
    {
        $lines = ['User-agent: *', 'Allow: /$'];
        foreach ($this->indexedUrls() as $url) {
            $lines[] = 'Allow: '.parse_url($url, PHP_URL_PATH).'$';
        }
        foreach ($this->protectedPaths() as $path) {
            $lines[] = 'Disallow: '.$path;
        }

        if (($extra = $this->robotsExtra()) !== null) {
            $lines[] = '';
            $lines[] = '# Additional rules from the admin area';
            foreach (preg_split('/\R/', $extra) ?: [] as $line) {
                $lines[] = rtrim($line);
            }
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return implode("\n", $lines)."\n";
    }

    /** Own llms.txt text, or null for the generated one. */
    public function customLlms(): ?string
    {
        $llms = $this->stored()['llms'] ?? null;

        return is_string($llms) && trim($llms) !== '' ? trim($llms)."\n" : null;
    }

    /**
     * Why the additional robots.txt rules are rejected, or null when they are
     * fine. Allow rules must never open a protected path.
     */
    public function robotsRulesError(?string $rules): ?string
    {
        foreach (preg_split('/\R/', (string) $rules) ?: [] as $number => $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (! preg_match('/^([A-Za-z-]+)\s*:\s*(.*)$/', $line, $match) || ! in_array(strtolower($match[1]), self::ROBOTS_DIRECTIVES, true)) {
                return __('Line :line is not a robots.txt rule (User-agent, Allow, Disallow, Crawl-delay or Sitemap).', ['line' => $number + 1]);
            }

            if (strtolower($match[1]) === 'allow' && ! $this->allowIsSafe(trim($match[2]))) {
                return __('Line :line would open a protected area. Admin area, API and app always stay closed.', ['line' => $number + 1]);
            }
        }

        return null;
    }

    /**
     * Turns what the admin entered into the bare verification code: either the
     * code itself or the whole <meta> tag the search engine shows (then its
     * content is taken). Returns '' for empty input and null when the input is
     * not a valid code or is a tag of another search engine.
     */
    public static function normalizeVerification(string $service, mixed $input): ?string
    {
        if ($input === null || (is_string($input) && trim($input) === '')) {
            return '';
        }
        if (! is_string($input) || ! isset(self::VERIFICATION_SERVICES[$service])) {
            return null;
        }

        $value = trim($input);
        if (str_contains($value, '<') || preg_match('/\bcontent\s*=/i', $value)) {
            if (preg_match('/\bname\s*=\s*["\']?([^"\'\s>]+)/i', $value, $name)
                && strtolower($name[1]) !== self::VERIFICATION_SERVICES[$service]) {
                return null;
            }
            if (! preg_match('/\bcontent\s*=\s*["\']?([^"\'\s>]*)/i', $value, $content)) {
                return null;
            }
            $value = $content[1];
        }

        return preg_match(self::VERIFICATION_PATTERN, $value) === 1 ? $value : null;
    }

    /** Stored verification code of a search engine (key of VERIFICATION_SERVICES). */
    public function verification(string $service): ?string
    {
        $value = $this->stored()['verification'][$service] ?? null;

        return is_string($value) && preg_match(self::VERIFICATION_PATTERN, $value) === 1 ? $value : null;
    }

    /**
     * Meta tags for the landing page's <head>: meta name => code, only the ones set.
     *
     * @return array<string, string>
     */
    public function verificationTags(): array
    {
        $tags = [];
        foreach (self::VERIFICATION_SERVICES as $service => $name) {
            if (($code = $this->verification($service)) !== null) {
                $tags[$name] = $code;
            }
        }

        return $tags;
    }

    /**
     * Saves the settings. Empty fields go back to the default.
     *
     * @param  array<string, mixed>  $data  titles, descriptions (locale => text), og_image, indexed_locales, robots_extra, llms, verification (service => code or meta tag)
     *
     * @throws ValidationException
     */
    public function update(array $data): void
    {
        $locales = $this->locales();

        $validated = Validator::make($data, [
            'titles' => ['nullable', 'array'],
            'titles.*' => ['nullable', 'string', 'max:'.self::TITLE_MAX],
            'descriptions' => ['nullable', 'array'],
            'descriptions.*' => ['nullable', 'string', 'max:'.self::DESCRIPTION_MAX],
            'og_image' => ['nullable', 'string', 'max:255'],
            'indexed_locales' => ['nullable', 'array'],
            'indexed_locales.*' => ['string', 'in:'.implode(',', $locales)],
            'robots_extra' => ['nullable', 'string', 'max:'.self::ROBOTS_MAX],
            'llms' => ['nullable', 'string', 'max:'.self::LLMS_MAX],
            'verification' => ['nullable', 'array'],
            'verification.*' => ['nullable', 'string', 'max:500'],
        ])->after(function ($validator) use ($data) {
            foreach (array_keys(self::VERIFICATION_SERVICES) as $service) {
                if (self::normalizeVerification($service, $data['verification'][$service] ?? null) === null) {
                    $validator->errors()->add('verification.'.$service, __('Enter the code from the meta tag (letters, digits, - and _) or the whole tag.'));
                }
            }
            if (($error = $this->robotsRulesError(is_string($data['robots_extra'] ?? null) ? $data['robots_extra'] : null)) !== null) {
                $validator->errors()->add('robots_extra', $error);
            }
            $image = $data['og_image'] ?? null;
            if (is_string($image) && $image !== '' && ! self::isOgImagePath($image)) {
                $validator->errors()->add('og_image', __('The image could not be saved. Please upload it again.'));
            }
        })->validate();

        $value = [
            'titles' => $this->onlyLocales($validated['titles'] ?? [], $locales),
            'descriptions' => $this->onlyLocales($validated['descriptions'] ?? [], $locales),
            'og_image' => ($validated['og_image'] ?? null) ?: null,
            'indexed_locales' => array_values(array_intersect($locales, $validated['indexed_locales'] ?? [])),
            'robots_extra' => $this->clean($validated['robots_extra'] ?? null),
            'llms' => $this->clean($validated['llms'] ?? null),
            'verification' => array_filter(
                array_map(
                    fn (string $service) => self::normalizeVerification($service, $validated['verification'][$service] ?? null),
                    array_combine(array_keys(self::VERIFICATION_SERVICES), array_keys(self::VERIFICATION_SERVICES)),
                ),
                fn (?string $code) => $code !== null && $code !== '',
            ),
        ];

        // A replaced or removed image is deleted, so the disk keeps one at most.
        $previous = $this->stored()['og_image'] ?? null;
        if (is_string($previous) && $previous !== $value['og_image'] && self::isOgImagePath($previous)) {
            Storage::disk(self::OG_DISK)->delete($previous);
        }

        $setting = Setting::query()->find(self::KEY) ?? new Setting;
        $setting->forceFill(['key' => self::KEY, 'value' => $value])->save();

        Cache::forget(self::CACHE_KEY);
        $this->stored = null;
    }

    /**
     * Form state for the admin page: what is stored, with every language present.
     *
     * @return array<string, mixed>
     */
    public function formState(): array
    {
        $titles = $descriptions = [];
        foreach ($this->locales() as $locale) {
            $titles[$locale] = $this->customTitle($locale);
            $descriptions[$locale] = $this->customDescription($locale);
        }

        return [
            'titles' => $titles,
            'descriptions' => $descriptions,
            'og_image' => $this->ogImagePath(),
            'indexed_locales' => $this->indexedLocales(),
            'robots_extra' => $this->robotsExtra(),
            'llms' => $this->customLlms() !== null ? trim((string) $this->customLlms()) : null,
            'verification' => array_map(
                fn (string $service) => $this->verification($service),
                array_combine(array_keys(self::VERIFICATION_SERVICES), array_keys(self::VERIFICATION_SERVICES)),
            ),
        ];
    }

    /** Only files this service stores: seo/<name>.<png|jpg|jpeg|webp>, no traversal. */
    public static function isOgImagePath(string $path): bool
    {
        return preg_match('#^'.self::OG_DIRECTORY.'/[A-Za-z0-9_-]+\.(png|jpe?g|webp)$#', $path) === 1;
    }

    /** @return array<string, mixed> */
    private function stored(): array
    {
        if ($this->stored === null) {
            $value = Cache::rememberForever(self::CACHE_KEY, function (): array {
                $setting = Setting::query()->find(self::KEY);

                return $setting === null ? [] : $setting->value;
            });
            $this->stored = (array) $value;
        }

        return $this->stored;
    }

    private function localized(string $field, string $locale): ?string
    {
        $value = $this->stored()[$field][$locale] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * @param  array<mixed>  $values
     * @param  list<string>  $locales
     * @return array<string, string>
     */
    private function onlyLocales(array $values, array $locales): array
    {
        $result = [];
        foreach ($locales as $locale) {
            if (($text = $this->clean($values[$locale] ?? null)) !== null) {
                $result[$locale] = $text;
            }
        }

        return $result;
    }

    private function clean(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function allowIsSafe(string $path): bool
    {
        // Wildcards could match anything, so only plain paths may be allowed.
        if (str_contains($path, '*')) {
            return false;
        }

        $path = strtolower($path);
        foreach ($this->protectedPaths() as $protected) {
            if (str_starts_with($path, strtolower(rtrim($protected, '/')))) {
                return false;
            }
        }

        return true;
    }
}
