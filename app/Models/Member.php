<?php

namespace App\Models;

use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A person in a family. user_id links an account; members without one
 * (e.g. small children) are managed by the parents. family_id, user_id and
 * role are internal and only set by FamilyService (forceFill).
 *
 * @property string $id
 * @property string $family_id
 * @property int|null $user_id
 * @property string $name
 * @property string $role
 * @property string|null $avatar_id profile picture, only set by MemberAvatarService
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Family $family
 * @property-read User|null $user
 */
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    public const ROLE_PARENT = 'parent';

    public const ROLE_CHILD = 'child';

    public const ROLES = [self::ROLE_PARENT, self::ROLE_CHILD];

    protected $fillable = ['name'];

    /**
     * @return BelongsTo<Family, $this>
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Invitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /** File of the profile picture on the disk "member-avatars", or null without one. */
    public function avatarPath(): ?string
    {
        return $this->avatar_id === null ? null : "{$this->family_id}/{$this->id}/{$this->avatar_id}.webp";
    }

    /** URL of the profile picture for the browser; it changes with every new picture. */
    public function avatarUrl(): ?string
    {
        return $this->avatar_id === null ? null : route('family.members.avatar.show', ['member' => $this->id, 'v' => $this->avatar_id]);
    }

    /** Shown in the avatar without a picture. */
    public function initial(): string
    {
        return mb_strtoupper(mb_substr(trim($this->name), 0, 1));
    }

    public function isParent(): bool
    {
        return $this->role === self::ROLE_PARENT;
    }
}
