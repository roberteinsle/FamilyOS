<?php

namespace App\Services\Instance;

use App\Models\LegalPage;
use App\Modules\Contracts\Module;
use App\Modules\ModuleRegistry;
use App\Services\Auth\ReviewAccess;
use App\Services\Push\ApnsSender;
use App\Services\Push\WebPushSender;
use App\Support\Registration;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * What makes one FamilyOS instance different from another: operator, legal
 * pages, notice banner. Everything comes from config('familyos.instance') or
 * from the legal pages the operator writes in the admin area, never from code.
 */
class InstanceService
{
    /** Legal page types, in footer order. */
    public const LEGAL_TYPES = ['imprint', 'privacy', 'terms'];

    /** Raised only when a change breaks released native apps. */
    public const API_VERSION = 1;

    public function __construct(private readonly ModuleRegistry $modules) {}

    public function legalLabel(string $type): string
    {
        return match ($type) {
            'imprint' => __('Imprint'),
            'privacy' => __('Privacy policy'),
            'terms' => __('Terms of use'),
            default => throw new \InvalidArgumentException("Unknown legal page type {$type}"),
        };
    }

    /**
     * Links to the legal pages that exist: an external URL from the config wins,
     * otherwise the page written in the admin area. Types without either are left out.
     *
     * @return array<string, array{label: string, url: string}>
     */
    public function legalLinks(): array
    {
        $stored = LegalPage::query()->distinct()->pluck('type')->all();
        $links = [];
        foreach (self::LEGAL_TYPES as $type) {
            $url = $this->externalLegalUrl($type)
                ?? (in_array($type, $stored, true) ? route('legal.show', ['locale' => app()->getLocale(), 'type' => $type]) : null);
            if ($url !== null) {
                $links[$type] = ['label' => $this->legalLabel($type), 'url' => $url];
            }
        }

        return $links;
    }

    /** Configured external URL for a legal page; only http(s), anything else is ignored. */
    public function externalLegalUrl(string $type): ?string
    {
        $url = config("familyos.instance.{$type}_url");

        return is_string($url) && self::isWebUrl($url) ? $url : null;
    }

    /** The page in the wanted language, else English, else any language. */
    public function legalPage(string $type, string $locale): ?LegalPage
    {
        $pages = LegalPage::query()->where('type', $type)->get()->keyBy('locale');

        return $pages->get($locale) ?? $pages->get('en') ?? $pages->first();
    }

    /** Markdown to HTML with raw HTML escaped and unsafe links removed. */
    public function render(LegalPage $page): HtmlString
    {
        return new HtmlString(Str::markdown($page->content, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]));
    }

    /** Optional banner text for every page (maintenance, announcements). */
    public function notice(): ?string
    {
        $notice = trim((string) config('familyos.instance.notice'));

        return $notice === '' ? null : $notice;
    }

    /**
     * Public facts about the instance for the native apps and other clients
     * (GET /api/instance). Never contains secrets or personal data of families.
     *
     * @return array<string, mixed>
     */
    public function info(): array
    {
        $contact = config('familyos.instance.contact_email');

        return [
            'name' => config('app.name'),
            'version' => config('familyos.version'),
            'api_version' => self::API_VERSION,
            'url' => config('app.url'),
            'operator' => config('familyos.instance.operator') ?: null,
            'contact_email' => filter_var($contact, FILTER_VALIDATE_EMAIL) ? $contact : null,
            'registration_open' => Registration::isOpen(),
            'registration' => Registration::mode(),
            // Apps offer the sign-in with a code only while it is on (ReviewAccess).
            'code_login' => ReviewAccess::enabled(),
            'locales' => array_keys((array) config('familyos.locales')),
            'modules' => array_map(fn (Module $module) => [
                'key' => $module->key(),
                'label' => $module->label(),
            ], $this->modules->active()),
            'legal' => array_map(fn (array $link) => $link['url'], $this->legalLinks()),
            'notice' => $this->notice(),
            'limits' => [
                'members' => (int) config('familyos.limits.members') ?: null,
                'open_tasks' => (int) config('familyos.limits.open_tasks') ?: null,
                'recipes' => (int) config('familyos.limits.recipes') ?: null,
                'shopping_products' => (int) config('familyos.limits.shopping_products') ?: null,
            ],
            'push' => [
                'app_push' => ApnsSender::configured(),
                'web_push' => WebPushSender::configured(),
                'vapid_public_key' => WebPushSender::configured() ? config('familyos.push.public_key') : null,
            ],
        ];
    }

    private static function isWebUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['https', 'http'], true);
    }
}
