<?php

namespace App\Services\Recipes;

use App\Models\Family;
use App\Models\Member;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\User;
use App\Services\Family\FamilyLimits;
use App\Services\Family\FamilyService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * All changes to recipes. Rights as for tasks: every family member adds
 * recipes and rates them; changing or deleting one is up to its creator and
 * the parents. Creating with the same client UUID is idempotent.
 *
 * @phpstan-type RecipeInput array{id?: string|null, title?: string, description?: string|null, source_url?: string|null, category?: string, portions?: int, prep_minutes?: int|null, steps?: list<string>, tags?: list<string>, ingredients?: list<array{amount?: float|int|string|null, amount_max?: float|int|string|null, unit?: string|null, name: string, note?: string|null}>, ingredients_text?: string|null}
 */
class RecipeService
{
    public const MAX_INGREDIENTS = 100;

    public const MAX_STEPS = 100;

    public const MAX_TAGS = 10;

    public const MAX_TAG_LENGTH = 40;

    public function __construct(private FamilyService $families, private FamilyLimits $limits, private RecipeImageService $images) {}

    /**
     * All recipes of the user's family (403 without a family).
     *
     * @return Builder<Recipe>
     */
    public function visibleTo(User $user): Builder
    {
        return Recipe::query()->where('family_id', $this->families->memberOf($user)->family_id);
    }

    /**
     * @return Builder<Recipe>
     */
    public function list(User $user, RecipeFilter $filter): Builder
    {
        return $filter->apply($this->visibleTo($user));
    }

    /**
     * Every tag the family uses, sorted.
     *
     * @return list<string>
     */
    public function tags(User $user): array
    {
        return array_values($this->visibleTo($user)->pluck('tags')->flatten()->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->all());
    }

    /**
     * Categories with at least one recipe, in their fixed order.
     *
     * @return list<string>
     */
    public function categories(User $user): array
    {
        return array_values(array_intersect(Recipe::CATEGORIES, $this->visibleTo($user)->distinct()->pluck('category')->all()));
    }

    /**
     * Every current recipe of a family for the family export. Rights are
     * checked by the caller (FamilyDataService: parents only).
     *
     * @return Collection<int, Recipe>
     */
    public function forExport(Family $family): Collection
    {
        return Recipe::query()->where('family_id', $family->id)->with(['ingredients', 'raters'])->orderBy('created_at')->get();
    }

    /**
     * @param  RecipeInput  $data
     */
    public function create(User $actor, array $data, ?UploadedFile $photo = null, bool $generatedPhoto = false): Recipe
    {
        $me = $this->families->memberOf($actor);

        if (! empty($data['id'])) {
            $existing = Recipe::withTrashed()->whereKey($data['id'])->first();
            if ($existing !== null) {
                // Replayed request from an offline queue: same recipe, same answer.
                if ($existing->family_id === $me->family_id && $existing->created_by_id === $me->id) {
                    return $existing;
                }

                throw ValidationException::withMessages(['id' => __('This ID is already taken.')]);
            }
        }

        $this->limits->assertCanAddRecipe($me->family_id);

        $recipe = new Recipe;
        $recipe->forceFill(array_filter(['id' => $data['id'] ?? null]) + [
            'family_id' => $me->family_id,
            'created_by_id' => $me->id,
        ]);

        return $this->save($recipe, $data, $photo, $generatedPhoto);
    }

    /**
     * Changes only the fields sent. ingredients, steps and tags replace the whole list.
     *
     * @param  RecipeInput  $data
     */
    public function update(User $actor, Recipe $recipe, array $data, ?UploadedFile $photo = null): Recipe
    {
        $this->mayChange($actor, $recipe);

        return $this->save($recipe, $data, $photo);
    }

    public function delete(User $actor, Recipe $recipe): void
    {
        $this->mayChange($actor, $recipe);

        // Soft delete keeps a tombstone for offline clients; the photo goes for good.
        $this->images->remove($recipe);
        $recipe->delete();
    }

    /** Sets or (null) removes the actor's own stars. */
    public function rate(User $actor, Recipe $recipe, ?int $stars): Recipe
    {
        $me = $this->sameFamily($actor, $recipe);

        DB::transaction(function () use ($recipe, $me, $stars) {
            if ($stars === null) {
                $recipe->raters()->detach($me->id);
            } else {
                $recipe->raters()->syncWithoutDetaching([$me->id => ['stars' => $stars]]);
            }
            $recipe->touch(); // Offline clients sync by updated_at.
        });

        return $recipe->unsetRelation('raters');
    }

