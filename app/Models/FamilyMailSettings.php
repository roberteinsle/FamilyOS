<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * SMTP account of one family for family notifications. Only parents manage
 * it through FamilyMailService; the password is encrypted and never leaves
 * the server.
 *
 * @property string $id
 * @property string $family_id
 * @property string $host
 * @property int $port
 * @property string $encryption tls|ssl
 * @property string $username
 * @property string $password
 * @property string $from_address
 * @property string|null $from_name
 * @property bool $enabled
 * @property int $daily_limit
 * @property Carbon|null $sent_on
 * @property int $sent_today
 * @property Carbon|null $last_verified_at
 * @property Carbon|null $last_failure_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Family $family
 */
class FamilyMailSettings extends Model
{
    use HasUuids;

    protected $table = 'family_mail_settings';

    protected $fillable = ['host', 'port', 'username', 'password', 'from_address', 'from_name', 'enabled', 'daily_limit'];

    protected $hidden = ['password'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'port' => 'integer',
            'enabled' => 'boolean',
            'daily_limit' => 'integer',
            'sent_on' => 'date',
            'sent_today' => 'integer',
            'last_verified_at' => 'datetime',
            'last_failure_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Family, $this> */
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }
}
