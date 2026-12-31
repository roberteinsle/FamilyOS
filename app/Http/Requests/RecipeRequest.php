<?php

namespace App\Http\Requests;

use App\Models\Recipe;
use App\Services\Recipes\IngredientText;
use App\Services\Recipes\RecipeService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Creating (title required) or updating (only the fields sent) a recipe. The
 * web form sends text: ingredients and steps one per line, tags with commas.
 *
 * @phpstan-import-type RecipeInput from RecipeService
 */
class RecipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('title'))) {
            $this->merge(['title' => trim($this->input('title'))]);
        }

        // Apps share a link with text around it ("Look at this: https://…").
        if (is_string($this->input('source_url')) && preg_match('~https?://\S+~i', $this->input('source_url'), $match)) {
            $this->merge(['source_url' => $match[0]]);
        }

        // An emptied text field arrives as null (ConvertEmptyStringsToNull) and clears the list.
        foreach (['steps_text', 'tags_text'] as $field) {
            if ($this->exists($field) && $this->input($field) === null) {
                $this->merge([$field => '']);
            }
        }

        // Pasted recipes often bring their own numbering ("1. ", "2) ").
        if (is_string($this->input('steps_text')) && ! $this->has('steps')) {
            $this->merge(['steps' => array_map(
                fn (string $line) => (string) preg_replace('/^\d{1,3}[.)]\s+/', '', $line),
                IngredientText::lines($this->input('steps_text')),
            )]);
        }

        if (is_string($this->input('tags_text')) && ! $this->has('tags')) {
            $this->merge(['tags' => explode(',', $this->input('tags_text'))]);
        }

        if (is_array($this->input('tags')) && array_filter($this->input('tags'), fn ($tag) => ! is_string($tag) && $tag !== null) === []) {
            $this->merge(['tags' => RecipeService::normalizeTags(array_values(array_map(strval(...), $this->input('tags'))))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'id' => $creating ? ['sometimes', 'nullable', 'uuid'] : ['prohibited'],
            'title' => [$creating ? 'required' : 'sometimes', 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            // Only shown as a link, never fetched by the server.
            'source_url' => ['sometimes', 'nullable', 'string', 'max:2048', 'url:http,https'],
            'category' => ['sometimes', Rule::in(Recipe::CATEGORIES)],
            'portions' => ['sometimes', 'integer', 'between:1,100'],
            'prep_minutes' => ['sometimes', 'nullable', 'integer', 'between:1,10000'],
            'steps' => ['sometimes', 'array', 'list', 'max:'.RecipeService::MAX_STEPS],
            'steps.*' => ['required', 'string', 'max:2000'],
            'tags' => ['sometimes', 'array', 'list', 'max:'.RecipeService::MAX_TAGS],
            'tags.*' => ['string', 'max:'.RecipeService::MAX_TAG_LENGTH],
            'ingredients' => ['sometimes', 'array', 'list', 'max:'.RecipeService::MAX_INGREDIENTS],
            'ingredients.*' => ['array:amount,amount_max,unit,name,note'],
            'ingredients.*.amount' => ['sometimes', 'nullable', 'numeric', 'gt:0', 'max:'.IngredientText::MAX_AMOUNT],
            'ingredients.*.amount_max' => ['sometimes', 'nullable', 'numeric', 'gt:ingredients.*.amount', 'max:'.IngredientText::MAX_AMOUNT],
            'ingredients.*.unit' => ['sometimes', 'nullable', 'string', 'max:50'],
            'ingredients.*.name' => ['required', 'string', 'max:255'],
            'ingredients.*.note' => ['sometimes', 'nullable', 'string', 'max:255'],
            'ingredients_text' => ['sometimes', 'nullable', 'string', 'max:30000', $this->checkLines(...)],
            // Web form and creating through the API; later changes through the API use POST /api/recipes/{id}/image.
            'image' => ['sometimes', 'nullable', ...array_slice(TaskImageRequest::imageRules(), 1)],
            'remove_image' => ['sometimes', 'boolean'],
            // The import this recipe comes from: its picture becomes the photo, then it is discarded.
            'import' => $creating ? ['sometimes', 'nullable', 'uuid'] : ['prohibited'],
        ];
    }

    /**
     * Only the fields the service knows; the web form's helper fields are dropped.
     *
     * @return RecipeInput
     */
    public function recipeData(): array
    {
        /** @var RecipeInput $data */
        $data = $this->safe()->only(['id', 'title', 'description', 'source_url', 'category', 'portions', 'prep_minutes', 'steps', 'tags', 'ingredients', 'ingredients_text']);

        return $data;
    }

    public function photo(): ?UploadedFile
    {
        $photo = $this->file('image');

        return $photo instanceof UploadedFile ? $photo : null;
    }

    public function importId(): ?string
    {
        $id = $this->validated('import');

        return is_string($id) ? $id : null;
    }

    private function checkLines(string $attribute, mixed $value, Closure $fail): void
    {
        $lines = IngredientText::lines((string) $value);

        if (count($lines) > RecipeService::MAX_INGREDIENTS) {
            $fail(__('A recipe can have at most :count ingredients.', ['count' => RecipeService::MAX_INGREDIENTS]));
        }
        foreach ($lines as $line) {
            if (mb_strlen($line) > 255) {
                $fail(__('This line is too long: ":line…"', ['line' => mb_substr($line, 0, 40)]));

                return;
            }
        }
    }
}
