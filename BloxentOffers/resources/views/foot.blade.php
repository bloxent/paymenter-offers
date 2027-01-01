{{-- Under the cart: what is nearly reached, what costs less for longer, and what goes well with it. --}}
@if ($nearly || $larger->isNotEmpty())
<section class="bx bx-page bx-stack" aria-label="{{ __('bxoffers::w.more_for_you') }}" @if ($extras->isNotEmpty()) style="padding-bottom: 0" @endif>
    @include('bxoffers::kit')
    @php $money = fn ($amount) => new \App\Classes\Price(['price' => $amount, 'currency' => $cart->currency]); @endphp
    @if ($nearly)
        <div class="bx-box bx-stack" style="gap: .75rem">
            <div class="bx-row is-apart">
                <p style="font-weight: 600">{{ $nearly['items'] ? trans_choice(__('bxoffers::w.nearly_items'), $nearly['items'], ['title' => $nearly['deal']->title]) : __('bxoffers::w.nearly_sum', ['sum' => (string) $money($nearly['sum']), 'title' => $nearly['deal']->title]) }}</p>
                <p class="bx-quiet">{{ __('bxoffers::w.less', ['much' => $nearly['deal']->coupon->type === 'percentage' ? (float) $nearly['deal']->coupon->value.'%' : (string) $money($nearly['deal']->coupon->value)]) }}</p>
            </div>
            <div role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $nearly['part'] }}" aria-label="{{ $nearly['deal']->title }}" style="height: .5rem; border-radius: var(--bx-small); background: var(--bx-in); overflow: hidden"><div style="height: 100%; width: {{ $nearly['part'] }}%; background: var(--color-primary)"></div></div>
        </div>
    @endif
    @if ($larger->isNotEmpty())
        <ul class="bx-grid" style="--bx-min: 22rem">
            @foreach ($larger as $one)
                @php $time = trim(($one['kind'] === 'longer' || $one['plan']->billing_period > 1 ? $one['plan']->billing_period.' ' : '').trans_choice(__('services.billing_cycles.'.$one['plan']->billing_unit), $one['plan']->billing_period)); @endphp
                <li class="bx-box bx-row is-apart">
                    <div class="bx-stack is-close" style="flex: 1 1 12rem">
                        @if ($one['kind'] === 'longer') <h2 class="bx-head">{{ __('bxoffers::w.longer', ['name' => $one['product']->name, 'percent' => $one['percent']]) }}</h2><p class="bx-quiet">{{ __('bxoffers::w.longer_about', ['price' => (string) $money($one['more']), 'time' => $time]) }}</p>
                        @else <h2 class="bx-head">{{ __('bxoffers::w.bigger', ['name' => $one['product']->name, 'from' => $one['item']->product->name]) }}</h2><p class="bx-quiet">{{ __('bxoffers::w.bigger_about', ['price' => (string) $money($one['more']), 'time' => $time]) }}</p> @endif
                    </div>
                    <form method="post" action="{{ route('bxoffers.larger') }}" class="bx-fit">@csrf<input type="hidden" name="item" value="{{ $one['item']->id }}"><input type="hidden" name="product" value="{{ $one['product']->id }}"><input type="hidden" name="plan" value="{{ $one['plan']->id }}"><x-button.secondary type="submit">{{ __('bxoffers::w.change_it') }}</x-button.secondary></form>
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endif
@includeWhen($extras->isNotEmpty(), 'bxoffers::extras')
