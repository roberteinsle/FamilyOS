<?php

namespace App\Services\Instance;

use App\Models\Family;
use App\Models\LegalPage;
use App\Models\Setting;
use App\Services\Access\AccessRequestService;
use App\Services\Ai\AiProvider;
use App\Services\Ai\AiProviders;
use App\Services\Push\ApnsSender;
use App\Services\Push\WebPushSender;
use App\Services\Recipes\Import\RecipeImportService;
use App\Support\Registration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The operator's details for imprint, privacy policy and terms of use, filled
 * in once in the admin area (App\Filament\Pages\LegalSettingsPage). generate()
 * turns them into the legal pages of every UI language from the templates in
 * resources/legal/{type}/{locale}.blade.php. Nothing of it is in the repository.
 *
 * The templates are a starting point and no legal advice.
 */
class LegalSettings
{
    public const KEY = 'legal';

    public const TEXT_MAX = 255;

    public const BLOCK_MAX = 2000;

    public const CUSTOM_MAX = 20000;

    /** Required to generate the imprint and the privacy policy (and the terms). */
    public const REQUIRED = ['name', 'street', 'postcode_city', 'email', 'log_retention_days'];

    /** Fields with several lines (addresses, contacts). */
    public const BLOCKS = [
        'responsible_mstv', 'supervisory_authority', 'professional_info', 'arbitration_body',
        'hosting_provider', 'mail_provider', 'cdn_provider', 'dpo', 'privacy_authority',
    ];

    /** Own Markdown at the start or end of a page. */
    public const CUSTOM = ['imprint_intro', 'imprint_outro', 'privacy_intro', 'privacy_outro'];

    /** @var array<string, mixed>|null */
    private ?array $stored = null;

    /**
     * Validation rules, used by the service and the admin form alike.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        $text = ['nullable', 'string', 'max:'.self::TEXT_MAX];
        $block = ['nullable', 'string', 'max:'.self::BLOCK_MAX];
        $custom = ['nullable', 'string', 'max:'.self::CUSTOM_MAX];

        $rules = [
            'name' => ['required', 'string', 'max:'.self::TEXT_MAX],
            'represented_by' => $text,
            'street' => ['required', 'string', 'max:'.self::TEXT_MAX],
            'postcode_city' => ['required', 'string', 'max:'.self::TEXT_MAX],
            'country' => $text,
            'email' => ['required', 'string', 'email', 'max:'.self::TEXT_MAX],
            'phone' => ['nullable', 'string', 'max:50', 'regex:/^[0-9+()\/ .-]*$/'],
            'vat_id' => ['nullable', 'string', 'max:50'],
            'register_court' => $text,
            'register_number' => ['nullable', 'string', 'max:100'],
            'consumer_arbitration' => ['nullable', 'boolean'],
            'log_retention_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'backup_retention_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ];
        foreach (self::BLOCKS as $field) {
            $rules[$field] = $block;
        }
        foreach (self::CUSTOM as $field) {
            $rules[$field] = $custom;
        }

        return $rules;
    }

    /**
     * The stored details, every field present (null when empty).
     *
     * @return array<string, mixed>
     */
    public function values(): array
    {
        $stored = $this->stored();
        $values = [];
        foreach (array_keys(self::rules()) as $field) {
            $values[$field] = $stored[$field] ?? null;
        }
        $values['consumer_arbitration'] = (bool) ($values['consumer_arbitration'] ?? false);

        return $values;
    }

