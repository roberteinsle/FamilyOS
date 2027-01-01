<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Someone asks for an invitation to this instance. Written only through
 * AccessRequestService; nothing is mass assignable.
 *
 * @property string $id
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property string|null $phone
 * @property string $message
 * @property string $locale
 * @property Carbon|null $confirmed_at
 * @property string|null $confirmation_hash
 * @property Carbon|null $confirmation_expires_at
 * @property Carbon|null $decided_at
 * @property Carbon|null $declined_at
 * @property string|null $token_hash
 * @property Carbon|null $invitation_expires_at
 * @property Carbon|null $accepted_at
 * @property Carbon $created_at
 */
class AccessRequest extends Model
{
    use HasUuids;

    public const STATUS_UNCONFIRMED = 'unconfirmed';

    public const STATUS_NEW = 'new';

    public const STATUS_INVITED = 'invited';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_JOINED = 'joined';

    protected $fillable = [];

    protected $hidden = ['token_hash', 'confirmation_hash'];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'confirmation_expires_at' => 'datetime',
            'decided_at' => 'datetime',
            'declined_at' => 'datetime',
            'invitation_expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function fullName(): string
    {
        return $this->first_name.' '.$this->last_name;
    }

    public function status(): string
    {
        return match (true) {
            $this->accepted_at !== null => self::STATUS_JOINED,
            $this->confirmed_at === null => self::STATUS_UNCONFIRMED,
            $this->declined_at !== null => self::STATUS_DECLINED,
            $this->invitation_expires_at === null => self::STATUS_NEW,
            $this->invitation_expires_at->isFuture() => self::STATUS_INVITED,
            default => self::STATUS_EXPIRED,
        };
    }
}
