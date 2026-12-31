<?php

namespace App\Http\Resources;

use App\Models\Member;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Recipe */
class RecipeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'source_url' => $this->source_url,
            'category' => $this->category,
            'portions' => $this->portions,
            'prep_minutes' => $this->prep_minutes,
            'ingredients' => $this->ingredients->map(fn (RecipeIngredient $ingredient) => [
                'amount' => $ingredient->amount === null ? null : (float) $ingredient->amount,
                'amount_max' => $ingredient->amount_max === null ? null : (float) $ingredient->amount_max,
                'unit' => $ingredient->unit,
                'name' => $ingredient->name,
                'note' => $ingredient->note,
            ])->values(),
            'steps' => $this->steps,
            'tags' => $this->tags,
            'stars' => $this->averageStars(),
            'ratings' => $this->raters->map(fn (Member $member) => ['member_id' => $member->id, 'stars' => $this->starsBy($member)])->values(),
            // Need the same authentication as the rest of the API; null without a photo.
            'image_url' => $this->imageUrl('full'),
            'thumb_url' => $this->imageUrl('thumb'),
            'image_generated' => $this->image_generated,
            'created_by_id' => $this->created_by_id,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }

    private function imageUrl(string $size): ?string
    {
        return $this->image_id === null ? null : route('api.recipes.image.show', ['recipe' => $this->id, 'size' => $size, 'v' => $this->image_id]);
    }
}
