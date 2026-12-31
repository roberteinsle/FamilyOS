<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The family's own AI provider key. Only parents manage it through
 * FamilyAiService; the key is encrypted and never leaves the server except
 * to the provider itself.
 *
 * @property string $id
 * @property string $family_id
 * @property string $provider
 * @property string $api_key
 * @property string $last4
 * @property Carbon|null $used_on
 * @property int $used_today
 * @property Carbon|null $last_verified_at
 */
class FamilyAiSettings extends Model
{
    use HasUuids;

    protected $table = 'family_ai_settings';

    protected $fillable = ['api_key'];

    protected $hidden = ['api_key'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'used_on' => 'date',
            'used_today' => 'integer',
            'last_verified_at' => 'datetime',
        ];
    }
}
