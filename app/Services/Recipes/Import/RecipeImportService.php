<?php

namespace App\Services\Recipes\Import;

use App\Models\Member;
use App\Models\Recipe;
use App\Models\RecipeImport;
use App\Models\RecipeIngredient;
use App\Models\User;
use App\Services\Ai\AiException;
use App\Services\Ai\FamilyAiService;
use App\Services\Family\FamilyService;
use App\Services\Net\PageUnreachable;
use App\Services\Net\PublicPageFetcher;
use App\Services\Recipes\IngredientText;
use App\Support\ImageSanitizer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Reads a recipe from a link, text or photo. Starting answers at once, the
 * reading runs after the response, so a phone can share a link and be put
 * away; clients ask for the status. The result is a draft for the recipe
 * form, never a saved recipe.
 *
 * @phpstan-import-type Draft from RecipeDraft
 */
class RecipeImportService
{
    /** Being read at the same time per member. */
    public const MAX_READING = 3;

    public const KEEP_DAYS = 14;

    /** After this the process that was reading must have died. */
    private const STALE_MINUTES = 5;

    private const PHOTO_SIDE = 2000;

    public function __construct(
        private readonly FamilyService $families,
        private readonly FamilyAiService $ai,
        private readonly PublicPageFetcher $pages,
        private readonly VideoPostReader $videos,
        private readonly RecipeExtraction $extraction,
        private readonly ImageSanitizer $sanitizer,
    ) {}

    public function aiAvailable(User $actor): bool
    {
        return $this->ai->availableFor($this->families->memberOf($actor)->family_id);
    }

    /**
     * A url (with the text shared next to it, if any), a text or a photo. The same client UUID again
     * returns the same import (repeated request).
     *
     * @param  array{id?: string|null, url?: string|null, text?: string|null}  $data
     */
    public function start(User $actor, array $data, ?UploadedFile $photo = null): RecipeImport
    {
        $me = $this->families->memberOf($actor);

        if (! empty($data['id']) && ($existing = RecipeImport::query()->find($data['id'])) !== null) {
            return $existing->member_id === $me->id ? $existing : throw ValidationException::withMessages(['id' => __('This ID is already taken.')]);
        }

        $url = $data['url'] ?? null;
        $text = $data['text'] ?? null;
        if ($url === null && ! $this->ai->availableFor($me->family_id)) {
            throw ValidationException::withMessages([$photo === null ? 'text' : 'image' => __('This needs an AI key. A parent can add it on the family page.')]);
        }

        $this->failStale($me);
        if (RecipeImport::query()->where('member_id', $me->id)->where('status', RecipeImport::READING)->count() >= self::MAX_READING) {
            throw ValidationException::withMessages(['import' => __('Other recipes are still being read. Try again in a moment.')]);
        }

        $image = $photo === null ? null : $this->sanitizer->sanitize($photo->getRealPath() ?: '', self::PHOTO_SIDE)['data'];
        $import = new RecipeImport;
        $import->forceFill(array_filter(['id' => $data['id'] ?? null]) + [
            'family_id' => $me->family_id,
            'member_id' => $me->id,
            'kind' => $url !== null ? 'link' : ($image !== null ? 'photo' : 'text'),
            'status' => RecipeImport::READING,
            'source_url' => $url,
        ])->save();

        $locale = app()->getLocale();
        defer(fn () => $this->read($import, $text, $image, $locale));

        return $import;
    }

    /** @return Collection<int, RecipeImport> the actor's imports that are not a recipe yet, newest first */
    public function open(User $actor): Collection
    {
        $me = $this->families->memberOf($actor);
        $this->failStale($me);

        return RecipeImport::query()->where('member_id', $me->id)->latest()->limit(20)->get();
    }

    public function find(User $actor, string $id): RecipeImport
    {
        $me = $this->families->memberOf($actor);
        $this->failStale($me);

        return RecipeImport::query()->where('member_id', $me->id)->whereKey($id)->firstOr(fn () => throw new ModelNotFoundException);
    }

    /** Discarded, or saved as a recipe. */
    public function delete(User $actor, string $id): void
    {
        RecipeImport::query()->where('member_id', $this->families->memberOf($actor)->id)->whereKey($id)->delete();
    }

    /** The draft as an unsaved recipe for the form. */
    public function asRecipe(RecipeImport $import): Recipe
    {
        $draft = $import->draft ?? abort(404);
        $recipe = new Recipe(array_diff_key($draft, ['ingredients' => true]) + ['source_url' => $import->source_url]);
        $recipe->setRelation('ingredients', new Collection(array_map(
            fn (string $line) => new RecipeIngredient(IngredientText::parse($line)),
            $draft['ingredients'],
        )));

        return $recipe;
    }

    public function purgeExpired(): int
    {
        return (int) RecipeImport::query()->where('created_at', '<', now()->subDays(self::KEEP_DAYS))->delete();
    }

    private function read(RecipeImport $import, ?string $text, ?string $image, string $locale): void
    {
        // Slow page plus slow AI answer; PHP's own limit would leave the import hanging.
        set_time_limit(240);

        try {
            $draft = null;
            if ($import->source_url !== null) {
                try {
                    [$draft, $found] = $this->readLink($import, $locale);
                    $text = trim($text."\n\n".$found);
                } catch (PageUnreachable $e) {
                    // Apps often share the description with the link; that may be enough.
                    if ($text === null || ! $this->ai->availableFor($import->family_id)) {
                        throw $e;
                    }
                }
            }
            // Pages that build themselves in the browser arrive empty: nothing to pay an AI for.
            if ($draft === null && ($image !== null || trim((string) $text) !== '')) {
                $draft = $this->extraction->read($import->family_id, $text, $image, $locale);
            }
            $result = $draft === null ? ['status' => RecipeImport::FAILED, 'error' => 'no_recipe'] : ['status' => RecipeImport::READY, 'draft' => $draft];
        } catch (AiException $e) {
            $result = ['status' => RecipeImport::FAILED, 'error' => $e->reason];
        } catch (PageUnreachable) {
            $result = ['status' => RecipeImport::FAILED, 'error' => 'unreachable'];
        } catch (Throwable $e) {
            Log::error('Recipe import failed.', ['exception' => $e::class]);
            $result = ['status' => RecipeImport::FAILED, 'error' => 'failed'];
        }

        // Discarded in the meantime: nothing to update.
        if (RecipeImport::query()->whereKey($import->id)->exists()) {
            $import->forceFill($result)->save();
        }
    }

    /**
     * @return array{Draft|null, string} the recipe the page declares itself, and its text
     *
     * @throws AiException|PageUnreachable
     */
    private function readLink(RecipeImport $import, string $locale): array
    {
        $post = $this->videos->find((string) $import->source_url);
        if ($post === null) {
            $page = new RecipePage($this->pages->html((string) $import->source_url));

            return [$page->declaredRecipe(), $page->text()];
        }
        if (! $this->ai->availableFor($import->family_id)) {
            throw new AiException('needs_key');
        }

        return [null, mb_substr($this->videos->text($post, $locale), 0, 20000)];
    }

    private function failStale(Member $me): void
    {
        RecipeImport::query()->where('member_id', $me->id)->where('status', RecipeImport::READING)
            ->where('created_at', '<', now()->subMinutes(self::STALE_MINUTES))
            ->update(['status' => RecipeImport::FAILED, 'error' => 'failed']);
    }
}
