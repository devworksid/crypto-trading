<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deposit extends Model
{
    protected $fillable = [
        'user_id',
        'method',
        'asset',
        'network',
        'sender_provider',
        'fiat_currency',
        'fiat_amount',
        'amount',
        'proof_image',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:8',
            'fiat_amount' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    protected function proofImageUrl(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                if (! $this->proof_image) {
                    return null;
                }

                // Use /files/ instead of /storage/ because server blocks /storage/ path
                // Files are served via Laravel route (routes/web.php) from storage/app/public
                return asset('files/'.ltrim($this->proof_image, '/'));
            },
        );
    }
}
