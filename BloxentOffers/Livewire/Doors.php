<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Livewire;

use App\Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Paymenter\Extensions\Others\BloxentOffers\Doors as Behind;
use Paymenter\Extensions\Others\BloxentOffers\Models\Calendar;
use Paymenter\Extensions\Others\BloxentOffers\Models\Opened;
use Paymenter\Extensions\Others\BloxentOffers\Refused;

/** The page with a door for each day. What is behind one is sent only when it is open. */
class Doors extends Component
{
    #[Locked]
    public Calendar $calendar;

    #[Locked]
    public int $shown = 0;

    #[Locked]
    public string $said = '';

    public function mount(string $slug): void
    {
        $this->calendar = Calendar::where('slug', $slug)->firstOrFail();
        abort_unless($this->calendar->isSeen() || Auth::user()?->hasPermission('admin.bxoffers.view'), 404);
    }

    public function look(int $number)
    {
        $this->said = '';
        $mine = Auth::check() && Opened::where('user_id', Auth::id())->whereHas('door', fn ($q) => $q->where(['calendar_id' => $this->calendar->id, 'number' => $number]))->exists();
        try {
            $mine || Behind::open($this->calendar, $number, Auth::user());
            $this->shown = $number;
        } catch (Refused $e) {
            if ($e->getMessage() === 'cal_sign_in') {
                return redirect()->setIntendedUrl($this->calendar->url())->route('login');
            }
            $this->shown = 0;
            $this->said = __('bxoffers::w.'.$e->getMessage(), ['day' => $this->calendar->day(max(1, min($number, $this->calendar->days)))->isoFormat('LL')]);
        }
    }

    public function render()
    {
        $open = Auth::check() ? Opened::where('user_id', Auth::id())->whereHas('door', fn ($q) => $q->where('calendar_id', $this->calendar->id))->with('door.deal.coupon')->get()->pluck('door')->keyBy('number') : collect();
        // The doors stand in an order of their own, always the same one.
        $order = collect(range(1, $this->calendar->days))->sortBy(fn (int $n): string => md5($this->calendar->id.'-'.$n))->values();

        return view('bxoffers::doors', ['order' => $order, 'open' => $open, 'today' => $this->calendar->today(), 'door' => $open->get($this->shown)])->layoutData(['title' => $this->calendar->title, 'description' => $this->calendar->text]);
    }
}
