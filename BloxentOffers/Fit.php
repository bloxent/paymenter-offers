<?php

namespace Paymenter\Extensions\Others\BloxentOffers;

use App\Classes\Cart;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Paymenter\Extensions\Others\BloxentOffers\Models\Deal;

class Fit
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') && $request->routeIs('cart') && ($cart = Cart::get())->exists) {
            Deals::fit($cart);
        }

        return $next($request);
    }

    /** A larger one or a longer time instead of what is in the cart. */
    public function larger(Request $request): RedirectResponse
    {
        $done = ($cart = Cart::get())->exists && Larger::take($cart, $request->integer('item'), $request->integer('product'), $request->integer('plan'));

        return redirect()->route('cart')->with('notification', ['message' => __($done ? 'bxoffers::w.changed' : 'bxoffers::w.not_changed'), 'type' => $done ? 'success' : 'error']);
    }

    /** /deal/WINTER: remembers the offer for this visit and leads to where it is good. */
    public function open(Request $request, string $code): RedirectResponse
    {
        $deal = Deal::whereHas('coupon', fn ($q) => $q->where('code', $code))->with('coupon.products.category')->first();
        if (! $deal || ! $deal->runs()) {
            return redirect()->route('home')->with('notification', ['message' => __('bxoffers::t.over'), 'type' => 'error']);
        }
        $request->session()->put('bxoffers.link', array_slice(array_unique([$deal->id, ...(array) $request->session()->get('bxoffers.link', [])]), 0, 5));
        $deal->increment('opened');
        if (($cart = Cart::get())->exists) {
            Deals::fit($cart);
        }
        $only = $deal->coupon->products->count() === 1 ? $deal->coupon->products->first() : null;

        return redirect($deal->target() ?? ($only && ! $only->hidden && $only->category ? route('products.show', [$only->category, $only]) : route('home')))->with('notification', ['message' => __('bxoffers::t.taken', ['title' => $deal->title]), 'type' => 'success']);
    }
}
