@php
    $texts = [
        'list' => __('List (:count)'),
        'due' => __('Probably due again'),
        'all' => __('Take all :count'),
        'often' => __('You often buy'),
        'starter' => __('Many families buy'),
        'recent' => __('Just added'),
        'found' => __('Found'),
        'today' => __('bought today'),
        'day' => __('1 day ago'),
        'days' => __(':count days ago'),
        'shop' => __('Shop?'),
        'anyShop' => __('Any shop'),
        'editShop' => __('Shop or brand of :name'),
        'add' => __('Add :name to the list'),
        'more' => __(':name, :count on the list. One more'),
        'less' => __('One less: :name'),
        'edit' => __(':name: :count times. Change amount, shop or brand'),
        'hint' => __('Tap the number to change amount, shop or brand.'),
        'cart' => __('In the trolley (:count)'),
        'finish' => __('Finish shopping'),
        'empty' => __('The list is empty.'),
        'emptyHint' => __('Tap what you need.'),
        'choose' => __('Choose products'),
        'added' => __(':name is on the list.'),
        'addedMany' => __(':count products are on the list.'),
        'got' => __(':name is in the trolley.'),
        'removed' => __(':name is off the list.'),
        'hidden' => __(':name is no longer suggested.'),
        'bought' => __('Shopping finished. The app remembers what you bought.'),
    ];
@endphp
<x-layouts.app :title="__('Shopping')">
    <h1 class="text-2xl font-semibold">{{ __('Shopping') }}</h1>

    {{-- resources/js/shopping.js draws everything from data-state; the plain list below is for browsers without JavaScript. --}}
    <div id="shopping" class="-mt-4" data-state="{{ json_encode($overview) }}" data-texts="{{ json_encode($texts) }}"
         data-categories="{{ json_encode(\App\Models\ShoppingProduct::categoryLabels()) }}" hidden>
        <div class="shop-switch">
            <div role="group" aria-label="{{ __('View') }}">
                <button type="button" id="shop-view-pick" data-shop="view" data-view="pick">{{ __('Choose') }}</button>
                <button type="button" id="shop-view-list" data-shop="view" data-view="list"></button>
            </div>
        </div>
        <x-sync-status class="mb-4" />
        <form data-shop-search role="search">
            <label for="shop-search" class="field-label">{{ __('Search or add something new') }}</label>
            <div class="relative">
                <input id="shop-search" type="text" class="input pr-12" maxlength="100" autocomplete="off" autocapitalize="sentences" enterkeyhint="done" placeholder="{{ __('e.g. 2 oat milk Aldi') }}">
                <button type="button" class="btn-icon absolute top-1/2 right-0.5 -translate-y-1/2 text-muted" data-shop="clear" aria-label="{{ __('Clear search') }}" hidden>
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
        </form>
        <div data-shop-content></div>

        <dialog id="shop-sheet" class="sheet" aria-labelledby="shop-sheet-title">
            <div class="flex items-center justify-between gap-3">
                <h2 id="shop-sheet-title" class="text-xl font-semibold break-words"></h2>
                <button type="button" class="btn-icon -mr-2 text-muted" data-shop="close" aria-label="{{ __('Close') }}">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>
            <div class="shop-stepper">
                <button type="button" data-shop="fewer" aria-label="{{ __('One less') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/></svg></button>
                <output aria-live="polite"></output>
                <button type="button" data-shop="more" aria-label="{{ __('One more') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button>
            </div>
            <p class="field-label" id="shop-chips-label">{{ __('Shop, also for next time') }}</p>
            <div class="flex flex-wrap gap-2" role="group" aria-labelledby="shop-chips-label" data-shop-chips></div>
            <div class="mt-4 grid grid-cols-2 gap-3">
                <div>
                    <label for="shop-other" class="field-label">{{ __('Other shop') }}</label>
                    <input id="shop-other" type="text" class="input" maxlength="40" autocomplete="off">
                </div>
                <div>
                    <label for="shop-brand" class="field-label">{{ __('Brand (optional)') }}</label>
                    <input id="shop-brand" type="text" class="input" maxlength="40" autocomplete="off">
                </div>
            </div>
            <div class="mt-4">
                <label for="shop-category" class="field-label">{{ __('Shelf') }}</label>
                <select id="shop-category" class="input">
                    @foreach (\App\Models\ShoppingProduct::categoryLabels() as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mt-5 flex items-center justify-between gap-3">
                <button type="button" class="min-h-11 text-left font-semibold text-danger" data-shop="remove">{{ __('Take off the list') }}</button>
                <button type="button" class="btn-primary w-auto" data-shop="close">{{ __('Done') }}</button>
            </div>
            <button type="button" class="mt-2 min-h-11 text-sm text-muted underline underline-offset-2" data-shop="hide">{{ __('Remove and no longer suggest') }}</button>
        </dialog>
    </div>

    <noscript>
        <div class="flex flex-col gap-6">
            <form method="POST" action="{{ route('shopping.items.update') }}" class="card flex flex-col gap-3">
                @csrf
                @method('PUT')
                <input type="hidden" name="got" value="0">
                <div>
                    <label for="plain-name" class="field-label">{{ __('Product') }}</label>
                    <input id="plain-name" name="name" class="input" maxlength="100" required>
                    @error('name')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="plain-quantity" class="field-label">{{ __('Amount') }}</label>
                    <input id="plain-quantity" name="quantity" class="input" inputmode="numeric" value="1" required>
                    @error('quantity')<p class="error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-primary">{{ __('Add to shopping list') }}</button>
            </form>
            @if ($onList !== [])
                <ul class="card divide-y divide-line">
                    @foreach ($onList as $product)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <span @class(['min-w-0 break-words', 'text-muted line-through' => $product['got']])>{{ $product['quantity'] }}× {{ $product['name'] }} {{ $product['note'] }} @if ($product['shop'])<strong>{{ $product['shop'] }}</strong>@endif</span>
                            <form method="POST" action="{{ route('shopping.items.update') }}">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="name" value="{{ $product['name'] }}">
                                <button type="submit" name="got" value="{{ $product['got'] ? 0 : 1 }}" class="btn-secondary w-auto">{{ $product['got'] ? __('Undo') : __('Done') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route('shopping.trips.store') }}">
                    @csrf
                    <button type="submit" class="btn-primary">{{ __('Finish shopping') }}</button>
                </form>
            @endif
        </div>
    </noscript>
</x-layouts.app>
