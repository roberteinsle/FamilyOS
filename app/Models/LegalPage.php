<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Imprint, privacy policy or terms of use of this instance in one language.
 *
 * @property string $id
 * @property string $type imprint|privacy|terms
 * @property string $locale
 * @property string $content Markdown, rendered with HTML escaped
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class LegalPage extends Model
{
    use HasUuids;

    protected $fillable = ['type', 'locale', 'content'];
}
