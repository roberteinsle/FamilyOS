<?php

namespace App\Services\Family;

use App\Models\Member;
use App\Models\Recipe;
use App\Models\ShoppingProduct;
use App\Models\Task;
use Illuminate\Validation\ValidationException;

/**
 * Per-family limits against abuse and runaway growth on shared instances
 * (config('familyos.limits'), 0 = no limit). Checked in the services, so web,
 * API and admin all hit them.
 */
class FamilyLimits
{
    public function assertCanAddMember(string $familyId): void
    {
        $limit = (int) config('familyos.limits.members');
        if ($limit > 0 && Member::query()->where('family_id', $familyId)->count() >= $limit) {
            throw ValidationException::withMessages([
                'name' => __('A family can have at most :max members.', ['max' => $limit]),
            ]);
        }
    }

    public function assertCanAddTask(string $familyId): void
    {
        $limit = (int) config('familyos.limits.open_tasks');
        if ($limit > 0 && Task::query()->where('family_id', $familyId)->whereNull('completed_at')->count() >= $limit) {
            throw ValidationException::withMessages([
                'title' => __('Your family has :max open tasks. Tick some off or delete them first.', ['max' => $limit]),
            ]);
        }
    }

    public function assertCanAddRecipe(string $familyId): void
    {
        $limit = (int) config('familyos.limits.recipes');
        if ($limit > 0 && Recipe::query()->where('family_id', $familyId)->count() >= $limit) {
            throw ValidationException::withMessages([
                'title' => __('Your family already has :max recipes. Delete one first.', ['max' => $limit]),
            ]);
        }
    }

    public function assertCanAddShoppingProduct(string $familyId): void
    {
        $limit = (int) config('familyos.limits.shopping_products');
        if ($limit > 0 && ShoppingProduct::query()->where('family_id', $familyId)->count() >= $limit) {
            throw ValidationException::withMessages([
                'name' => __('Your family already has :max different products.', ['max' => $limit]),
            ]);
        }
    }
}
