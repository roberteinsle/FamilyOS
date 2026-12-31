<?php

namespace App\Modules\Recipes;

use App\Modules\ModuleRegistry;
use Illuminate\Support\ServiceProvider;

class RecipesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->make(ModuleRegistry::class)->register(new RecipesModule);
    }
}
