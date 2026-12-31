<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Models;

use App\Models\Price;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** A price that becomes another one at a certain time, and perhaps goes back. Only for new orders: running services keep theirs. */
class Change extends Model
{
    public const array STATES = ['waits' => 'Waits', 'on' => 'On, goes back', 'done' => 'Done', 'lost' => 'Not done'];

    protected $table = 'ext_bloxent_offers_changes';

    protected $guarded = ['id'];

    protected $attributes = ['state' => 'waits'];

    protected $casts = ['at' => 'datetime', 'back_at' => 'datetime', 'price' => 'float', 'old_price' => 'float'];

    public function of(): BelongsTo
    {
        return $this->belongsTo(Price::class, 'price_id');
    }

    public static function run(): void
    {
        // First what goes back, then what is new: one can begin in the minute in which another ends.
        foreach (self::where('state', 'on')->where('back_at', '<=', now())->orderBy('back_at')->pluck('id') as $id) {
            self::step($id, fn (self $one, Price $price) => abs($price->price - $one->price) < 0.005 ? [$one->old_price, 'done', null] : [null, 'done', 'Somebody had changed the price by hand, so it was left alone.']);
        }
        foreach (self::where('state', 'waits')->where('at', '<=', now())->orderBy('at')->pluck('id') as $id) {
            self::step($id, function (self $one, Price $price): array {
                if ($one->back_at?->isPast()) {
                    return [null, 'lost', 'Its time was over before it could begin.'];
                }
                if ($one->back_at && self::where('price_id', $one->price_id)->where('state', 'on')->exists()) {
                    return [null, 'lost', 'Another change for a time was still on.'];
                }
                $one->old_price = $price->price;

                return [$one->price, $one->back_at ? 'on' : 'done', null];
            });
        }
    }

    private static function step(int $id, callable $do): void
    {
        DB::transaction(function () use ($id, $do): void {
            $one = self::whereKey($id)->lockForUpdate()->first();
            $price = $one ? Price::whereKey($one->price_id)->lockForUpdate()->first() : null;
            if (! $one || ! in_array($one->state, ['waits', 'on'], true)) {
                return;
            }
            if (! $price) {
                $one->update(['state' => 'lost', 'note' => 'This price does not exist any more.']);

                return;
            }
            [$new, $state, $note] = $do($one, $price);
            if ($new !== null) {
                $price->update(['price' => $new]);
            }
            $one->update(['state' => $state, 'note' => $note]);
        });
    }
}
