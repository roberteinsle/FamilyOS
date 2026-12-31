<?php

namespace App\Models;

use Database\Factories\FamilyFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property string $id
 * @property string $name
 * @property Carbon|null $deletion_requested_at set when a parent asked to delete the family
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Family extends Model
{
    /** @use HasFactory<FamilyFactory> */
    use HasFactory, HasUuids;

    protected static function booted(): void
    {
        // The database removes members, tasks and their image rows by cascade; the photo files go here.
        static::deleted(function (Family $family) {
            Storage::disk('task-images')->deleteDirectory($family->id);
            Storage::disk('member-avatars')->deleteDirectory($family->id);
        });
    }

    protected $fillable = ['name'];

    /** Days between the deletion request and the purge. */
    public const DELETION_GRACE_DAYS = 30;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['deletion_requested_at' => 'datetime'];
    }

    /** When the family will be removed for good, or null if no deletion was requested. */
    public function deletionDueAt(): ?Carbon
    {
        return $this->deletion_requested_at?->copy()->addDays(self::DELETION_GRACE_DAYS);
    }

    /**
     * @return HasMany<Member, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * @return HasMany<Invitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }
}
