<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string $channel push|mail|both|none
 */
class NotificationPreference extends Model
{
    public const CHANNELS = ['push', 'mail', 'both', 'none'];

    public const DEFAULT_CHANNEL = 'push';

    protected $fillable = ['type', 'channel'];
}
