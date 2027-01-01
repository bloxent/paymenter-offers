<?php

namespace Paymenter\Extensions\Others\BloxentOffers\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Opened extends Model
{
    protected $table = 'ext_bloxent_offers_opened';

    protected $guarded = ['id'];

    public function door(): BelongsTo
    {
        return $this->belongsTo(Door::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
