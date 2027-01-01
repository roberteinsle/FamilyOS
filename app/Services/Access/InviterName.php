<?php

namespace App\Services\Access;

use App\Models\Setting;
use App\Rules\PlainName;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The name in the question "How do you know …?" of the invitation form.
 * Set in the admin area and stored per instance, never in the repository;
 * without one the form asks "How do you know us?".
 */
class InviterName
{
    public const KEY = 'registration';

    public const MAX = 50;

    public function get(): ?string
    {
        $name = Setting::query()->find(self::KEY)?->value['inviter_name'] ?? null;

        return is_string($name) && $name !== '' ? $name : null;
    }

    /** @throws ValidationException */
    public function set(?string $name): void
    {
        $name = trim((string) $name);
        Validator::make(['name' => $name], ['name' => ['nullable', 'string', 'max:'.self::MAX, new PlainName]])->validate();

        $setting = Setting::query()->find(self::KEY) ?? new Setting;
        $setting->forceFill(['key' => self::KEY, 'value' => ['inviter_name' => $name === '' ? null : $name]])->save();
    }

    public function question(): string
    {
        $name = $this->get();

        return $name === null ? __('How do you know us?') : __('How do you know :name?', ['name' => $name]);
    }
}
