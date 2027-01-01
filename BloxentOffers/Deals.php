<?php

namespace Paymenter\Extensions\Others\BloxentOffers;

use App\Classes\Cart as Now;
use App\Exceptions\DisplayException;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Paymenter\Extensions\Others\BloxentOffers\Models\Deal;

/**
 * Which offer a cart gets. Underneath each is a coupon of Paymenter, so prices, bills and renewals are counted by Paymenter itself.
 * Paymenter knows one coupon for a cart: of all that fit, the one that saves the most.
 */
class Deals
{
    public static function fit(?Cart $cart): void
    {
        if (! $cart?->exists) {
            return;
        }
        $cart = Cart::with(['coupon', 'items.product.configOptions.children.plans.prices', 'items.plan.prices', 'user'])->find($cart->id);
        if (! $cart) {
            return;
        }
        $has = $cart->coupon_id ? Deal::where('coupon_id', $cart->coupon_id)->first() : null;
        if ($cart->coupon_id && ! $has) {
            return; // A coupon of the shop, typed in: not ours to take away.
        }
        $link = app()->bound('session') && request()->hasSession() ? (array) request()->session()->get('bxoffers.link', []) : [];
        $user = $cart->user ?? Auth::user();
        $best = null;
        $saves = 0.0;
        foreach (Deal::where('is_active', true)->where(fn ($q) => $q->where('by_itself', true)->orWhereIn('id', [...$link, $has?->id]))->with('coupon.products')->get() as $deal) {
            if (self::why($deal, $cart, $user) === null && ($sum = self::saves($deal->coupon, $cart)) > $saves) {
                [$best, $saves] = [$deal, $sum];
            }
        }
        if ($cart->coupon_id !== $best?->coupon_id) {
            DB::table('carts')->where('id', $cart->id)->update(['coupon_id' => $best?->coupon_id]);
        }
        // The page that is being made holds a copy of the cart.
        if (($copy = Now::get())->id === $cart->id && $copy->coupon_id !== $best?->coupon_id) {
            $copy->setAttribute('coupon_id', $best?->coupon_id)->syncOriginalAttribute('coupon_id');
            $copy->unsetRelation('coupon');
            $copy->unsetRelation('items');
            $copy->load('items.plan', 'items.product', 'items.product.configOptions.children.plans.prices');
        }
    }

    public static function saves(Coupon $coupon, Cart $cart): float
    {
        $plain = (clone $cart)->setAttribute('coupon_id', null);

        return (float) $cart->items->sum(function ($item) use ($coupon, $plain): float {
            if (! $item->product || ! $item->plan || ($coupon->products->isNotEmpty() && ! $coupon->products->contains($item->product_id))) {
                return 0;
            }
            $price = (clone $item)->setRelation('cart', $plain)->price;

            return $price->available ? ($coupon->calculateDiscount($price->price) + $coupon->calculateDiscount($price->setup_fee, 'setup_fee')) * $item->quantity : 0;
        });
    }

    /** What is in the cart, without any offer. */
    public static function sum(Cart $cart): float
    {
        $plain = (clone $cart)->setAttribute('coupon_id', null);

        return (float) $cart->items->sum(fn ($item): float => $item->product && $item->plan ? (clone $item)->setRelation('cart', $plain)->price->total * $item->quantity : 0);
    }

    /** Why this cart does not get it, as a key of our words; null when it does. */
    public static function why(Deal $deal, Cart $cart, ?User $user): ?string
    {
        $coupon = $deal->coupon;
        if (! $deal->runs() || ($coupon->max_uses && $coupon->services()->count() >= $coupon->max_uses)) {
            return 'over';
        }
        if ($user && $coupon->hasExceededMaxUsesPerUser($user->id)) {
            return 'used';
        }
        if ($deal->for !== 'all' && ! $user) {
            return 'sign_in';
        }
        if (! $deal->isFor($user)) {
            return 'not_you';
        }
        if ($why = Doors::guards($deal, $user)) {
            return $why;
        }
        if ($cart->items->sum('quantity') < $deal->least_items) {
            return 'more_items';
        }
        if ($deal->least_sum > 0) {
            if ($cart->currency_code !== config('settings.default_currency') || self::sum($cart) < $deal->least_sum) {
                return 'more_sum';
            }
        }

        return null;
    }

    /** Somebody typed a code. */
    public static function check(Cart $cart): void
    {
        if (! $cart->coupon_id || ! $cart->isDirty('coupon_id') || ! ($deal = Deal::where('coupon_id', $cart->coupon_id)->first())) {
            return;
        }
        $fresh = Cart::with(['items.product.configOptions.children.plans.prices', 'items.plan.prices'])->find($cart->id);
        if ($fresh && $why = self::why($deal, $fresh, $cart->user ?? Auth::user())) {
            throw new DisplayException(__("bxoffers::t.$why", self::with($deal)));
        }
    }

    /** The order is being made. Between the page and the press an offer can have ended, or somebody else has signed in. */
    public static function last(): void
    {
        $cart = Now::get();
        if (! $cart->exists || ! $cart->coupon_id || ! ($deal = Deal::where('coupon_id', $cart->coupon_id)->first())) {
            return;
        }
        if ($why = self::why($deal, $cart, Auth::user())) {
            throw new DisplayException(__("bxoffers::t.$why", self::with($deal)).' '.__('bxoffers::t.again'));
        }
    }

    /** @return array<string, string|int> */
    private static function with(Deal $deal): array
    {
        return ['title' => $deal->title, 'items' => $deal->least_items, 'sum' => number_format((float) $deal->least_sum, 2).' '.config('settings.default_currency')];
    }

    /** What the cart page names: what is in the cart now, not what was there when it was opened. */
    public static function shown(mixed $was): mixed
    {
        $now = Now::get();
        if ($was instanceof Coupon && ! $now->coupon_id) {
            return null;
        }

        return $now->coupon_id && ($was === null || $was instanceof Coupon) ? $now->coupon : $was;
    }

    /** Offers to show to whoever looks at the page. @return Collection<int, Deal> */
    public static function seen(): Collection
    {
        $user = Auth::user();

        return Deal::where('is_active', true)->where(fn ($q) => $q->where('in_bar', true)->orWhere('window', '!=', 'none'))->with('coupon')->orderBy('sort')->get()
            ->filter(fn (Deal $one): bool => $one->runs() && (($one->for === 'new' && ! $user) || $one->isFor($user)) && ! ($user && $one->coupon->hasExceededMaxUsesPerUser($user->id)))->values();
    }

    public static function isNew(User $user): bool
    {
        return ! Invoice::where('user_id', $user->id)->where('status', Invoice::STATUS_PAID)->exists();
    }

    public static function running(User $user): int
    {
        return Service::where('user_id', $user->id)->where('status', Service::STATUS_ACTIVE)->count();
    }
}
