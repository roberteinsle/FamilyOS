<?php

namespace App\Modules\Shopping;

use App\Models\Member;
use App\Modules\Contracts\HomeWidget;
use App\Services\Shopping\ShoppingService;

/** Home page card: how much is still to get, with the way to the list. */
class ShoppingWidget implements HomeWidget
{
    public function view(): string
    {
        return 'modules.shopping.widget';
    }

    public function data(Member $me): array
    {
        return ['shoppingCount' => app(ShoppingService::class)->openCount($me)];
    }
}
