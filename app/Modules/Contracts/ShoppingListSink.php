<?php

namespace App\Modules\Contracts;

use App\Models\Family;
use App\Models\Member;

/**
 * Adds items to a family's shopping list. Implemented by the shopping module
 * (#21) and used by other modules, e.g. recipes (#22), so they never touch
 * the shopping list's tables themselves.
 */
interface ShoppingListSink
{
    /**
     * Add items to the family's shopping list. Implementations validate the
     * items, merge duplicates and check that $by belongs to $family.
     *
     * @param  list<array{name: string, quantity?: string|null}>  $items
     */
    public function add(Family $family, Member $by, array $items): void;

    /** Something nearly every kitchen has, like salt; not preselected when adding. */
    public function isStaple(string $name): bool;
}
