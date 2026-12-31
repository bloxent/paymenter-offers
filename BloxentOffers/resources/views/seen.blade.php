@php
    $until = fn ($deal) => $deal->coupon->expires_at ? __('bxoffers::t.until', ['day' => $deal->coupon->expires_at->isoFormat('LL')]) : null;
@endphp
@if ($bar)
<aside class="bxo-bar" aria-label="{{ $bar->title }}" x-data="{ open: true }" x-init="document.querySelector('main')?.prepend($el); try { open = localStorage.getItem('bxo-bar') !== '{{ $bar->id }}' } catch (e) {}" x-show="open">
    <p><strong>{{ $bar->title }}</strong> @if ($bar->text) <span>{{ $bar->text }}</span> @endif @if ($until($bar)) <span>{{ $until($bar) }}</span> @endif <a href="{{ $bar->link() }}">{{ $bar->button ?: __('bxoffers::t.see') }}</a></p>
    <button type="button" aria-label="{{ __('bxoffers::t.close') }}" x-on:click="open = false; try { localStorage.setItem('bxo-bar', '{{ $bar->id }}') } catch (e) {}"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg></button>
</aside>
@endif
@if ($window)
<dialog class="bxo-window" aria-labelledby="bxo-title" x-data="{
        shown: false,
        show() { if (this.shown || /* Loupe shows the page itself */ window.name.startsWith('roost-preview') || document.querySelector('dialog[open]')) return; this.shown = true; this.$el.showModal(); try { localStorage.setItem('bxo-{{ $window->id }}', Date.now()) } catch (e) {} },
        init() {
            try { if (Date.now() - (+localStorage.getItem('bxo-{{ $window->id }}') || 0) < {{ $pause }} * 864e5) return } catch (e) {}
            @if ($window->window === 'after') this.timer = setTimeout(() => this.show(), {{ max(3, $window->seconds) * 1000 }});
            @else this.away = (e) => { if (! e.relatedTarget && e.clientY <= 0) this.show() }; document.addEventListener('mouseout', this.away); @endif
        },
        destroy() { clearTimeout(this.timer); this.away && document.removeEventListener('mouseout', this.away) },
    }" x-on:click="$event.target === $el && $el.close()">
    <div class="bxo-in">
        <h2 id="bxo-title">{{ $window->title }}</h2>
        @if ($window->text) <p>{{ $window->text }}</p> @endif
        @if ($until($window)) <p class="is-quiet">{{ $until($window) }}</p> @endif
        <div class="bxo-keys"><a href="{{ $window->link() }}" class="bxo-go">{{ $window->button ?: __('bxoffers::t.see') }}</a><button type="button" x-on:click="$root.close()">{{ __('bxoffers::t.no_thanks') }}</button></div>
    </div>
</dialog>
@endif
@verbatim
<style>
.bxo-bar{display:flex;align-items:center;gap:1rem;padding:.55rem var(--layout-gutter,1rem);background:var(--color-primary,#2563eb);color:var(--primary-foreground,#fff);font-size:.925rem;line-height:1.45}
.bxo-bar :is(p,strong,span,a,button){color:var(--primary-foreground,#fff)!important}
.bxo-bar p{margin:0;flex:1;display:flex;flex-wrap:wrap;gap:.1rem .75rem}
.bxo-bar a{color:inherit;font-weight:700;text-decoration:underline;text-underline-offset:.2em}
.bxo-bar button{background:none;border:0;color:inherit;cursor:pointer;padding:.35rem;margin:-.35rem;border-radius:.4rem;display:grid}
.bxo-bar :focus-visible,.bxo-window :focus-visible{outline:2px solid currentColor;outline-offset:2px}
.bxo-window{margin:auto;padding:0;border:1px solid var(--color-neutral,#d6dae1);border-radius:var(--bx-round,var(--radius-lg,.9rem));background:var(--color-background-secondary,#fff);color:var(--color-base,#16181d);width:min(27rem,calc(100vw - 2rem));text-align:start}
.bxo-window::backdrop{background:rgb(0 0 0/.6)}
.bxo-in{padding:1.75rem}
.bxo-window h2{font-size:1.4rem;font-weight:700;line-height:1.25;margin:0 0 .6rem}
.bxo-window p{margin:0 0 .6rem;line-height:1.55}
.bxo-window .is-quiet{color:var(--color-muted,#565c68);font-size:.9rem}
.bxo-keys{display:flex;flex-wrap:wrap;gap:.75rem 1.25rem;align-items:center;margin-top:1.25rem}
.bxo-go{background:var(--color-primary,#2563eb);color:var(--primary-foreground,#fff);border-radius:var(--radius-md,.5rem);padding:.65rem 1.1rem;font-weight:600}
.bxo-keys button{background:none;border:0;color:inherit;cursor:pointer;padding:.4rem 0}
.bxo-keys button:hover{text-decoration:underline}
@media (prefers-reduced-motion:no-preference){.bxo-window[open]{animation:bxo-in .22s cubic-bezier(.2,.8,.2,1)}@keyframes bxo-in{from{opacity:0;transform:translateY(12px)}}}
</style>
@endverbatim
