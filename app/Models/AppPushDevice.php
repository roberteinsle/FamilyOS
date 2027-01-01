<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A signed-in iPhone app that allowed notifications. Only
 * AppPushDeviceService writes these (forceFill).
 *
 * @property int $id
 * @property int $user_id
 * @property int $personal_access_token_id
 * @property string $device_token address Apple gave this app on this iPhone
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class AppPushDevice extends Model
{
    protected $fillable = [];

    protected $hidden = ['device_token'];
}
