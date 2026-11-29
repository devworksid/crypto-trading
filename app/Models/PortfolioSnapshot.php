<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One reading of a user's total portfolio value (USDT). Written by
 * app:snapshot-portfolios every minute and, throttled, by the wallet's live
 * value poll; read back as OHLC candles by PortfolioSnapshotService.
 */
class PortfolioSnapshot extends Model
{
    use MassPrunable;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'total_value',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'total_value' => 'decimal:8',
            'recorded_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Retention for `php artisan model:prune` (scheduled daily).
     */
    public function prunable(): Builder
    {
        return static::where('recorded_at', '<', now()->subDays((int) config('portfolio.retention_days', 30)));
    }
}
