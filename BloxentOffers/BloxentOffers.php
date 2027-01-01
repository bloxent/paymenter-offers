<?php

namespace Paymenter\Extensions\Others\BloxentOffers;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Events\Cart as CartEvent;
use App\Events\CartItem as ItemEvent;
use App\Events\Order\Creating as OrderCreating;
use App\Helpers\ExtensionHelper;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentOffers\Livewire\Doors as Page;
use Paymenter\Extensions\Others\BloxentOffers\Models\Calendar;
use Paymenter\Extensions\Others\BloxentOffers\Models\Change;
use Paymenter\Extensions\Others\BloxentOffers\Models\Deal;
use Paymenter\Extensions\Others\BloxentOffers\Models\Door;
use Paymenter\Extensions\Others\BloxentOffers\Models\Extra;
use Paymenter\Extensions\Others\BloxentOffers\Models\Group;
use Paymenter\Extensions\Others\BloxentOffers\Models\Opened;

#[ExtensionMeta(
    name: 'Offers',
    description: 'Sales that apply by themselves, coupons by link, a door for each day, larger plans in the cart, groups and planned prices.',
    version: '1.1.0',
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
            ['name' => 'longer', 'type' => 'checkbox', 'label' => 'Offer a longer time when it costs less a month', 'default' => true, 'required' => false],
            ['name' => 'bigger', 'type' => 'checkbox', 'label' => 'Offer the next larger product', 'default' => true, 'required' => false, 'description' => 'The ones you chose as upgrades of a product. Only when nothing new has to be chosen for it.'],
            ['name' => 'nearly', 'type' => 'checkbox', 'label' => 'Say how little is missing to the next offer', 'default' => true, 'required' => false, 'description' => 'For offers that come by themselves from a number of items or a sum.'],
        ];
    }

    public function boot(): void
    {
        View::addNamespace('bxoffers', __DIR__.'/resources/views');
        Lang::addNamespace('bxoffers', __DIR__.'/lang');
        foreach ([Deal::class, Extra::class, Group::class, Change::class, Calendar::class, Door::class] as $one) {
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

        Livewire::component('bxoffers.doors', Page::class);
        Route::middleware(['web', 'throttle:60,1,bxoffers-doors'])->get('/calendar/{slug}', Page::class)->name('bxoffers.calendar')->where('slug', '[A-Za-z0-9_-]{1,60}');
        Route::middleware(['web', 'throttle:30,1,bxoffers-larger'])->post('/cart/larger', [Fit::class, 'larger'])->name('bxoffers.larger');
        Event::listen('navigation', fn (): array => Calendar::where('is_on', true)->where('in_menu', true)->orderBy('starts_on')->get()->filter->runs()->map(fn (Calendar $one): array => ['name' => $one->title, 'url' => $one->url(), 'icon' => 'ri-door-open'])->values()->all());
        Event::listen('bxpages.map', fn (): array => Calendar::where('is_on', true)->get()->filter->isSeen()->map(fn (Calendar $one): array => [$one->url(), $one->updated_at, $one->title, (string) $one->text])->values()->all());
        Event::listen('bxguard.data', fn (User $user): array => ['opened doors' => Opened::where('user_id', $user->id)->with('door')->get()->map(fn (Opened $one): array => ['door' => $one->door?->number, 'at' => (string) $one->created_at])->all()]);
        Event::listen('bxguard.forget', fn (User $user) => Opened::where('user_id', $user->id)->delete());
        Route::middleware('web')->get('/deal/{code}', [Fit::class, 'open'])->name('bxoffers.open');
        Event::listen('body', fn (): ?array => ($deals = Deals::seen()) && $deals->isNotEmpty() ? ['view' => view('bxoffers::seen', ['bar' => $deals->firstWhere('in_bar', true), 'window' => request()->routeIs('home', 'dashboard', 'category.show', 'products.show') ? $deals->firstWhere('window', '!=', 'none') : null, 'pause' => (int) ($this->config('pause') ?: 14)])] : null);
        $number = fn (string $name): bool => (bool) ($this->config($name) ?? true);
        Larger::$is = ['longer' => $number('longer'), 'bigger' => $number('bigger'), 'nearly' => $number('nearly')];
        $extras = function (): ?array {
            if (! request()->routeIs('cart') || ! ($cart = \App\Classes\Cart::get())->exists || $cart->items->isEmpty()) {
                return null;
            }
            $all = ['cart' => $cart, 'extras' => Extra::for($cart, (int) ($this->config('extras') ?: 3)), 'nearly' => Nearly::for($cart), 'larger' => Larger::for($cart)];

            return $all['extras']->isEmpty() && $all['larger']->isEmpty() && ! $all['nearly'] ? null : ['view' => view('bxoffers::foot', $all), 'priority' => -10];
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