    public function setPhoto(User $actor, Recipe $recipe, UploadedFile $photo): Recipe
    {
        $this->mayChange($actor, $recipe);
        $this->images->replace($recipe, $photo);

        return $recipe;
    }

    public function removePhoto(User $actor, Recipe $recipe): Recipe
    {
        $this->mayChange($actor, $recipe);
        $this->images->remove($recipe);

        return $recipe;
    }

    /** Whether the member may change or delete the recipe (views hide the buttons, mayChange() enforces it). */
    public static function canChange(Member $member, Recipe $recipe): bool
    {
        return $member->isParent() || $recipe->created_by_id === $member->id;
    }

    public function mayChange(User $actor, Recipe $recipe): Member
    {
        $me = $this->sameFamily($actor, $recipe);

        if (! self::canChange($me, $recipe)) {
            throw new AuthorizationException(__('Only the creator or a parent can change this recipe.'));
        }

        return $me;
    }

    /** The actor's member, if the recipe belongs to their family (404 otherwise). */
    public function sameFamily(User $actor, Recipe $recipe): Member
    {
        $me = $this->families->memberOf($actor);

        if ($recipe->family_id !== $me->family_id) {
            abort(404);
        }

        return $me;
    }

    /**
     * @param  RecipeInput  $data
     */
    private function save(Recipe $recipe, array $data, ?UploadedFile $photo, bool $generatedPhoto = false): Recipe
    {
        $recipe->fill(array_intersect_key($data, array_flip(['title', 'description', 'source_url', 'category', 'portions', 'prep_minutes', 'steps'])));

        if (array_key_exists('tags', $data)) {
            $recipe->tags = self::normalizeTags($data['tags']);
        }

        // Everything or nothing: an unreadable photo leaves no half-saved recipe behind.
        DB::transaction(function () use ($recipe, $data, $photo, $generatedPhoto) {
            $recipe->updated_at = now(); // Also when only the ingredients change.
            $recipe->save();

            if (array_key_exists('ingredients_text', $data)) {
                $this->replaceIngredients($recipe, $this->readIngredients($recipe, (string) $data['ingredients_text']));
            } elseif (array_key_exists('ingredients', $data)) {
                $this->replaceIngredients($recipe, $data['ingredients']);
            }

            if ($photo !== null) {
                $this->images->replace($recipe, $photo, $generatedPhoto);
            }
        });

        return $recipe;
    }

    /**
     * Lines the user did not touch keep their exact values, e.g. a unit that
     * came in through the API and that IngredientText does not know.
     *
     * @return list<array{amount: string|null, amount_max: string|null, unit: string|null, name: string, note: string|null}>
     */
    private function readIngredients(Recipe $recipe, string $text): array
    {
        $known = [];
        foreach ($recipe->ingredients()->get() as $ingredient) {
            $known[$ingredient->line()] = $ingredient;
        }

        return array_map(function (string $line) use ($known) {
            $same = $known[$line] ?? null;

            return $same instanceof RecipeIngredient
                ? ['amount' => $same->amount, 'amount_max' => $same->amount_max, 'unit' => $same->unit, 'name' => $same->name, 'note' => $same->note]
                : IngredientText::parse($line);
        }, IngredientText::lines($text));
    }

    /**
     * @param  list<array{amount?: float|int|string|null, amount_max?: float|int|string|null, unit?: string|null, name: string, note?: string|null}>  $ingredients
     */
    private function replaceIngredients(Recipe $recipe, array $ingredients): void
    {
        $recipe->ingredients()->delete();

        foreach ($ingredients as $position => $data) {
            $ingredient = new RecipeIngredient($data);
            $ingredient->forceFill(['recipe_id' => $recipe->id, 'position' => $position])->save();
        }

        $recipe->unsetRelation('ingredients');
    }

    /**
     * Lower case and without "#", so "Quick" and "#quick" are one tag.
     *
     * @param  list<string>  $tags
     * @return list<string>
     */
    public static function normalizeTags(array $tags): array
    {
        $clean = array_map(fn (string $tag) => mb_strtolower(trim(ltrim(trim($tag), '#'))), $tags);

        return array_values(array_unique(array_filter($clean, fn (string $tag) => $tag !== '')));
    }
}
