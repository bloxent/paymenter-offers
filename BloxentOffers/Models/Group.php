<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Models;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Paymenter\Extensions\Others\BloxentOffers\Deals;

/** People who get other prices: put in by hand, or in it by themselves as long as they fulfil what is asked. */
class Group extends Model
{
    protected $table = 'ext_bloxent_offers_groups';

    protected $guarded = ['id'];

    protected $casts = ['spent' => 'float'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ext_bloxent_offers_members', 'group_id', 'user_id');
    }

    public function has(User $user): bool
    {
        return $this->users()->whereKey($user->id)->exists()
            || ($this->services > 0 && Deals::running($user) >= $this->services)
            || ($this->spent > 0 && self::paid($user) >= $this->spent);
    }

    /** Everything paid in the currency of the shop. */
    public static function paid(User $user): float
    {
        return (float) DB::table('invoice_items')->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')->where('invoices.user_id', $user->id)->where('invoices.status', Invoice::STATUS_PAID)->where('invoices.currency_code', config('settings.default_currency'))
            // Money put into the credit is spent later; counted here it would count twice.
            ->where(fn ($q) => $q->whereNull('invoice_items.reference_type')->orWhere('invoice_items.reference_type', '!=', \App\Models\Credit::class))->sum(DB::raw('invoice_items.price * invoice_items.quantity'));
    }
}
