<?php

namespace App\Http\Requests;

use App\Models\ShoppingProduct;
use App\Services\Shopping\ShoppingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One product on the shopping list; only the fields sent change.
 *
 * @phpstan-import-type ProductChange from ShoppingService
 */
class ShoppingItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'note', 'shop', 'brand'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim((string) preg_replace('/\s+/u', ' ', $this->input($field))) ?: null]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'quantity' => ['sometimes', 'integer', 'between:0,99'],
            'got' => ['sometimes', 'boolean'],
            'note' => ['sometimes', 'nullable', 'string', 'max:100'],
            'shop' => ['sometimes', 'nullable', 'string', 'max:40'],
            'brand' => ['sometimes', 'nullable', 'string', 'max:40'],
            'category' => ['sometimes', Rule::in(ShoppingProduct::CATEGORIES)],
            'hidden' => ['sometimes', 'boolean'],
        ];
    }

    /** @return ProductChange */
    public function change(): array
    {
        $data = $this->validated();
        foreach (['got', 'hidden'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = $this->boolean($field);
            }
        }
        if (isset($data['quantity'])) {
            $data['quantity'] = (int) $data['quantity'];
        }

        /** @var ProductChange $data */
        return $data;
    }
}
