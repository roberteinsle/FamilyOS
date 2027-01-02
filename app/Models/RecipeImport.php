<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A recipe that is being read from a link, text or photo. Only the member who
 * started it sees it. The draft fills the recipe form; nothing becomes a
 * recipe until a person saves it. All fields are set by RecipeImportService.
 *
 * @property string $id
 * @property string $family_id
 * @property string $member_id
 * @property string $kind link|text|photo
 * @property string $status reading|ready|failed
 * @property string|null $source_url
 * @property array{title: string, description: string|null, category: string, portions: int, prep_minutes: int|null, ingredients: list<string>, steps: list<string>, tags: list<string>}|null $draft
 * @property string|null $error
 * @property string|null $image base64, only loaded by RecipeImportService::image()
 * @property bool $image_generated created by AI
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class RecipeImport extends Model
{
    use HasUuids;

    public const READING = 'reading';

    public const READY = 'ready';

    public const FAILED = 'failed';

    protected $fillable = [];

    protected $attributes = ['image_generated' => false];

    protected $hidden = ['image'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['draft' => 'array', 'image_generated' => 'boolean'];
    }

    /** Whether a picture of the page or video waits to become the recipe photo. */
    public function hasImage(): bool
    {
        return (bool) ($this->attributes['has_image'] ?? false);
    }

    /** What went wrong, in the reader's language. */
    public function errorMessage(): ?string
    {
        return match ($this->error) {
            null => null,
            'needs_key' => __('This page has no recipe the app can read on its own. With an AI key, which a parent can add on the family page, it could.'),
            'declined' => __('This page has no recipe the app can read on its own, and you did not allow reading with AI. You can change that in the app under Account.'),
            'unreachable' => __('This page could not be opened. It may be private or need a sign-in. Copy the text of the post and paste it here.'),
            'no_recipe' => __('No recipe was found there. Copy the text of the post and paste it here, or take a photo.'),
            'invalid_key' => __('The AI provider does not accept the key of your family. A parent can check it on the family page.'),
            'quota' => __('The AI account of your family has no credit left or reached its limit. A parent can check it at the provider.'),
            'daily_limit' => __('Your family has read as many recipes today as the app allows. Try again tomorrow.'),
            default => __('Reading the recipe did not work. Try again in a few minutes.'),
        };
    }
}
