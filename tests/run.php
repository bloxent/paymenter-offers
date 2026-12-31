<?php
// tests/run.php: runs in a Paymenter with this extension in place, everything is rolled back at the end. Started by tests/run.sh.
chdir('/app');
require '/app/vendor/autoload.php';
$app = require '/app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (! class_exists(PHPUnit\Framework\Assert::class)) require '/tmp/bx-assert.php';
use App\Classes\Cart as Now;
use App\Models\{Cart, Category, Coupon, Currency, Invoice, Order, Product, Role, Service, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Bus, DB, Event, Mail, RateLimiter, Route, Schema};
use Illuminate\Support\{Carbon, Str};
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentOffers\{BloxentOffers, Deals};
use Paymenter\Extensions\Others\BloxentOffers\Admin\Resources\{ChangeResource, DealResource, ExtraResource, GroupResource};
use Paymenter\Extensions\Others\BloxentOffers\Models\{Change, Deal, Extra, Group};

$good = $bad = 0;
function is(string $what, mixed $want, mixed $got): void
{
    global $good, $bad;
    if ($want === $got) { $good++; return; }
    $bad++; echo "WRONG  $what: wanted ".json_encode($want).', got '.Str::limit(json_encode($got), 300)."\n";
}
function has(string $what, string $needle, string $in, bool $yes = true): void { is($what, $yes, str_contains($in, $needle)); }

