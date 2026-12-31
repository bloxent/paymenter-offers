<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Models;

use App\Models\Cart;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/** "Goes well with it": something to take along with what is in the cart. */
class Extra extends Model
{
    protected $table = 'ext_bloxent_offers_extras';

    protected $guarded = ['id'];

    protected $attributes = ['is_active' => true, 'sort' => 0];

    protected $casts = ['beside' => 'array', 'is_active' => 'boolean'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return Collection<int, self> */
    public static function for(Cart $cart, int $most): Collection
    {
        $in = $cart->items->pluck('product_id')->map(intval(...));
        if ($in->isEmpty()) {
            return collect();
        }

        return self::where('is_active', true)->whereNotIn('product_id', $in)->whereHas('product', fn ($q) => $q->where('hidden', false)->whereHas('category'))->with(['product.category', 'product.plans.prices'])->orderBy('sort')->orderBy('id')->get()
            ->filter(fn (self $one): bool => (! $one->beside || $in->intersect(array_map(intval(...), $one->beside))->isNotEmpty()) && $one->product->stock !== 0 && $one->product->price()->available)->unique('product_id')->take($most)->values();
    }
}
