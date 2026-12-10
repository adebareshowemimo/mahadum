<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FutureLanguagePurchase extends Model
{
    public const PRICE_MINOR = 500_000;

    protected $guarded = [];

    protected $casts = [
        'amount_minor' => 'integer',
        'paid_at' => 'datetime',
        'access_starts_at' => 'datetime',
        'access_ends_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
