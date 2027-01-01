<?php

namespace Paymenter\Extensions\Others\BloxentOffers;

use App\Models\Cart;
use Illuminate\Support\Facades\Auth;
use Paymenter\Extensions\Others\BloxentOffers\Models\Deal;

/** "A little more, and you get ...": the offer that is nearest, when it saves more than the one that counts now. */
class Nearly
{
    /** @return array{deal: Deal, items: int, sum: float, part: int}|null */
    public static function for(Cart $cart): ?array
    {
        if (! Larger::$is['nearly']) {
            return null;
        }
        $cart = Cart::with(['coupon.products', 'items.product.configOptions.children.plans.prices', 'items.plan.prices', 'user'])->find($cart->id);
        if (! $cart || $cart->items->isEmpty()) {
            return null;
        }
        // A code that was typed stays, so nothing else can be promised.
        if ($cart->coupon_id && ! Deal::where('coupon_id', $cart->coupon_id)->exists()) {
            return null;
        }
        $user = $cart->user ?? Auth::user();
        $has = $cart->coupon ? Deals::saves($cart->coupon, $cart) : 0.0;
        $count = (int) $cart->items->sum('quantity');
        $sum = Deals::sum($cart);
        $best = null;
        foreach (Deal::where('is_active', true)->where('by_itself', true)->where(fn ($q) => $q->where('least_items', '>', 0)->orWhere('least_sum', '>', 0))->with('coupon.products')->get() as $deal) {
            if (! in_array(Deals::why($deal, $cart, $user), ['more_items', 'more_sum'], true) || ($deal->least_sum > 0 && $cart->currency_code !== config('settings.default_currency')) || Deals::saves($deal->coupon, $cart) <= $has) {
                continue;
            }
            $items = max(0, $deal->least_items - $count);
            $left = max(0, round($deal->least_sum - $sum, 2));
            $part = min($deal->least_items > 0 ? $count / $deal->least_items : 1, $deal->least_sum > 0 ? $sum / $deal->least_sum : 1);
            if ($part >= 0.4 && $part < 1 && $part > ($best['part'] ?? 0)) {
                $best = ['deal' => $deal, 'items' => $items, 'sum' => $left, 'part' => $part];
            }
        }

        return $best ? ['part' => (int) round($best['part'] * 100)] + $best : null;
    }
}
