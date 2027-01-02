<?php

namespace App\Services\Recipes\Import;

use App\Models\Member;
use App\Models\Recipe;
use App\Models\RecipeImport;
use App\Models\RecipeIngredient;
use App\Models\User;
use App\Notifications\RecipeImportFinishedNotification;
use App\Services\Ai\AiException;
use App\Services\Ai\FamilyAiService;
use App\Services\Family\FamilyService;
use App\Services\Net\PageUnreachable;
use App\Services\Net\PublicPageFetcher;
use App\Services\Recipes\IngredientText;
use App\Services\Recipes\RecipeImageService;
use App\Services\Recipes\RecipeService;
use App\Support\ImageSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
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
 * @phpstan-import-type RecipeInput from RecipeService
 */
class RecipeImportService
{
    /** Being read at the same time per member. */
    public const MAX_READING = 3;

    public const KEEP_DAYS = 14;

    /** After this the process that was reading must have died. */
    private const STALE_MINUTES = 5;

    private const PHOTO_SIDE = 2000;

    /** Pictures tried until one works. */
    private const MAX_IMAGE_TRIES = 3;

    public function __construct(
        private readonly FamilyService $families,
        private readonly FamilyAiService $ai,
        private readonly PublicPageFetcher $pages,
        private readonly VideoPostReader $videos,
        private readonly RecipeExtraction $extraction,
        private readonly ImageSanitizer $sanitizer,
        private readonly RecipeService $recipes,
        private readonly RecipePicture $pictures,
    ) {}

    public function aiAvailable(User $actor): bool
    {
        return $this->ai->availableFor($this->families->memberOf($actor)->family_id);
    }

    /**
     * A url (with the text shared next to it, if any), a text or a photo. The same client UUID again
     * returns the same import (repeated request). With $notify the member hears when it is done:
     * for apps, where a link is shared and the phone put away, not for browsers, which wait on the page.
     * Without $useAi (the person did not agree) only pages with recipe data can be read.
     *
     * @param  array{id?: string|null, url?: string|null, text?: string|null}  $data
     */
    public function start(User $actor, array $data, ?UploadedFile $photo = null, bool $notify = false, bool $useAi = true): RecipeImport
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

        if ($url === null && ! $useAi) {
            throw ValidationException::withMessages([$photo === null ? 'text' : 'image' => __('This needs AI, and you did not allow reading with AI. You can change that in the app under Account.')]);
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
        defer(function () use ($actor, $import, $text, $image, $locale, $notify, $useAi) {
            if ($this->read($import, $text, $image, $locale, $useAi) && $notify) {
                $actor->notify(new RecipeImportFinishedNotification($import, $locale));
            }
        });

        return $import;
    }

    /** @return Collection<int, RecipeImport> the actor's imports that are not a recipe yet, newest first */
    public function open(User $actor): Collection
    {
        $me = $this->families->memberOf($actor);
        $this->failStale($me);

        return $this->own($me)->latest()->limit(20)->get();
    }

    public function find(User $actor, string $id): RecipeImport
    {
        $me = $this->families->memberOf($actor);
        $this->failStale($me);

        return $this->own($me)->whereKey($id)->firstOr(fn () => throw new ModelNotFoundException);
    }

    /** The picture found with the recipe (WebP; 404 without one). */
    public function image(User $actor, string $id): string
    {
        return $this->storedImage($actor, $id) ?? throw new ModelNotFoundException;
    }

