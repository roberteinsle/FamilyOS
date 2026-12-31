<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Created and consumed only through MagicLinkService; nothing is mass assignable.
 *
 * @property int $id
 * @property string $email
 * @property string|null $invitation_id
 * @property string|null $locale
 * @property string|null $app_challenge
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 * @property-read Invitation|null $invitation
 */
class MagicLink extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Invitation, $this>
     */
    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }
}
