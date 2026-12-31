<?php

namespace Paymenter\Extensions\Others\BloxentOffers;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Events\Cart as CartEvent;
use App\Events\CartItem as ItemEvent;
use App\Events\Order\Creating as OrderCreating;
use App\Helpers\ExtensionHelper;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\View;
use Paymenter\Extensions\Others\BloxentOffers\Models\Change;
use Paymenter\Extensions\Others\BloxentOffers\Models\Deal;
use Paymenter\Extensions\Others\BloxentOffers\Models\Extra;
use Paymenter\Extensions\Others\BloxentOffers\Models\Group;

#[ExtensionMeta(
    name: 'Offers',
    description: 'Sales that apply by themselves, coupons by link, prices for groups, suggestions in the cart and planned prices.',
    version: '1.0.0',
    author: 'Bloxent by Zrzur',
    url: 'https://github.com/bloxent/paymenter-offers',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBmaWxsPSJub25lIj48cGF0aCBkPSJNNjIgMTJIMTAyYTE0IDE0IDAgMCAxIDE0IDE0VjY2YTEwIDEwIDAgMCAxLTMgN0w3MyAxMTNhMTAgMTAgMCAwIDEtMTQgMEwxNSA2OWExMCAxMCAwIDAgMSAwLTE0TDU1IDE1YTEwIDEwIDAgMCAxIDctM1oiIGZpbGw9IiNGMkFCNjIiLz48Y2lyY2xlIGN4PSI5NSIgY3k9IjMzIiByPSI4IiBmaWxsPSIjN0E0QTFDIi8+PHBhdGggZD0iTTQ2IDc4TDc4IDU4IiBzdHJva2U9IiNFQUU2RkMiIHN0cm9rZS13aWR0aD0iOSIgc3Ryb2tlLWxpbmVjYXA9InJvdW5kIiBzdHJva2UtbGluZWpvaW49InJvdW5kIiBmaWxsPSJub25lIi8+PGNpcmNsZSBjeD0iNTEiIGN5PSI1NyIgcj0iNy41IiBmaWxsPSIjRUFFNkZDIi8+PGNpcmNsZSBjeD0iNzQiIGN5PSI4MCIgcj0iNy41IiBmaWxsPSIjRUFFNkZDIi8+PC9zdmc+',
)]
class BloxentOffers extends Extension
{
    private const string PATH = 'extensions/Others/BloxentOffers/database/migrations';

    public function getConfig($values = []): array
    {
        return [
            ['name' => 'pause', 'type' => 'number', 'label' => 'Days until a window comes up again', 'default' => 14, 'min_value' => 1, 'max_value' => 365, 'required' => false, 'description' => 'For somebody who has closed it. Never in the cart, at sign-in or on a bill.'],
            ['name' => 'extras', 'type' => 'number', 'label' => 'Suggestions in the cart at most', 'default' => 3, 'min_value' => 1, 'max_value' => 6, 'required' => false],
        ];
    }

    public function boot(): void
    {
        View::addNamespace('bxoffers', __DIR__.'/resources/views');
        Lang::addNamespace('bxoffers', __DIR__.'/lang');
        foreach ([Deal::class, Extra::class, Group::class, Change::class] as $one) {
            Gate::policy($one, OffersPolicy::class);
        }
        Event::listen('permissions', fn (): array => ['admin.bxoffers.view' => 'View offers and groups', 'admin.bxoffers.update' => 'Change offers, groups and planned prices']);

        // The cart gets the best offer whenever something in it changes, and when it is opened (an offer may have begun or ended since).
        Event::listen([ItemEvent\Created::class, ItemEvent\Updated::class, ItemEvent\Deleted::class], fn ($event) => Deals::fit($event->cartItem->cart()->first()));
        Event::listen(CartEvent\Updated::class, fn (CartEvent\Updated $event) => $event->cart->wasChanged('user_id') ? Deals::fit($event->cart) : null);
        // Codes can be typed as well: then the same conditions count.
        Event::listen(CartEvent\Updating::class, fn (CartEvent\Updating $event) => Deals::check($event->cart));
        Event::listen(OrderCreating::class, fn () => Deals::last());
        Route::pushMiddlewareToGroup('web', Fit::class);
        View::composer('cart', fn ($view) => $view->with('coupon', Deals::shown($view->getData()['coupon'] ?? null)));

        Route::middleware('web')->get('/deal/{code}', [Fit::class, 'open'])->name('bxoffers.open');
        Event::listen('body', fn (): ?array => ($deals = Deals::seen()) && $deals->isNotEmpty() ? ['view' => view('bxoffers::seen', ['bar' => $deals->firstWhere('in_bar', true), 'window' => request()->routeIs('home', 'dashboard', 'category.show', 'products.show') ? $deals->firstWhere('window', '!=', 'none') : null, 'pause' => (int) ($this->config('pause') ?: 14)])] : null);
        $extras = function (): ?array {
            $all = request()->routeIs('cart') ? Extra::for(\App\Classes\Cart::get(), (int) ($this->config('extras') ?: 3)) : collect();

            return $all->isEmpty() ? null : ['view' => view('bxoffers::extras', ['extras' => $all]), 'priority' => -10];
        };
        Event::listen('roost.foot', function () use ($extras): ?array {
            request()->attributes->set('bxoffers.foot', true);

            return $extras();
        });
        Event::listen('footer', fn (): ?array => request()->attributes->has('bxoffers.foot') ? null : $extras());
        if (app()->runningInConsole()) {
            Schedule::call(fn () => Change::run())->name('bxoffers')->everyMinute()->withoutOverlapping(5)->onOneServer();
        }
    }

    public function installed(): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function upgraded($old = null): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function uninstalled(): void
    {
        ExtensionHelper::rollbackMigrations(self::PATH);
    }
}
