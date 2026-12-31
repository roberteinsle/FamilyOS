<?php

namespace App\Models;

use App\Services\Recipes\IngredientText;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * One line of a recipe's ingredient list. Only written by RecipeService, which
 * always replaces the whole list.
 *
 * @property string $id
 * @property string $recipe_id
 * @property int $position
 * @property string|null $amount decimal with two places
 * @property string|null $amount_max upper end of a range
 * @property string|null $unit
 * @property string $name
 * @property string|null $note
 */
class RecipeIngredient extends Model
{
    use HasUuids;

    protected $fillable = ['amount', 'amount_max', 'unit', 'name', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'amount_max' => 'decimal:2'];
    }

    /** "½ tsp", "500 g", "1–2 slices", "2" or an empty string. */
    public function quantity(): string
    {
        $max = $this->amount_max === null ? '' : '–'.IngredientText::formatAmount($this->amount_max);

        return trim(IngredientText::formatAmount($this->amount).$max.' '.$this->unit);
    }

    /** The line as it stands in the form, e.g. "500 g flour (sifted)". */
    public function line(): string
    {
        return trim($this->quantity().' '.$this->name.($this->note !== null ? " ({$this->note})" : ''));
    }
}
