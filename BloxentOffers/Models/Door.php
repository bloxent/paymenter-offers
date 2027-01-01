<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Door extends Model
{
    public const array KINDS = ['text' => 'A few words', 'deal' => 'An offer', 'credit' => 'Credit'];

    protected $table = 'ext_bloxent_offers_doors';

    protected $guarded = ['id'];

    protected $attributes = ['kind' => 'text'];

    protected $casts = ['number' => 'integer', 'amount' => 'float', 'most' => 'integer'];

    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class);
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function opened(): HasMany
    {
        return $this->hasMany(Opened::class);
    }

    /** Nothing was put behind it yet. */
    public function isEmpty(): bool
    {
        return match ($this->kind) {
            'deal' => ! $this->deal_id,
            'credit' => ! $this->amount,
            default => blank($this->title) && blank($this->text),
        };
    }

    /** Where its button leads. Only into the shop or to a real address. */
    public function target(): ?string
    {
        return $this->kind === 'deal' ? ($this->deal?->runs() ? $this->deal->link() : null) : (new Deal(['url' => $this->url]))->target();
    }
}
