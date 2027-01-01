<?php

namespace App\Services\Access;

use App\Models\Setting;
use App\Rules\PlainName;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * What the two ways into the app say on this instance: the name in the question
 * "How do you know …?" of the invitation form, the full name in the mail that
 * thanks for a request, and an own guide to setting up a
 * server for the way "Host it yourself". Set in the admin area and stored per
 * instance, never in the repository.
 */
class RegistrationSettings
{
    public const KEY = 'registration';

    public const NAME_MAX = 50;

    public const URL_MAX = 255;

    /** @return array{inviter_name: ?string, inviter_full_name: ?string, guide_url: ?string, guide_locale: ?string} */
    public function values(): array
    {
        $stored = Setting::query()->find(self::KEY)->value ?? [];
        $text = fn (string $key): ?string => is_string($stored[$key] ?? null) && $stored[$key] !== '' ? $stored[$key] : null;

        return ['inviter_name' => $text('inviter_name'), 'inviter_full_name' => $text('inviter_full_name'), 'guide_url' => $text('guide_url'), 'guide_locale' => $text('guide_locale')];
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function update(array $data): void
    {
        $data = array_map(fn (mixed $value): mixed => is_string($value) && trim($value) === '' ? null : (is_string($value) ? trim($value) : $value), $data);

        $value = Validator::make($data, [
            'inviter_name' => ['nullable', 'string', 'max:'.self::NAME_MAX, new PlainName],
            'inviter_full_name' => ['nullable', 'string', 'max:'.self::NAME_MAX, new PlainName],
            'guide_url' => ['nullable', 'string', 'url:https', 'max:'.self::URL_MAX],
            'guide_locale' => ['nullable', 'string', Rule::in(array_keys((array) config('familyos.locales')))],
        ])->validate();

        $setting = Setting::query()->find(self::KEY) ?? new Setting;
        $setting->forceFill(['key' => self::KEY, 'value' => $value])->save();
    }

    public function question(): string
    {
        $name = $this->values()['inviter_name'];

        return $name === null ? __('How do you know us?') : __('How do you know :name?', ['name' => $name]);
    }

    /** Who approves requests, for the mail to the person who asked. */
    public function decider(): ?string
    {
        $values = $this->values();

        return $values['inviter_full_name'] ?? $values['inviter_name'];
    }

    /** The own guide for readers of this language; without a language it is for everyone. */
    public function serverGuideUrl(string $locale): ?string
    {
        $values = $this->values();

        return in_array($values['guide_locale'], [null, $locale], true) ? $values['guide_url'] : null;
    }
}
