<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** A door for each day: for December, or for the birthday of the shop. */
class Calendar extends Model
{
    protected $table = 'ext_bloxent_offers_calendars';

    protected $guarded = ['id'];

    protected $attributes = ['days' => 24, 'for' => 'all', 'catch_up' => true, 'in_menu' => true, 'is_on' => true];

    protected $casts = ['starts_on' => 'date', 'days' => 'integer', 'catch_up' => 'boolean', 'in_menu' => 'boolean', 'is_on' => 'boolean'];

    protected static function booted(): void
    {
        // As many doors as days, always.
        static::saved(function (self $one): void {
            $one->doors()->where('number', '>', $one->days)->delete();
            $there = $one->doors()->pluck('number')->all();
            foreach (array_diff(range(1, max(1, $one->days)), $there) as $number) {
                $one->doors()->create(['number' => $number]);
            }
        });
    }

    public function doors(): HasMany
    {
        return $this->hasMany(Door::class)->orderBy('number');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function day(int $number): Carbon
    {
        return $this->starts_on->copy()->addDays($number - 1);
    }

    /** The door of today: 0 before the first day, more than there are doors when it is over. */
    public function today(): int
    {
        return max(0, (int) floor($this->starts_on->copy()->startOfDay()->diffInDays(now()->startOfDay())) + 1);
    }

    public function runs(): bool
    {
        return $this->is_on && $this->today() >= 1 && $this->today() <= $this->days;
    }

    /** Before the first day it can be looked at already, and for two weeks after the last. */
    public function isSeen(): bool
    {
        return $this->is_on && now()->between($this->starts_on->copy()->subDays(14), $this->day($this->days)->endOfDay()->addDays(14));
    }

    public function isFor(?User $user): bool
    {
        return (new Deal(['for' => $this->for, 'group_id' => $this->group_id]))->isFor($user);
    }

    public function url(): string
    {
        return route('bxoffers.calendar', ['slug' => $this->slug]);
    }
}
