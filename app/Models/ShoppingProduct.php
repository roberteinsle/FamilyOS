<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Something a family buys. Only written by ShoppingService.
 *
 * @property string $id
 * @property string $family_id
 * @property string $name
 * @property string $name_key
 * @property string $category
 * @property string|null $shop
 * @property string|null $brand
 * @property Carbon|null $hidden_at no longer suggested
 * @property-read ShoppingItem|null $current
 * @property-read Collection<int, ShoppingItem> $purchases
 */
class ShoppingProduct extends Model
{
    use HasUuids;

    /** In the order of a walk through the shop. */
    public const CATEGORIES = ['produce', 'bakery', 'meat_fish', 'dairy', 'frozen', 'pantry', 'snacks', 'drinks', 'household', 'drugstore', 'baby_pet', 'other'];

    protected $fillable = ['category', 'shop', 'brand'];

    protected function casts(): array
    {
        return ['hidden_at' => 'datetime'];
    }

    /**
     * The entry on the list, if any.
     *
     * @return HasOne<ShoppingItem, $this>
     */
    public function current(): HasOne
    {
        return $this->hasOne(ShoppingItem::class, 'product_id')->whereNull('bought_at');
    }

    /**
     * @return HasMany<ShoppingItem, $this>
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(ShoppingItem::class, 'product_id')->whereNotNull('bought_at')->orderBy('bought_at');
    }

    /** @return array<string, string> key => translated label, in shop order */
    public static function categoryLabels(): array
    {
        return [
            'produce' => __('Fruit and vegetables'),
            'bakery' => __('Bread'),
            'meat_fish' => __('Meat and fish'),
            'dairy' => __('Chilled food'),
            'frozen' => __('Frozen food'),
            'pantry' => __('Dry goods'),
            'snacks' => __('Sweets and snacks'),
            'drinks' => __('Drinks'),
            'household' => __('Household'),
            'drugstore' => __('Toiletries'),
            'baby_pet' => __('Baby and pets'),
            'other' => __('Other'),
        ];
    }
}
