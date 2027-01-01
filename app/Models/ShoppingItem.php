<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A product on the shopping list, later one purchase in its history. Only
 * written by ShoppingService.
 *
 * @property string $id
 * @property string $product_id
 * @property int $quantity
 * @property string|null $note e.g. "500 g" from a recipe
 * @property string|null $added_by_id
 * @property Carbon|null $got_at
 * @property Carbon|null $bought_at
 * @property string|null $trip_id
 */
class ShoppingItem extends Model
{
    use HasUuids;

    protected $fillable = ['quantity', 'note'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'got_at' => 'datetime', 'bought_at' => 'datetime'];
    }
}
