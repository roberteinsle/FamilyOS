<?php

namespace App\Services\Recipes;

use App\Models\Family;
use App\Models\Recipe;
use App\Support\ImageSanitizer;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * The photo of a recipe: re-encoded without metadata, in two sizes, on the
 * private disk "recipe-images" under {family}/{recipe}/. Rights are checked
 * by RecipeService, the only caller besides the family purge.
 */
class RecipeImageService
{
    public const SIZES = ['full' => 1600, 'thumb' => 480];

    public function __construct(private ImageSanitizer $sanitizer) {}

    public function replace(Recipe $recipe, UploadedFile $photo, bool $generated = false): void
    {
        $old = $recipe->image_id;
        $new = (string) Str::uuid();
        $path = $photo->getRealPath() ?: '';

        try {
            foreach (self::SIZES as $size => $maxSide) {
                $this->disk()->put($this->path($recipe, $new, $size), $this->sanitizer->sanitize($path, $maxSide)['data']);
            }
            $recipe->forceFill(['image_id' => $new, 'image_generated' => $generated])->save();
        } catch (Throwable $e) {
            $this->deleteFiles($recipe, $new);
            throw $e;
        }

        $this->deleteAfterCommit($recipe, $old);
    }

    public function remove(Recipe $recipe): void
    {
        $old = $recipe->image_id;
        $recipe->forceFill(['image_id' => null, 'image_generated' => false])->save();
        $this->deleteAfterCommit($recipe, $old);
    }

    /** Absolute path of the file (404 without a photo). */
    public function file(Recipe $recipe, string $size): string
    {
        $path = $recipe->image_id === null ? null : $this->path($recipe, $recipe->image_id, $size);

        if ($path === null || ! $this->disk()->exists($path)) {
            abort(404);
        }

        return $this->disk()->path($path);
    }

    /** Used when the family is purged (rows go with the DB cascade). */
    public function deleteAllOfFamily(Family $family): void
    {
        $this->disk()->deleteDirectory($family->id);
    }

    /** The old photo stays until the change is certain. */
    private function deleteAfterCommit(Recipe $recipe, ?string $imageId): void
    {
        if ($imageId !== null) {
            DB::afterCommit(fn () => $this->deleteFiles($recipe, $imageId));
        }
    }

    private function deleteFiles(Recipe $recipe, string $imageId): void
    {
        $this->disk()->delete(array_map(fn (string $size) => $this->path($recipe, $imageId, $size), array_keys(self::SIZES)));
    }

    private function path(Recipe $recipe, string $imageId, string $size): string
    {
        return "{$recipe->family_id}/{$recipe->id}/{$imageId}-{$size}.webp";
    }

    private function disk(): Filesystem
    {
        return Storage::disk('recipe-images');
    }
}
