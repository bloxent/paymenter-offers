<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Models;

use App\Models\Coupon;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Paymenter\Extensions\Others\BloxentOffers\Deals;

class Deal extends Model
{
    public const array FOR = ['all' => 'Everybody', 'new' => 'Who has not paid for anything yet', 'running' => 'Who has a running service', 'group' => 'A group'];

    public const array WINDOW = ['none' => 'No window', 'after' => 'After some seconds', 'leaving' => 'When somebody is about to leave (computers only)'];

    protected $table = 'ext_bloxent_offers_deals';

    protected $guarded = ['id'];

    protected $attributes = ['is_active' => true, 'by_itself' => true, 'in_bar' => false, 'window' => 'none', 'seconds' => 20, 'for' => 'all', 'least_items' => 0, 'least_sum' => 0, 'sort' => 0, 'opened' => 0];

    protected $casts = ['is_active' => 'boolean', 'by_itself' => 'boolean', 'in_bar' => 'boolean', 'least_sum' => 'float'];

    protected static function booted(): void
    {
        // Without its conditions the code would be open to everybody. Services keep what they were promised: they count by the coupon,
        // so one that was used stays and only ends.
        static::deleted(function (self $one): void {
            if ($coupon = Coupon::find($one->coupon_id)) {
                $coupon->services()->exists() ? $coupon->forceFill(['expires_at' => now()->subDay()])->save() : $coupon->delete();
            }
        });
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function runs(): bool
    {
        return $this->is_active && $this->coupon && ! $this->coupon->starts_at?->isFuture() && ! $this->coupon->expires_at?->copy()->endOfDay()->isPast();
    }

    public function isFor(?User $user): bool
    {
        return match ($this->for) {
            'all' => true,
            'new' => $user !== null && Deals::isNew($user),
            'running' => $user !== null && Deals::running($user) > 0,
            'group' => $user !== null && ($this->group?->has($user) ?? false),
            default => false,
        };
    }

    /** Where its button leads. Only into the shop or to a real address. */
    public function target(): ?string
    {
        $url = trim((string) $this->url);

        return preg_match('~^/(?![/\\\\])~', $url) ? url($url) : (preg_match('~^https?://~i', $url) ? $url : null);
    }

    public function link(): string
    {
        return route('bxoffers.open', ['code' => $this->coupon->code]);
    }
}
