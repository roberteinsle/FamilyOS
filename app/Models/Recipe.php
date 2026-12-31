<?php

namespace App\Models;

use Database\Factories\RecipeFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A recipe of a family. family_id, created_by_id and image_id are internal
 * and only set by RecipeService and RecipeImageService (forceFill).
 *
 * @property string $id
 * @property string $family_id
 * @property string|null $created_by_id
 * @property string $title
 * @property string|null $description
 * @property string|null $source_url where the recipe comes from, e.g. a video (http/https)
 * @property string $category
 * @property int $portions
 * @property int|null $prep_minutes
 * @property list<string> $steps
 * @property list<string> $tags
 * @property string|null $image_id
 * @property bool $image_generated created by AI
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Family $family
 * @property-read Member|null $creator
 * @property-read Collection<int, RecipeIngredient> $ingredients
 * @property-read Collection<int, Member> $raters
 */
class Recipe extends Model
{
    /** @use HasFactory<RecipeFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /** Fixed categories (translated in categoryLabels()); everything finer is a tag. */
    public const CATEGORIES = ['main', 'starter', 'soup', 'salad', 'side', 'dessert', 'baking', 'snack', 'drink', 'other'];

    protected $fillable = ['title', 'description', 'source_url', 'category', 'portions', 'prep_minutes', 'steps', 'tags'];

    protected $attributes = [
        'category' => 'other',
        'portions' => 4,
        'steps' => '[]',
        'tags' => '[]',
        'image_generated' => false,
    ];

    protected function casts(): array
    {
        return [
            'portions' => 'integer',
            'prep_minutes' => 'integer',
            'steps' => 'array',
            'tags' => 'array',
            'image_generated' => 'boolean',
        ];
    }

    /** @return array<string, string> category => label in the current language */
    public static function categoryLabels(): array
    {
        return [
            'main' => __('Main course'),
            'starter' => __('Starter'),
            'soup' => __('Soup'),
            'salad' => __('Salad'),
            'side' => __('Side dish'),
            'dessert' => __('Dessert'),
            'baking' => __('Bread and baking'),
            'snack' => __('Snack'),
            'drink' => __('Drink'),
            'other' => __('Other'),
        ];
    }

    public function categoryLabel(): string
    {
        return self::categoryLabels()[$this->category] ?? $this->category;
    }

    /** Average of the family's stars, or null without a rating. */
    public function averageStars(): ?float
    {
        $average = $this->raters->avg('pivot.stars');

        return $average === null ? null : round((float) $average, 1);
    }

    public function starsBy(Member $member): ?int
    {
        $stars = $this->raters->firstWhere('id', $member->id)?->getRelationValue('pivot')?->getAttribute('stars');

        return $stars === null ? null : (int) $stars;
    }

    /**
     * @return BelongsTo<Family, $this>
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'created_by_id')->withTrashed();
    }

    /**
     * @return HasMany<RecipeIngredient, $this>
     */
    public function ingredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class)->orderBy('position');
    }

    /**
     * Members who rated the recipe; the pivot holds their stars.
     *
     * @return BelongsToMany<Member, $this>
     */
    public function raters(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'recipe_ratings')->withPivot('stars')->withTimestamps()->withTrashed();
    }
}
