<div class="bx bx-page">
    @include('bxoffers::kit')
    <div class="bx-stack is-close bx-text"><h1 class="bx-title">{{ $calendar->title }}</h1>@if ($calendar->text) <p>{{ $calendar->text }}</p> @endif</div>
    @if ($today < 1) <p class="bx-state is-wait">{{ __('bxoffers::w.cal_soon', ['day' => $calendar->starts_on->isoFormat('LL')]) }}</p>
    @elseif ($today > $calendar->days) <p class="bx-state">{{ __('bxoffers::w.cal_over') }}</p>
    @elseif (! auth()->check()) <p class="bx-state is-wait">{{ __('bxoffers::w.cal_sign_in') }}</p> @endif
    <div aria-live="polite">
        @if ($said) <p class="bx-state is-wait">{{ $said }}</p> @endif
        @if ($door)
            <section class="bx-box bx-stack" wire:key="behind-{{ $door->id }}">
                <div class="bx-stack is-close">
                    <p class="bx-quiet">{{ $calendar->day($door->number)->isoFormat('LL') }}</p>
                    <h2 class="bx-head" style="font-size: 1.35rem">{{ $door->title ?: ($door->kind === 'deal' && $door->deal ? $door->deal->title : __('bxoffers::w.cal_gift_'.($door->isEmpty() ? 'none' : $door->kind))) }}</h2>
                    @if ($text = $door->text ?: ($door->kind === 'deal' ? $door->deal?->text : null)) <p style="white-space: pre-line">{{ $text }}</p> @endif
                    @if ($door->kind === 'credit' && $door->amount) <p class="bx-state is-good">{{ __('bxoffers::w.cal_credit', ['amount' => (string) new \App\Classes\Price(['price' => $door->amount, 'currency' => \App\Models\Currency::find(config('settings.default_currency'))])]) }}</p> @endif
                    @if ($door->kind === 'deal' && ! $door->deal?->runs()) <p class="bx-state">{{ __('bxoffers::t.over') }}</p> @endif
                </div>
                @if ($to = $door->target()) <div class="bx-fit"><a href="{{ $to }}"><x-button.primary type="button" tabindex="-1">{{ __($door->kind === 'deal' ? 'bxoffers::w.cal_use' : 'bxoffers::t.see') }}</x-button.primary></a></div> @endif
            </section>
        @endif
    </div>
    <ul class="bxo-doors">
        @foreach ($order as $n)
            @php $state = $open->has($n) ? 'open' : ($n === $today ? 'today' : ($n > $today ? 'later' : ($calendar->catch_up && $today <= $calendar->days ? 'past' : 'gone'))); @endphp
            <li wire:key="door-{{ $n }}"><button type="button" class="bxo-door is-{{ $state }}{{ $door?->number === $n ? ' is-shown' : '' }}" wire:click="look({{ $n }})" wire:loading.attr="disabled" @disabled($state === 'gone')>
                <b>{{ $n }}</b><span>{{ __("bxoffers::w.door_$state") }}</span>
            </button></li>
        @endforeach
    </ul>
    @verbatim
    <style>
    .bxo-doors{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.75rem}
    @media (min-width:40rem){.bxo-doors{grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem}}
    @media (min-width:64rem){.bxo-doors{grid-template-columns:repeat(6,minmax(0,1fr))}}
    .bxo-door{width:100%;aspect-ratio:1/1;display:flex;flex-direction:column;justify-content:space-between;align-items:flex-start;padding:clamp(.75rem,.5rem + 1vw,1.15rem);background:var(--bx-fill);border:1px solid var(--bx-line);border-radius:var(--bx-round);color:var(--color-base);cursor:pointer;text-align:start;transition:border-color .15s,transform .15s}
    .bxo-door b{font-size:clamp(1.9rem,1.3rem + 2vw,3rem);font-weight:800;line-height:1;font-variant-numeric:tabular-nums}
    .bxo-door span{font-size:.8125rem;color:var(--color-muted);max-width:100%;overflow-wrap:anywhere}
    .bxo-door:hover:not(:disabled){border-color:var(--color-primary)}.bxo-door:active:not(:disabled){transform:scale(.97)}
    .bxo-door.is-today{border:2px solid var(--color-primary)}.bxo-door.is-today :is(b,span){color:var(--bx-go,var(--color-primary))}
    .bxo-door.is-open{background:var(--bx-in)}.bxo-door.is-shown{border:2px solid var(--color-primary)}
    .bxo-door:is(.is-gone,.is-later) b{color:var(--color-muted)}.bxo-door:disabled{cursor:default}
    @media (prefers-reduced-motion:reduce){.bxo-door{transition:none}}
    </style>
    @endverbatim
</div>