if (! Schema::hasTable('ext_bloxent_offers_deals')) { echo "Turn the extension on first.\n"; exit(1); }
$code = 1;
$app->instance('db.transactions', $tm = new Illuminate\Foundation\Testing\DatabaseTransactionsManager([DB::getDefaultConnection()])); DB::connection()->setTransactionManager($tm);
DB::beginTransaction();
// What waits for the end of an answer runs once, as in a real shop, and not again after each of the next ones.
Illuminate\Support\Facades\Event::listen(Illuminate\Foundation\Events\Terminating::class, fn () => (function () { [$all, $this->terminatingCallbacks] = [$this->terminatingCallbacks, []]; foreach ($all as $one) $this->call($one); })->call(app()));
try {
    Mail::fake(); Bus::fake([App\Jobs\Server\CreateJob::class]); $cur = Currency::first()->code;
    config($ours = ['settings.default_currency' => $cur, 'settings.mail_disable' => true, 'settings.mail_must_verify' => false, 'settings.tos' => null, 'settings.tax_enabled' => false]); Event::listen(Illuminate\Routing\Events\RouteMatched::class, fn () => config($ours));
    Deal::query()->update(['is_active' => false]); Extra::query()->delete(); RateLimiter::clear('apply_coupon_127.0.0.1');
    if (! Route::has('bxoffers.open')) (new BloxentOffers([]))->boot();
    Route::getRoutes()->refreshNameLookups();
    $person = fn (?int $role = null) => tap(User::create(['first_name' => 'T', 'last_name' => 'T', 'email' => Str::random(12).'@example.com', 'password' => Str::random(30)]), fn ($u) => $u->forceFill(['role_id' => $role, 'email_verified_at' => now()])->save())->fresh();
    // Regions, when it is there too, sells to nobody without a country and asks for a yes to its papers.
    if (Schema::hasTable('ext_bloxent_regions_papers')) DB::table('ext_bloxent_regions_papers')->delete();
    $plain = $person; $person = fn (...$with) => tap($plain(...$with), fn ($u) => $u->properties()->updateOrCreate(['key' => 'country'], ['name' => 'Country', 'value' => 'Switzerland']));
    $category = Category::create(['name' => 'T', 'slug' => 't-'.Str::lower(Str::random(6))]);
    $make = function (float $price, float $fee = 0) use ($category, $cur) { $p = Product::create(['name' => 'Box '.$price, 'slug' => 'b-'.Str::lower(Str::random(8)), 'category_id' => $category->id, 'allow_quantity' => 'combined']); $plan = $p->plans()->create(['name' => 'm', 'type' => 'recurring', 'billing_period' => 1, 'billing_unit' => 'month']); $plan->prices()->create(['currency_code' => $cur, 'price' => $price, 'setup_fee' => $fee]); return $p->fresh(); };
    $a = $make(10); $b = $make(30, 5);
    $deal = function (array $w = [], array $c = [], array $only = []) { $k = Coupon::create($c + ['code' => 'D'.Str::upper(Str::random(8)), 'type' => 'percentage', 'value' => 10, 'applies_to' => 'all', 'recurring' => 1]); if ($only) $k->products()->attach($only); return Deal::create($w + ['title' => 'Sale', 'coupon_id' => $k->id])->fresh(); };
    // A visitor with a cart: the cookie, a new request, and nothing remembered from the one before.
    $visit = function (?Cart $c, ?User $u = null) use ($app) { $r = Request::create('/cart', 'GET', [], $c ? ['cart' => $c->ulid] : []); $r->setLaravelSession($app['session.store']); $app->instance('request', $r); Illuminate\Support\Facades\Facade::clearResolvedInstance('request'); Illuminate\Support\Once::flush(); $u ? Auth::login($u) : Auth::logout(); };
    $cart = function (array $items, ?User $u = null) use ($cur, $visit) { $c = Cart::create(['user_id' => $u?->id, 'currency_code' => $cur])->fresh(); $visit($c, $u); foreach ($items as [$p, $n]) $c->items()->create(['product_id' => $p->id, 'plan_id' => $p->plans->first()->id, 'quantity' => $n, 'config_options' => [], 'checkout_config' => []]); Illuminate\Support\Once::flush(); return $c->fresh(); };
    $total = fn (Cart $c) => round($c->fresh(['items.product.configOptions', 'items.plan.prices', 'coupon'])->items->sum(fn ($i) => $i->price->total * $i->quantity), 2); $off = fn () => Deal::query()->update(['is_active' => false]);
    $type = function (string $code) { RateLimiter::clear('apply_coupon_127.0.0.1'); Illuminate\Support\Once::flush(); try { Now::applyCoupon($code); return 'taken'; } catch (App\Exceptions\DisplayException $e) { return $e->getMessage(); } };

    // By itself, the best one.
    $ten = $deal(); $c = $cart([[$a, 2]]); is('by itself', [$ten->coupon_id, 18.0], [$c->coupon_id, $total($c)]);
    $five = $deal([], ['type' => 'fixed', 'value' => 5]); $c = $cart([[$a, 1]]); is('the one that saves more', [$five->coupon_id, 5.0], [$c->coupon_id, $total($c)]); $c = $cart([[$b, 2]]); is('counted for every item', $five->coupon_id, $c->coupon_id);
    $only = $deal([], ['value' => 50], [$b->id]); $c = $cart([[$a, 1]]); is('not for this product', $five->coupon_id, $c->coupon_id); $c->items()->create(['product_id' => $b->id, 'plan_id' => $b->plans->first()->id, 'quantity' => 1, 'config_options' => [], 'checkout_config' => []]); is('better once the right one is in', [$only->coupon_id, 27.5], [$c->fresh()->coupon_id, $total($c)]); $c->items()->where('product_id', $b->id)->first()->delete(); is('and back', $five->coupon_id, $c->fresh()->coupon_id); $c->items()->first()->delete(); is('empty cart has none', null, $c->fresh()->coupon_id);
    $own = Coupon::create(['code' => 'SHOP'.Str::random(5), 'type' => 'percentage', 'value' => 1, 'applies_to' => 'all', 'recurring' => 1]); $c = $cart([[$a, 1]]); DB::table('carts')->where('id', $c->id)->update(['coupon_id' => $own->id]); $c->items()->first()->update(['quantity' => 2]); is('a typed coupon of the shop stays', $own->id, $c->fresh()->coupon_id); $off();

    // Conditions.
    $d = $deal(['least_items' => 3]); $c = $cart([[$a, 2]]); is('two are not three', null, $c->coupon_id); is('nor by typing', __('bxoffers::t.more_items', ['title' => 'Sale', 'items' => 3]), $type($d->coupon->code)); is('nothing written', null, $c->fresh()->coupon_id); $c->items()->first()->update(['quantity' => 3]); is('three are', $d->coupon_id, $c->fresh()->coupon_id); $c->items()->first()->update(['quantity' => 1]); is('and away again', null, $c->fresh()->coupon_id); $off();
    $d = $deal(['least_sum' => 35]); is('sum too small', null, $cart([[$a, 3]])->coupon_id); is('sum with setup fee', $d->coupon_id, $cart([[$b, 1]])->coupon_id); $off();
    $new = $deal(['for' => 'new']); $c = $cart([[$a, 1]]); is('a guest has to sign in', [null, __('bxoffers::t.sign_in', ['title' => 'Sale'])], [$c->coupon_id, $type($new->coupon->code)]); $n = $person(); $visit($c, $n); $c->update(['user_id' => $n->id]); is('after that it is there', $new->coupon_id, $c->fresh()->coupon_id);
    $old = $person(); $i = Invoice::withoutEvents(fn () => Invoice::create(['user_id' => $old->id, 'currency_code' => $cur])); $i->items()->create(['price' => 60, 'quantity' => 2, 'description' => 'x']); DB::table('invoices')->where('id', $i->id)->update(['status' => 'paid']); $c = $cart([[$a, 1]], $old); is('a customer is not new', [null, __('bxoffers::t.not_you', ['title' => 'Sale'])], [$c->coupon_id, $type($new->coupon->code)]); $off();
    $g = Group::create(['name' => 'G', 'spent' => 100]); $d = $deal(['for' => 'group', 'group_id' => $g->id], ['recurring' => 0]); is('paid enough', $d->coupon_id, $cart([[$a, 1]], $old)->coupon_id); is('paid nothing', null, $cart([[$a, 1]], $n)->coupon_id); $g->users()->attach($n->id); is('put in by hand', $d->coupon_id, $cart([[$a, 1]], $n)->coupon_id); $g->update(['spent' => 121]); is('not enough', false, $g->fresh()->has($old)); $s = $person(); $o = Order::create(['user_id' => $s->id, 'currency_code' => $cur]); $sv = Service::withoutEvents(fn () => $o->services()->create(['user_id' => $s->id, 'currency_code' => $cur, 'product_id' => $a->id, 'plan_id' => $a->plans->first()->id, 'price' => 9, 'quantity' => 1])); DB::table('services')->where('id', $sv->id)->update(['status' => 'active']); $g->update(['services' => 1]); is('by services', [true, false], [$g->fresh()->has($s), $g->fresh()->has($old)]); $off(); $d = $deal(['for' => 'running']); is('running', [$d->coupon_id, null], [$cart([[$a, 1]], $s)->coupon_id, $cart([[$a, 1]], $old)->coupon_id]); $off();
    $deal([], ['starts_at' => now()->addDay()]); $deal([], ['expires_at' => now()->subDays(2)]); is('not before, not after', null, $cart([[$a, 1]])->coupon_id); $off(); $d = $deal([], ['expires_at' => today()]); is('still good on its last day', $d->coupon_id, $cart([[$a, 1]])->coupon_id); $off();
    $d = $deal([], ['max_uses' => 1]); $sv->update(['coupon_id' => $d->coupon_id]); is('used up', null, $cart([[$a, 1]])->coupon_id); $off(); $d = $deal([], ['max_uses_per_user' => 1]); $sv->update(['coupon_id' => $d->coupon_id]); is('used by this one only', [null, $d->coupon_id], [$cart([[$a, 1]], $s)->coupon_id, $cart([[$a, 1]], $old)->coupon_id]); $off();

    // By link.
    $kernel = fn (string $url, array $cookies = []) => $app->make(Illuminate\Contracts\Http\Kernel::class)->handle(Request::create($url, 'GET', [], $cookies)); $visit(null);
    $d = $deal(['by_itself' => false, 'title' => 'Friends'], [], [$a->id]); is('not by itself', null, $cart([[$a, 1]])->coupon_id); $r = $kernel($d->link()); is('leads to its product', route('products.show', [$category, $a]), $r->headers->get('Location')); is('counted', 1, $d->fresh()->opened); $c = $cart([[$a, 1]]); app('session.store')->put('bxoffers.link', [$d->id]); $c->items()->first()->update(['quantity' => 2]); is('good for this visitor', $d->coupon_id, $c->fresh()->coupon_id); app('session.store')->forget('bxoffers.link'); $c->items()->first()->update(['quantity' => 1]); is('stays as long as it fits', $d->coupon_id, $c->fresh()->coupon_id);
    is('typing it works too', 'taken', (function () use ($cart, $a, $type, $d) { $cart([[$a, 1]]); return $type($d->coupon->code); })()); $d->update(['is_active' => false]); is('turned off, typing does not help', __('bxoffers::t.over'), (function () use ($cart, $a, $type, $d) { $cart([[$a, 1]]); return $type($d->coupon->code); })()); is('an old link leads home', route('home'), $kernel($d->link())->headers->get('Location')); is('a wrong one too', route('home'), $kernel(url('/deal/nothing'))->headers->get('Location'));
    foreach (['/cart' => url('/cart'), '//evil.example' => null, '/\\evil.example' => null, 'javascript:alert(1)' => null, 'https://x.example/a' => 'https://x.example/a'] as $u => $to) is("target $u", $to, (new Deal(['url' => $u]))->target());

    // To the end: what is on the bill is what Paymenter counts.
    $d = $deal(['title' => 'First']); $c = $cart([[$b, 1]], $n); $l = Livewire::withCookies(['cart' => $c->ulid])->test(App\Livewire\Cart::class); has('named in the cart', $d->coupon->code, $l->html()); $l->call('checkout'); $o = Order::where('user_id', $n->id)->latest('id')->first(); is('ordered', true, $o !== null ?: json_encode($l->effects['dispatches'] ?? $l->effects['redirect'] ?? $l->errors()->all())); $sv = $o?->services->first(); is('bill with it, afterwards the full price', [31.5, 30.0, $d->coupon_id], [(float) Invoice::where('user_id', $n->id)->latest('id')->first()->items->first()->price, (float) $sv?->price, $sv?->coupon_id]);
    $c = $cart([[$b, 1]], $n); $l = Livewire::withCookies(['cart' => $c->ulid])->test(App\Livewire\Cart::class); DB::table('ext_bloxent_offers_deals')->where('id', $d->id)->update(['is_active' => false]); Illuminate\Support\Once::flush(); $k = Order::count(); $l->call('checkout'); is('ended in between: no order at the wrong price', $k, Order::count()); $visit($c, $n); Deals::fit(Now::get()); is('the next look has the right price', [null, 35.0], [$c->fresh()->coupon_id, $total($c)]);
    $d->fresh()->update(['is_active' => true]); $c = $cart([[$b, 1], [$a, 1]], $n); $l = Livewire::withCookies(['cart' => $c->ulid])->test(App\Livewire\Cart::class); $was = $l->get('total')->total; $l->call('removeProduct', $c->items()->where('product_id', $b->id)->value('id')); is('removing counts at once', [40.5, 9.0], [round((float) $was, 2), round((float) $l->get('total')->total, 2)]);
    // Deleting.
    $id = $d->coupon_id; $d->delete(); is('a used coupon ends, services keep it', [true, $id], [Coupon::find($id)->expires_at->isPast(), $sv->fresh()->coupon_id]); $d = $deal(); $id = $d->coupon_id; $d->delete(); is('an unused one goes', null, Coupon::find($id)); $off();

    // Suggestions.
    $x = Extra::create(['product_id' => $b->id, 'beside' => [$a->id], 'text' => 'Take <b>me</b>']); $c = $cart([[$a, 1]]); is('goes with it', [$b->id], Extra::for(Now::get(), 3)->pluck('product_id')->all()); $c = $cart([[$a, 1], [$b, 1]]); is('is there already', 0, Extra::for(Now::get(), 3)->count()); $other = $make(3); $c = $cart([[$other, 1]]); is('not with this', 0, Extra::for(Now::get(), 3)->count()); $x->update(['beside' => null]); is('with anything', 1, Extra::for(Now::get(), 3)->count()); $b->update(['stock' => 0]); is('sold out', 0, Extra::for(Now::get(), 3)->count()); $b->update(['stock' => null, 'hidden' => true]); is('hidden', 0, Extra::for(Now::get(), 3)->count()); $b->update(['hidden' => false]);

    // Planned prices.
    $price = $a->plans->first()->prices->first(); $hours = fn (float $n) => Carbon::setTestNow(now()->addMinutes((int) round($n * 60))); $plan = fn (array $w) => Change::create($w + ['price_id' => $price->id, 'name' => 'x']);
    $p1 = $plan(['price' => 8, 'at' => now()->addHours(2), 'back_at' => now()->addHours(5)]); Change::run(); is('waits', 10.0, (float) $price->fresh()->price); $hours(2.1); Change::run(); Change::run(); is('begins', [8.0, 'on'], [(float) $price->fresh()->price, $p1->fresh()->state]); $p2 = $plan(['price' => 7, 'at' => now()->subMinute(), 'back_at' => now()->addHour()]); Change::run(); is('not two at once', ['lost', 8.0], [$p2->fresh()->state, (float) $price->fresh()->price]); $hours(3); Change::run(); is('and back', [10.0, 'done'], [(float) $price->fresh()->price, $p1->fresh()->state]);
    $p3 = $plan(['price' => 8, 'at' => now()->subMinute(), 'back_at' => now()->addHour()]); Change::run(); $price->fresh()->update(['price' => 9.5]); $hours(1.1); Change::run(); is('what the owner did in between stays', [9.5, true], [(float) $price->fresh()->price, str_contains((string) $p3->fresh()->note, 'by hand')]); $p4 = $plan(['price' => 12, 'at' => now()->subMinute()]); Change::run(); is('for good', [12.0, 'done', 9.0], [(float) $price->fresh()->price, $p4->fresh()->state, (float) Service::find($s->services()->first()->id)->price]); $p5 = $plan(['price' => 1, 'at' => now()->subHours(3), 'back_at' => now()->subHour()]); Change::run(); is('slept through it', ['lost', 12.0], [$p5->fresh()->state, (float) $price->fresh()->price]); $p6 = Change::create(['price_id' => 999999999, 'name' => 'x', 'price' => 1, 'at' => now()->subMinute()]); Change::run(); is('a price that is gone', 'lost', $p6->fresh()->state);

    // The admin area.
    $role = Role::create(['name' => 'T'.Str::random(5), 'permissions' => ['*']]); $none = Role::create(['name' => 'T'.Str::random(5), 'permissions' => ['admin.orders.view']]); $boss = $person($role->id); $clerk = $person($none->id); filament()->setCurrentPanel(filament()->getPanel('admin')); $visit(null, $clerk); is('closed without the right', [false, false, false, false], [DealResource::canViewAny(), ExtraResource::canViewAny(), GroupResource::canViewAny(), ChangeResource::canViewAny()]); is('a price that is on stays until it went back', false, $boss->can('delete', new Change(['state' => 'on']))); $visit(null, $boss);
    foreach ([DealResource\Pages\ListDeals::class, DealResource\Pages\CreateDeal::class, ExtraResource\Pages\ManageExtras::class, GroupResource\Pages\ManageGroups::class, ChangeResource\Pages\ManageChanges::class] as $k) is(class_basename($k), true, strlen(Livewire::test($k)->html()) > 500);
    $l = Livewire::test(DealResource\Pages\CreateDeal::class); foreach (['title' => 'Made here', 'coupon.code' => 'MADE', 'coupon.type' => 'percentage', 'coupon.value' => 25, 'coupon.recurring' => 1, 'coupon.products' => [$a->id]] as $k => $v) $l->set("data.$k", $v); $l->call('create'); $d = Deal::where('title', 'Made here')->with('coupon.products')->first(); is('one form makes both', ['MADE', 25.0, [$a->id]], [$d?->coupon?->code, $d?->coupon?->value, $d?->coupon?->products->pluck('id')->all()]); is('edit', true, strlen(Livewire::test(DealResource\Pages\EditDeal::class, ['record' => $d->id])->html()) > 500);
    $l = Livewire::test(ChangeResource\Pages\ManageChanges::class)->mountAction('create'); foreach (['price_id' => $price->id, 'price' => 4, 'at' => now()->addDay()->toDateTimeString()] as $k => $v) $l->set("mountedActions.0.data.$k", $v); $l->callMountedAction(); is('planned with a name', true, str_contains((string) Change::latest('id')->first()->name, 'Box 10'));

    // What people see.
    $off(); $visit(null); $d = $deal(['title' => 'Winter <sale>', 'text' => 'Everything', 'in_bar' => true, 'window' => 'after', 'for' => 'new'], ['expires_at' => now()->addDays(3)]);
    is('seen by guests and new ones only', [1, 1, 0], [Deals::seen()->count(), (function () use ($visit, $person) { $visit(null, $person()); return Deals::seen()->count(); })(), (function () use ($visit, $old) { $visit(null, $old); return Deals::seen()->count(); })()]); $visit(null);
    $app->instance(Illuminate\Foundation\Vite::class, new class extends Illuminate\Foundation\Vite { public function __invoke($entrypoints, $buildDirectory = null) { return new Illuminate\Support\HtmlString(''); } });
    foreach (['ar', 'de', 'es', 'fr', 'ru', 'zh', 'en'] as $lang) { app()->setLocale($lang); has("words in $lang", 'bxoffers::t.', view('bxoffers::seen', ['bar' => $d, 'window' => $d, 'pause' => 3])->render().view('bxoffers::extras', ['extras' => Extra::with('product.category')->get()])->render(), false); }
    $html = $kernel(route('home'))->getContent(); has('bar', 'class="bxo-bar"', $html); has('window', 'class="bxo-window"', $html); has('text is text', 'Winter &lt;sale&gt;', $html); $html = $kernel(route('login'))->getContent(); has('no window at sign-in', 'class="bxo-window"', $html, false);
    $code = $bad ? 1 : 0;
} catch (Throwable $e) {
    $code = 1; echo 'BROKE  '.$e::class.': '.Str::limit($e->getMessage(), 600).' at '.$e->getFile().':'.$e->getLine()."\n".Str::limit($e->getTraceAsString(), 1200)."\n";
} finally {
    while (DB::transactionLevel()) DB::rollBack();
}
echo "$good right, $bad wrong\n"; exit($code);