    /**
     * Saves a checked draft as a recipe and discards the import. Its picture
     * becomes the photo unless the person chose another one or none.
     *
     * @param  RecipeInput  $data
     */
    public function saveRecipe(User $actor, array $data, ?UploadedFile $photo, ?string $importId, bool $withoutImage): Recipe
    {
        if ($importId === null) {
            return $this->recipes->create($actor, $data, $photo);
        }

        $image = $photo === null && ! $withoutImage ? $this->storedImage($actor, $importId) : null;
        $file = null;
        $generated = false;
        try {
            if ($image !== null) {
                $generated = $this->find($actor, $importId)->image_generated;
                $file = (string) tempnam(sys_get_temp_dir(), 'import-');
                File::put($file, $image);
                $photo = new UploadedFile($file, 'import.webp', 'image/webp', test: true);
            }
            $recipe = $this->recipes->create($actor, $data, $photo, $generated);
        } finally {
            if ($file !== null) {
                File::delete($file);
            }
        }
        $this->delete($actor, $importId);

        return $recipe;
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

    /** False when the import was discarded in the meantime. */
    private function read(RecipeImport $import, ?string $text, ?string $image, string $locale, bool $useAi): bool
    {
        // Slow page plus slow AI answer; PHP's own limit would leave the import hanging.
        set_time_limit(240);

        try {
            $draft = null;
            $images = [];
            if ($import->source_url !== null) {
                try {
                    [$draft, $found, $images] = $this->readLink($import, $locale, $useAi);
                    $text = trim($text."\n\n".$found);
                } catch (PageUnreachable $e) {
                    // Apps often share the description with the link; that may be enough.
                    if ($text === null || ! $useAi || ! $this->ai->availableFor($import->family_id)) {
                        throw $e;
                    }
                }
            }
            // Pages that build themselves in the browser arrive empty: nothing to pay an AI for.
            if ($draft === null && ($image !== null || trim((string) $text) !== '')) {
                if (! $useAi) {
                    throw new AiException('declined');
                }
                $draft = $this->extraction->read($import->family_id, $text, $image, $locale);
            }
            $result = $draft === null ? ['status' => RecipeImport::FAILED, 'error' => 'no_recipe'] : ['status' => RecipeImport::READY, 'draft' => $draft, ...$this->findImage($import->family_id, $draft, $images, $useAi)];
        } catch (AiException $e) {
            $result = ['status' => RecipeImport::FAILED, 'error' => $e->reason];
        } catch (PageUnreachable) {
            $result = ['status' => RecipeImport::FAILED, 'error' => 'unreachable'];
        } catch (Throwable $e) {
            Log::error('Recipe import failed.', ['exception' => $e::class]);
            $result = ['status' => RecipeImport::FAILED, 'error' => 'failed'];
        }

        if (! RecipeImport::query()->whereKey($import->id)->exists()) {
            return false;
        }

        return $import->forceFill($result)->save();
    }

    /**
     * @return array{Draft|null, string, list<string>} the recipe the page declares itself, its text and pictures
     *
     * @throws AiException|PageUnreachable
     */
    private function readLink(RecipeImport $import, string $locale, bool $useAi): array
    {
        $post = $this->videos->find((string) $import->source_url);
        if ($post === null) {
            $page = new RecipePage($this->pages->html((string) $import->source_url));

            $images = $page->images((string) $import->source_url); // Before text(), which drops the scripts.

            return [$page->declaredRecipe(), $page->text(), $images];
        }
        if (! $this->ai->availableFor($import->family_id)) {
            throw new AiException('needs_key');
        }
        if (! $useAi) {
            throw new AiException('declined');
        }

        $found = $this->videos->read($post, $locale);

        return [null, mb_substr($found['text'], 0, 20000), $found['images']];
    }

    /**
     * The picture of the video or page, else one the family's AI creates. A recipe
     * without a picture is still a recipe: nothing here may fail the import.
     *
     * @param  Draft  $draft
     * @param  list<string>  $urls
     * @return array{image?: string, image_generated?: bool}
     */
    private function findImage(string $familyId, array $draft, array $urls, bool $useAi): array
    {
        foreach (array_slice($urls, 0, self::MAX_IMAGE_TRIES) as $url) {
            try {
                return ['image' => $this->encode($this->pages->image($url))];
            } catch (Throwable $e) {
                Log::info('Recipe picture not usable.', ['host' => parse_url($url, PHP_URL_HOST), 'error' => $e->getMessage()]);
            }
        }

        try {
            return $useAi && $this->pictures->available($familyId)
                ? ['image' => $this->encode($this->pictures->draw($familyId, $draft)), 'image_generated' => true]
                : [];
        } catch (Throwable $e) {
            Log::info('Recipe picture not created.', ['error' => $e instanceof AiException ? $e->reason : $e::class]);

            return [];
        }
    }

    /** Untrusted bytes as base64 of a clean WebP. */
    private function encode(string $data): string
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'import-');
        try {
            File::put($file, $data);

            return base64_encode($this->sanitizer->sanitize($file, RecipeImageService::SIZES['full'])['data']);
        } finally {
            File::delete($file);
        }
    }

    /** @return Builder<RecipeImport> the member's imports without the picture itself */
    private function own(Member $me): Builder
    {
        return RecipeImport::query()->where('member_id', $me->id)
            ->select(['id', 'family_id', 'member_id', 'kind', 'status', 'source_url', 'draft', 'error', 'image_generated', 'created_at', 'updated_at'])
            ->selectRaw('image is not null as has_image');
    }

    private function storedImage(User $actor, string $id): ?string
    {
        $image = RecipeImport::query()->where('member_id', $this->families->memberOf($actor)->id)->whereKey($id)->value('image');

        return is_string($image) ? (string) base64_decode($image, true) : null;
    }

    private function failStale(Member $me): void
    {
        RecipeImport::query()->where('member_id', $me->id)->where('status', RecipeImport::READING)
            ->where('created_at', '<', now()->subMinutes(self::STALE_MINUTES))
            ->update(['status' => RecipeImport::FAILED, 'error' => 'failed']);
    }
}
