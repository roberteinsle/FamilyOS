<?php

namespace App\Http\Resources;

use App\Models\RecipeImport;
use App\Services\Recipes\IngredientText;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The draft has the fields POST /api/recipes accepts.
 *
 * @mixin RecipeImport
 */
class RecipeImportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $draft = $this->draft;

        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'status' => $this->status,
            'source_url' => $this->source_url,
            'error' => $this->error,
            'error_message' => $this->errorMessage(),
            'draft' => $draft === null ? null : [
                ...$draft,
                'source_url' => $this->source_url,
                'ingredients' => array_map(function (string $line) {
                    $ingredient = IngredientText::parse($line);

                    return [
                        'amount' => $ingredient['amount'] === null ? null : (float) $ingredient['amount'],
                        'amount_max' => $ingredient['amount_max'] === null ? null : (float) $ingredient['amount_max'],
                    ] + $ingredient;
                }, $draft['ingredients']),
            ],
            // The picture found with the recipe; POST /api/recipes with "import" takes it over.
            'image_url' => $this->hasImage() ? route('api.recipe-imports.image', $this->id) : null,
            'image_generated' => $this->image_generated,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
