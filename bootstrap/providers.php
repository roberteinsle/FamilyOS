<?php

use App\Modules\ModuleServiceProvider;
use App\Modules\Recipes\RecipesServiceProvider;
use App\Modules\Shopping\ShoppingServiceProvider;
use App\Modules\Tasks\TasksServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;

return [
    AppServiceProvider::class,
    ModuleServiceProvider::class,
    TasksServiceProvider::class,
    RecipesServiceProvider::class,
    ShoppingServiceProvider::class,
    AdminPanelProvider::class,
];
