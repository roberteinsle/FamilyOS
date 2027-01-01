<?php

namespace App\Modules\Shopping;

use App\Modules\Contracts\ShoppingListSink;
use App\Modules\ModuleRegistry;
use App\Services\Shopping\ShoppingService;
use Illuminate\Support\ServiceProvider;

class ShoppingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->make(ModuleRegistry::class)->register(new ShoppingModule);
        $this->app->bind(ShoppingListSink::class, ShoppingService::class);
    }
}
