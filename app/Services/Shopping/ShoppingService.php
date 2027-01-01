<?php

namespace App\Services\Shopping;

use App\Models\Family;
use App\Models\Member;
use App\Models\ShoppingItem;
use App\Models\ShoppingProduct;
use App\Models\User;
use App\Modules\Contracts\ShoppingListSink;
use App\Services\Family\FamilyLimits;
use App\Services\Family\FamilyService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The family's shopping list. Every member may do everything. A product is
 * identified by its name and every change states the wanted result ("2 of
 * this on the list"), so an offline client can safely replay its queue.
 *
 * @phpstan-type ProductState array{name: string, category: string, shop: string|null, brand: string|null, quantity: int|null, note: string|null, got: bool, times_bought: int, days_since: int|null, due: bool, starter: bool}
 * @phpstan-type ProductChange array{name: string, quantity?: int, note?: string|null, got?: bool, shop?: string|null, brand?: string|null, category?: string, hidden?: bool}
 */
class ShoppingService implements ShoppingListSink
{
    /** Purchases older than this neither count nor stay. */
    public const HISTORY_DAYS = 400;

    /** A finished trip can be taken back this long. */
    public const UNDO_HOURS = 24;

    public function __construct(private FamilyService $families, private ShoppingCatalog $catalog) {}

    /**
     * Everything the page shows: the list, the family's products with their
     * rhythm, and the catalog for searching.
     *
     * @return array{products: list<ProductState>, shops: list<string>}
     */
    public function overview(User $user): array
    {
        $family = $this->families->memberOf($user)->family_id;
        $products = $this->products($family)
            ->with(['current', 'purchases' => fn ($query) => $query->where('bought_at', '>=', now()->subDays(self::HISTORY_DAYS))])
            ->orderBy('name')->get();

        $states = $products->whereNull('hidden_at')->map(fn (ShoppingProduct $product) => $this->state($product))->values()->all();
        foreach ($this->catalog->without(array_values($products->pluck('name_key')->all())) as $entry) {
            $states[] = [
                'name' => $entry['name'], 'category' => $entry['category'], 'shop' => null, 'brand' => null, 'quantity' => null, 'note' => null, 'got' => false,
                'times_bought' => 0, 'days_since' => null, 'due' => false, 'starter' => $entry['starter'],
            ];
        }

        // The family's own shops first, most used on top.
        $own = $products->whereNotNull('shop')->countBy('shop')->sortDesc()->keys()->all();
        $shops = [];
        foreach ([...$own, ...$this->catalog->shops()] as $shop) {
            $shops[mb_strtolower((string) $shop)] ??= (string) $shop;
        }

        return ['products' => $states, 'shops' => array_values($shops)];
    }

    /** How many products are still to get. */
    public function openCount(Member $me): int
    {
        return $this->currentItems($me->family_id)->whereNull('got_at')->count();
    }

    /**
     * Changes only the fields sent. quantity 0 takes the product off the list;
     * got and quantity without an entry on the list change nothing else.
     *
     * @param  ProductChange  $data
     * @return ProductState|null null when there is nothing left to show (hidden, or never on the list)
     */
    public function update(User $actor, array $data): ?array
    {
        $me = $this->families->memberOf($actor);

        return DB::transaction(function () use ($me, $data) {
            $this->lock($me->family_id);

            return $this->change($me, $data);
        });
    }

    /**
     * @param  ProductChange  $data
     * @return ProductState|null
     */
    private function change(Member $me, array $data): ?array
    {
        $key = ShoppingCatalog::key($data['name']);
        $product = $this->products($me->family_id)->where('name_key', $key)->first();
        $quantity = $data['quantity'] ?? null;

        if ($product === null) {
            if ($quantity === 0 || (isset($data['got']) && $quantity === null)) {
                return null; // Replayed removal of something that is gone.
            }
            app(FamilyLimits::class)->assertCanAddShoppingProduct($me->family_id);
            $product = new ShoppingProduct(['category' => $this->catalog->categoryOf($data['name'])]);
            $product->forceFill(['family_id' => $me->family_id, 'name' => $data['name'], 'name_key' => $key]);
        }

        $product->fill(array_intersect_key($data, array_flip(['shop', 'brand', 'category'])));
        if ($quantity !== null && $quantity > 0) {
            $product->forceFill(['hidden_at' => null]);
        } elseif (isset($data['hidden'])) {
            $product->forceFill(['hidden_at' => $data['hidden'] ? now() : null]);
        }
        $product->save();

        $this->updateItem($product, $me, $data);

        return $product->hidden_at === null ? $this->state($product->load(['current', 'purchases'])) : null;
    }

    /**
     * Items of another module, e.g. the ingredients of a recipe. "2" counts as
     * two of it, "500 g" becomes a note. What is already on the list adds up.
     */
    public function add(Family $family, Member $by, array $items): void
    {
        abort_unless($by->family_id === $family->id, 404);

        DB::transaction(function () use ($family, $by, $items) {
            $this->lock($family->id);
            foreach ($items as $item) {
                $name = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $item['name'])), 0, 100);
                if ($name === '') {
                    continue;
                }
                $amount = trim((string) ($item['quantity'] ?? ''));
                $count = preg_match('/^[1-9]\d?$/', $amount) === 1 ? (int) $amount : null;

                $current = $this->products($family->id)->where('name_key', ShoppingCatalog::key($name))->first()?->current;
                $open = $current !== null && $current->got_at === null ? $current : null;
                $notes = array_filter([$open?->note, $count === null ? $amount : null], fn (?string $note) => $note !== null && $note !== '');

                $this->change($by, [
                    'name' => $name,
                    // An amount like "500 g" belongs to the pack that is already on the list.
                    'quantity' => min(99, ($open === null ? 0 : $open->quantity) + ($count ?? ($open === null ? 1 : 0))),
                    'note' => $notes === [] ? null : mb_substr(implode(' + ', $notes), 0, 100),
                    'got' => false,
                ]);
            }
        });
    }

    public function isStaple(string $name): bool
    {
        return $this->catalog->isStaple($name);
    }

    /**
     * Ends a shopping trip: what is in the trolley becomes history. The client
     * chooses the ID, so a replayed request changes nothing.
     *
     * @return int number of products bought
     */
    public function finishTrip(User $actor, string $tripId): int
    {
        $me = $this->families->memberOf($actor);

        return DB::transaction(function () use ($me, $tripId) {
            $this->lock($me->family_id);
            $done = $this->items($me->family_id)->where('trip_id', $tripId)->count();
            if ($done > 0) {
                return $done;
            }
            $this->items($me->family_id)->where('bought_at', '<', now()->subDays(self::HISTORY_DAYS))->delete();

            return $this->currentItems($me->family_id)->whereNotNull('got_at')
                ->update(['bought_at' => now(), 'trip_id' => $tripId, 'updated_at' => now()]);
        });
    }

    /** Takes a finished trip back: its products are in the trolley again, unless they are on the list anew. */
    public function undoTrip(User $actor, string $tripId): void
    {
        $me = $this->families->memberOf($actor);

        DB::transaction(function () use ($me, $tripId) {
            $this->lock($me->family_id);
            $this->items($me->family_id)
                ->where('trip_id', $tripId)
                ->where('bought_at', '>=', now()->subHours(self::UNDO_HOURS))
                ->whereNotIn('product_id', $this->currentItems($me->family_id)->select('product_id'))
                ->update(['bought_at' => null, 'trip_id' => null, 'updated_at' => now()]);
        });
    }

    /**
     * Rights are checked by the caller (FamilyDataService: parents only).
     *
     * @return list<array<string, mixed>>
     */
    public function forExport(Family $family): array
    {
        /** @var Collection<int, ShoppingProduct> $products */
        $products = $this->products($family->id)->with(['current', 'purchases'])->orderBy('name')->get();

        return array_values($products->map(fn (ShoppingProduct $product) => [
            'name' => $product->name,
            'category' => $product->category,
            'shop' => $product->shop,
            'brand' => $product->brand,
            'suggested' => $product->hidden_at === null,
            'on_list' => $product->current === null ? null : ['quantity' => $product->current->quantity, 'note' => $product->current->note, 'got' => $product->current->got_at !== null],
            'purchases' => $product->purchases->map(fn (ShoppingItem $item) => [
                'quantity' => $item->quantity, 'bought_at' => $item->bought_at?->toIso8601String(),
            ])->all(),
        ])->all());
    }

    /** @param  ProductChange  $data */
    private function updateItem(ShoppingProduct $product, Member $me, array $data): void
    {
        $quantity = $data['quantity'] ?? null;
        $got = $data['got'] ?? null;
        $item = $product->current()->first();

        if ($quantity === 0 || $product->hidden_at !== null) {
            $item?->delete();

            return;
        }
        if ($item === null) {
            if ($quantity === null) {
                return;
            }
            $item = new ShoppingItem;
            $item->forceFill(['product_id' => $product->id, 'added_by_id' => $me->id]);
        }
        if ($quantity !== null) {
            $item->quantity = $quantity;
        }
        if (array_key_exists('note', $data)) {
            $item->note = $data['note'];
        }
        if ($got !== null && $got !== ($item->got_at !== null)) {
            $item->forceFill(['got_at' => $got ? now() : null]);
        }
        $item->save();
    }

    /** @return ProductState */
    private function state(ShoppingProduct $product): array
    {
        $days = $product->purchases->map(fn (ShoppingItem $item) => $item->bought_at?->toDateString())->filter()->unique()->values()->all();
        $since = $days === [] ? null : (int) Carbon::parse(end($days))->diffInDays(today(), true);

        return [
            'name' => $product->name,
            'category' => $product->category,
            'shop' => $product->shop,
            'brand' => $product->brand,
            'quantity' => $product->current?->quantity,
            'note' => $product->current?->note,
            'got' => $product->current?->got_at !== null,
            'times_bought' => count($days),
            'days_since' => $since,
            'due' => $since !== null && self::isDue($days, $since),
            // Taken off the list before it was ever bought: it stays among the suggestions, with its shop.
            'starter' => $days === [] && $this->catalog->isStarter($product->name),
        ];
    }

    /**
     * Due again when the usual time between two purchases (the median of the
     * last ones) is over. Something not bought for far longer is not suggested any more.
     *
     * @param  list<string>  $days  purchase dates, oldest first
     */
    private static function isDue(array $days, int $since): bool
    {
        $days = array_slice($days, -9);
        $gaps = [];
        for ($i = 1; $i < count($days); $i++) {
            $gaps[] = (int) Carbon::parse($days[$i - 1])->diffInDays(Carbon::parse($days[$i]), true);
        }
        if ($gaps === []) {
            return false;
        }
        sort($gaps);
        $usual = $gaps[intdiv(count($gaps), 2)];

        return $since >= $usual && $since <= 4 * $usual + 14;
    }

    /** One change at a time per family, so two phones never add the same product twice. */
    private function lock(string $familyId): void
    {
        Family::query()->whereKey($familyId)->lockForUpdate()->first();
    }

    /** @return Builder<ShoppingProduct> */
    private function products(string $familyId): Builder
    {
        return ShoppingProduct::query()->where('family_id', $familyId);
    }

    /** @return Builder<ShoppingItem> */
    private function items(string $familyId): Builder
    {
        return ShoppingItem::query()->whereIn('product_id', $this->products($familyId)->select('id'));
    }

    /** @return Builder<ShoppingItem> */
    private function currentItems(string $familyId): Builder
    {
        return $this->items($familyId)->whereNull('bought_at');
    }
}
