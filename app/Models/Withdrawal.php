<?php

namespace App\Models;

use App\Http\Controllers\StorageFileController;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Withdrawal extends Model
{
    protected $fillable = [
        'user_id',
        'method',
        'asset',
        'network',
        'account_name',
        'amount',
        'destination',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'tx_hash',
        'processing_notes',
        'admin_message',
        'proof_image',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:8',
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
            // Private uploads resolve to the authenticated /secure-files/ route
            get: fn (): ?string => StorageFileController::url($this->proof_image),
        );
    }
}
