{{-- Home page card of the shopping module (App\Modules\Shopping\ShoppingWidget). --}}
<section class="card" data-widget="shopping">
    <div class="flex items-baseline justify-between gap-3">
        <h2 class="text-lg font-semibold">{{ __('Shopping') }}</h2>
        <a href="{{ route('shopping.index') }}#list" class="btn-link">{{ __('Open list') }}</a>
    </div>
    @if ($shoppingCount > 0)
        <p class="mt-1">
            <span class="text-4xl font-semibold tabular-nums">{{ $shoppingCount }}</span>
            <span class="font-medium">{{ __('still to buy') }}</span>
        </p>
    @else
        <p class="mt-1 text-muted">{{ __('The list is empty.') }}</p>
    @endif
</section>
