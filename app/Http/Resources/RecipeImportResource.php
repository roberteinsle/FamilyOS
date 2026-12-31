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

                    return ['amount' => $ingredient['amount'] === null ? null : (float) $ingredient['amount']] + $ingredient;
                }, $draft['ingredients']),
            ],
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
