<?php

namespace Paymenter\Extensions\Others\BloxentOffers;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Paymenter\Extensions\Others\BloxentOffers\Models\Calendar;
use Paymenter\Extensions\Others\BloxentOffers\Models\Deal;
use Paymenter\Extensions\Others\BloxentOffers\Models\Door;
use Paymenter\Extensions\Others\BloxentOffers\Models\Opened;

class Doors
{
    /** Why this door stays closed, as a key of our words; null when it opens. */
    public static function why(Calendar $calendar, int $number, ?User $user): ?string
    {
        $today = $calendar->today();

        return match (true) {
            ! $calendar->is_on || $number < 1 || $number > $calendar->days => 'cal_over',
            $number > $today => 'cal_early',
            ! $calendar->runs() => 'cal_over',
            $number < $today && ! $calendar->catch_up => 'cal_late',
            ! $user => 'cal_sign_in',
            ! $calendar->isFor($user) => 'cal_not_you',
            default => null,
        };
    }

    public static function open(Calendar $calendar, int $number, ?User $user): Door
    {
        if ($why = self::why($calendar, $number, $user)) {
            throw new Refused($why);
        }

        return DB::transaction(function () use ($calendar, $number, $user): Door {
            $door = Door::where(['calendar_id' => $calendar->id, 'number' => $number])->lockForUpdate()->first() ?? throw new Refused('cal_over');
            if ($door->opened()->where('user_id', $user->id)->exists()) {
                return $door;
            }
            if ($door->most && $door->opened()->count() >= $door->most) {
                throw new Refused('cal_empty');
            }
            Opened::create(['door_id' => $door->id, 'user_id' => $user->id]);
            if ($door->kind === 'credit' && $door->amount > 0) {
                User::whereKey($user->id)->lockForUpdate()->first();
                $credit = $user->credits()->firstOrCreate(['currency_code' => config('settings.default_currency')], ['amount' => 0]);
                $credit->update(['amount' => round((float) $credit->amount + $door->amount, 2)]);
            }

            return $door;
        });
    }

    /** An offer that lies behind a door is for whoever opened it, not for everybody who hears its code. */
    public static function guards(Deal $deal, ?User $user): ?string
    {
        if ($deal->by_itself || ! Door::where('deal_id', $deal->id)->exists()) {
            return null;
        }

        return ! $user ? 'sign_in' : (Opened::where('user_id', $user->id)->whereHas('door', fn ($q) => $q->where('deal_id', $deal->id))->exists() ? null : 'not_you');
    }
}