    /** All required details are filled in, so pages can be generated. */
    public function complete(): bool
    {
        $values = $this->values();
        foreach (self::REQUIRED as $field) {
            if (blank($values[$field])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Saves the details. Empty fields are stored as null.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(array $data): void
    {
        $validated = Validator::make($data, self::rules())->validate();

        $value = [];
        foreach (array_keys(self::rules()) as $field) {
            $value[$field] = match (true) {
                $field === 'consumer_arbitration' => (bool) ($validated[$field] ?? false),
                in_array($field, ['log_retention_days', 'backup_retention_days'], true) => isset($validated[$field]) ? (int) $validated[$field] : null,
                default => $this->clean($validated[$field] ?? null),
            };
        }
        if ($value['email'] !== null) {
            $value['email'] = strtolower($value['email']);
        }

        $setting = Setting::query()->find(self::KEY) ?? new Setting;
        $setting->forceFill(['key' => self::KEY, 'value' => $value])->save();
        $this->stored = $value;
    }

    /**
     * Writes the page of one type in every UI language from the stored details,
     * replacing what was there. Returns the languages written.
     *
     * @return list<string>
     *
     * @throws ValidationException when required details are missing
     */
    public function generate(string $type): array
    {
        if (! in_array($type, InstanceService::LEGAL_TYPES, true)) {
            throw new \InvalidArgumentException("Unknown legal page type {$type}");
        }
        if (! $this->complete()) {
            throw ValidationException::withMessages([
                'name' => __('Fill in all required details and save them first.'),
            ]);
        }

        $pages = [];
        foreach (array_keys((array) config('familyos.locales')) as $locale) {
            $pages[$locale] = $this->render($type, $locale);
        }

        DB::transaction(function () use ($type, $pages) {
            foreach ($pages as $locale => $content) {
                LegalPage::query()->updateOrCreate(['type' => $type, 'locale' => $locale], ['content' => $content]);
            }
        });

        return array_keys($pages);
    }

    /** The Markdown of one page in one language, from the template (English if the language has none). */
    public function render(string $type, string $locale): string
    {
        $template = $this->templatePath($type, $locale) ?? $this->templatePath($type, 'en');
        if ($template === null) {
            throw new \RuntimeException("No template for legal page {$type}");
        }

        $markdown = view()->file($template, $this->templateData())->render();

        // Blade leaves empty lines where optional parts were left out.
        $markdown = preg_replace("/[ \t]+\n/", "\n", $markdown) ?? $markdown;
        $markdown = preg_replace("/\n{3,}/", "\n\n", $markdown) ?? $markdown;

        return trim($markdown)."\n";
    }

    private function templatePath(string $type, string $locale): ?string
    {
        if (! in_array($type, InstanceService::LEGAL_TYPES, true) || ! preg_match('/^[a-z]{2}$/', $locale)) {
            return null;
        }
        $path = resource_path("legal/{$type}/{$locale}.blade.php");

        return is_file($path) ? $path : null;
    }

    /**
     * What the templates get: every detail as safe Markdown (punctuation escaped,
     * line breaks kept), the operator's own Markdown as written, and facts about
     * the instance. Templates output these with {!! !!}; raw HTML is escaped later
     * when the page is rendered (InstanceService::render).
     *
     * @return array<string, mixed>
     */
    private function templateData(): array
    {
        $values = $this->values();
        $v = [];
        foreach ($values as $field => $value) {
            if (in_array($field, self::CUSTOM, true)) {
                $v[$field] = filled($value) ? trim((string) $value) : null;
            } elseif (is_string($value)) {
                $v[$field] = self::escape($value);
            } else {
                $v[$field] = $value;
            }
        }
        $v['email_link'] = filled($values['email'])
            ? '['.self::escape((string) $values['email']).'](mailto:'.rawurlencode((string) $values['email']).')'
            : null;
        $v['phone_link'] = filled($values['phone'])
            ? '['.self::escape((string) $values['phone']).'](tel:'.preg_replace('/[^0-9+]/', '', (string) $values['phone']).')'
            : null;

        $v['address'] = implode("\\\n", array_filter([$v['street'], $v['postcode_city'], $v['country']]));

        $aiProviders = app(AiProviders::class)->all();

        return [
            'v' => $v,
            'app' => self::escape((string) config('app.name')),
            'url' => self::escape((string) config('app.url')),
            'webPush' => WebPushSender::configured(),
            'appPush' => ApnsSender::configured(),
            'graceDays' => Family::DELETION_GRACE_DAYS,
            'accessRequests' => Registration::acceptsRequests(),
            'confirmDays' => AccessRequestService::CONFIRM_DAYS,
            'requestDays' => AccessRequestService::KEEP_DAYS,
            'invitationDays' => (int) config('familyos.invitation_ttl_days'),
            'aiProviders' => implode(', ', array_map(fn (AiProvider $provider) => $provider->name(), $aiProviders)),
            'openRouter' => isset($aiProviders['openrouter']),
            'appDays' => (int) config('familyos.apps.token_ttl_days'),
            'importDays' => RecipeImportService::KEEP_DAYS,
            'minimumAge' => (int) config('familyos.minimum_age'),
        ];
    }

    /** Text as Markdown that shows exactly this text: punctuation escaped, line breaks kept. */
    public static function escape(string $text): string
    {
        $lines = preg_split('/\R/', trim($text)) ?: [];
        $lines = array_map(
            fn (string $line) => preg_replace('/([\\\\`*_{}\[\]<>()#+\-.!|~&])/', '\\\\$1', trim($line)) ?? '',
            $lines,
        );

        // A backslash at the end of a line is a hard line break in Markdown.
        return implode("\\\n", array_filter($lines, fn (string $line) => $line !== ''));
    }

    private function clean(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $value = trim(str_replace("\r\n", "\n", $value));

        return $value === '' ? null : $value;
    }

    /** @return array<string, mixed> */
    private function stored(): array
    {
        if ($this->stored === null) {
            $value = Setting::query()->find(self::KEY)?->value;
            $this->stored = is_array($value) ? $value : [];
        }

        return $this->stored;
    }
}
