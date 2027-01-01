<?php

namespace Paymenter\Extensions\Others\BloxentOffers;

use App\Helpers\ExtensionHelper;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Plan;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

/** Instead of what is in the cart: the same for a longer time and less a month, or the next larger one. One press changes it. */
class Larger
{
    private const array MONTHS = ['day' => 1 / 30.44, 'week' => 7 / 30.44, 'month' => 1, 'year' => 12];

    /** @var array{longer: bool, bigger: bool, nearly: bool} */
    public static array $is = ['longer' => true, 'bigger' => true, 'nearly' => true];

    /** @return Collection<int, array{kind: string, item: CartItem, product: Product, plan: Plan, more: float, percent: int}> */
    public static function for(Cart $cart, int $most = 2): Collection
    {
        $cart = Cart::with(['items.product.configOptions.children.plans.prices', 'items.product.plans.prices', 'items.plan.prices'])->find($cart->id);
        $out = collect();
        foreach ($cart?->items ?? [] as $item) {
            if (! $item->product || $item->plan?->type !== 'recurring') {
                continue;
            }
            foreach (['longer', 'bigger'] as $kind) {
                if (self::$is[$kind] && ($one = self::$kind($cart, $item))) {
                    $out->push($one + ['kind' => $kind, 'item' => $item]);
                    break;
                }
            }
        }

        return $out->take($most);
    }

    private static function months(Plan $plan): float
    {
        return (self::MONTHS[$plan->billing_unit] ?? 0) * (int) $plan->billing_period;
    }

    /** What this item would cost, without an offer, so that both are measured alike. Null when it cannot be bought so. */
    private static function price(Cart $cart, CartItem $item, Product $product, Plan $plan): ?float
    {
        $plain = (clone $cart)->setAttribute('coupon_id', null)->unsetRelation('coupon')->unsetRelation('items');
        $new = (new CartItem)->forceFill(['product_id' => $product->id, 'plan_id' => $plan->id, 'quantity' => $item->quantity, 'config_options' => $item->config_options, 'checkout_config' => $item->checkout_config]);
        $price = $new->setRelations(['cart' => $plain, 'product' => $product, 'plan' => $plan])->price;

        return $price->available ? (float) $price->price : null;
    }

    private static function longer(Cart $cart, CartItem $item): ?array
    {
        $now = self::price($cart, $item, $item->product, $item->plan);
        if (! $now || ($months = self::months($item->plan)) <= 0) {
            return null;
        }
        $best = null;
        foreach ($item->product->plans as $plan) {
            if ($plan->type !== 'recurring' || ($long = self::months($plan)) <= $months || ! ($price = self::price($cart, $item, $item->product, $plan))) {
                continue;
            }
            $percent = (int) floor((1 - ($price / $long) / ($now / $months)) * 100 + 0.001);
            if ($percent >= 3 && $percent > ($best['percent'] ?? 0)) {
                $best = ['product' => $item->product, 'plan' => $plan, 'more' => $price, 'percent' => $percent];
            }
        }

        return $best;
    }

    private static function bigger(Cart $cart, CartItem $item): ?array
    {
        $now = self::price($cart, $item, $item->product, $item->plan);
        if ($now === null) {
            return null;
        }
        $best = null;
        foreach ($item->product->upgrades()->where('hidden', false)->whereHas('category')->with(['plans.prices', 'configOptions.children.plans.prices'])->get() as $product) {
            $plan = $product->plans->first(fn (Plan $one): bool => $one->type === 'recurring' && $one->billing_unit === $item->plan->billing_unit && (int) $one->billing_period === (int) $item->plan->billing_period);
            if (! $plan || ($product->stock !== null && $product->stock < $item->quantity) || $product->per_user_limit > 0 || ($item->quantity > 1 && $product->allow_quantity === 'disabled') || ! self::fits($item, $product)) {
                continue;
            }
            $price = self::price($cart, $item, $product, $plan);
            if ($price !== null && $price > $now && ($best === null || $price - $now < $best['more'])) {
                $best = ['product' => $product, 'plan' => $plan, 'more' => round($price - $now, 2), 'percent' => 0];
            }
        }

        return $best;
    }

    /** Everything that was chosen can be chosen there as well, and nothing else is asked. */
    private static function fits(CartItem $item, Product $product): bool
    {
        $ids = fn (Product $one): array => $one->configOptions->pluck('id')->sort()->values()->all();
        if ($ids($item->product) !== $ids($product)) {
            return false;
        }
        $chosen = collect($item->checkout_config ?? [])->filter(fn ($value): bool => $value !== null && $value !== '');
        if ($item->product->server_id !== $product->server_id) {
            return $chosen->isEmpty() && ! $product->server_id;
        }
        if (! $product->server_id) {
            return true;
        }
        try {
            $asks = Cache::remember("bxoffers.asks.$product->id.".$product->updated_at?->timestamp, 600, fn (): array => collect(ExtensionHelper::getCheckoutConfig($product))->mapWithKeys(fn (array $one): array => [
                $one['name'] => ['must' => (bool) ($one['required'] ?? false), 'of' => in_array($one['type'] ?? '', ['select', 'radio'], true) ? self::values($one['options'] ?? []) : null],
            ])->all());
        } catch (Throwable $e) {
            report($e);

            return false;
        }
        foreach ($asks as $name => $ask) {
            if ($ask['must'] && ! $chosen->has($name)) {
                return false;
            }
        }

        return $chosen->every(fn ($value, $name): bool => isset($asks[$name]) && ($asks[$name]['of'] === null || ! array_diff(array_map(strval(...), (array) $value), $asks[$name]['of'])));
    }

    /** @return list<string> */
    private static function values(array $options): array
    {
        return array_values(array_map(strval(...), array_map(fn ($key, $one) => is_array($one) ? ($one['value'] ?? $key) : $key, array_keys($options), $options)));
    }

    /** One press. Only what was really offered, at the price of this moment. */
    public static function take(Cart $cart, int $item, int $product, int $plan): bool
    {
        $one = self::for($cart, 99)->first(fn (array $one): bool => $one['item']->id === $item && $one['product']->id === $product && $one['plan']->id === $plan);

        return $one ? $one['item']->update(['product_id' => $product, 'plan_id' => $plan]) : false;
    }
}
