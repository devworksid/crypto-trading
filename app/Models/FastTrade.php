<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FastTrade extends Model
{
    protected $fillable = [
        'user_id',
        'pair',
        'side',
        'amount',
        'entry_price',
        'exit_price',
        'duration_seconds',
        'payout_multiplier',
        'payout_amount',
        'payout_status',
        'payout_confirmed_by',
        'payout_confirmed_at',
        'payout_rejection_reason',
        'result',
        'status',
        'expires_at',
        'settled_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:8',
            'entry_price' => 'decimal:8',
            'exit_price' => 'decimal:8',
            'payout_multiplier' => 'decimal:2',
            'payout_amount' => 'decimal:8',
            'expires_at' => 'datetime',
            'settled_at' => 'datetime',
            'payout_confirmed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payoutConfirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payout_confirmed_by');
    }
}
