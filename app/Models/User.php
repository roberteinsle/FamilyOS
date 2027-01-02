<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Internal fields (is_admin, is_review, ai_consent*, last_login_at, age_confirmed_at, passkey_prompt_dismissed_at)
 * are not fillable; services set them with forceFill.
 *
 * @property int $id
 * @property string|null $name
 * @property string $email
 * @property string|null $locale
 * @property bool $is_admin
 * @property bool $is_review sample account for app reviews (ReviewAccess)
 * @property bool|null $ai_consent answer for ai_consent_provider (AiConsentService)
 * @property string|null $ai_consent_provider
 * @property Carbon|null $last_login_at
 * @property Carbon|null $age_confirmed_at
 * @property Carbon|null $passkey_prompt_dismissed_at
 * @property-read Member|null $member
 */
#[Fillable(['name', 'email', 'locale'])]
#[Hidden(['remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAvatar, HasName, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'age_confirmed_at' => 'datetime',
            'passkey_prompt_dismissed_at' => 'datetime',
            'is_admin' => 'boolean',
            'is_review' => 'boolean',
            'ai_consent' => 'boolean',
            'ai_consent_at' => 'datetime',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->is_admin;
    }

    public function getFilamentName(): string
    {
        return $this->name ?? $this->email;
    }

    /** Null falls back to the initials (InitialsAvatarProvider). */
    public function getFilamentAvatarUrl(): ?string
    {
        return $this->member?->avatarUrl();
    }

    /**
     * The member slot this account fills in its family (at most one).
     *
     * @return HasOne<Member, $this>
     */
    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    /**
     * Browsers of this account that allowed push notifications.
     *
     * @return HasMany<PushSubscription, $this>
     */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
    }
}
