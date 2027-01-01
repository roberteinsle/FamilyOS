<?php

namespace App\Http\Controllers;

use App\Http\Requests\ShoppingItemRequest;
use App\Models\User;
use App\Services\Shopping\ShoppingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Shopping page. resources/js/shopping.js builds it from the same data as the
 * API; without JavaScript there is a plain list with forms.
 */
class ShoppingController extends Controller
{
    public function __construct(private ShoppingService $shopping) {}

    public function index(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->member()->exists()) {
            return redirect()->route('family.create');
        }

        $overview = $this->shopping->overview($user);

        return view('shopping.index', [
            'overview' => $overview,
            'onList' => array_filter($overview['products'], fn (array $product) => $product['quantity'] !== null),
        ]);
    }

    public function update(ShoppingItemRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->shopping->update($user, $request->change());

        return redirect()->route('shopping.index');
    }

    public function finish(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->shopping->finishTrip($user, (string) Str::uuid());

        return redirect()->route('shopping.index');
    }
}
