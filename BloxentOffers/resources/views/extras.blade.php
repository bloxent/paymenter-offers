<section class="bx bx-page bx-stack" aria-labelledby="bxo-extras">
    @include('bxoffers::kit')
    <h2 id="bxo-extras" class="bx-head">{{ __('bxoffers::t.goes_with') }}</h2>
    <ul class="bx-grid">
        @foreach ($extras as $one)
            <li class="bx-box bx-row is-apart">
                <div class="bx-stack is-close" style="flex: 1 1 10rem"><h3 class="bx-head">{{ $one->product->name }}</h3>@if ($one->text) <p class="bx-quiet">{{ $one->text }}</p> @endif<p>{{ $one->product->price() }}</p></div>
                <a href="{{ route('products.checkout', [$one->product->category, $one->product]) }}" wire:navigate class="bx-fit"><x-button.secondary type="button" tabindex="-1">{{ __('bxoffers::t.add') }}</x-button.secondary></a>
            </li>
        @endforeach
    </ul>
</section>
