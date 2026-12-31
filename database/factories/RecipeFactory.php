<?php

namespace Database\Factories;

use App\Models\Family;
use App\Models\Recipe;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Recipe>
 */
class RecipeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'title' => fake()->randomElement(['Potato soup', 'Apple pie', 'Pancakes', 'Tomato salad']),
            'category' => 'main',
            'portions' => 4,
        ];
    }
}
