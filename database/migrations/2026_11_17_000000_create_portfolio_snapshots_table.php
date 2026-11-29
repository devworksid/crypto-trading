<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Point-in-time total portfolio value (USDT) per user. The wallet chart
     * aggregates these into OHLC candles, so the history survives a page
     * refresh instead of living only in the browser's memory.
     */
    public function up(): void
    {
        Schema::create('portfolio_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Decimal, not float: these are money values that get compared and
            // aggregated (MIN/MAX), and float rounding would invent movement.
            $table->decimal('total_value', 20, 8);
            $table->timestamp('recorded_at');

            // Every read is "this user's snapshots in a time window".
            $table->index(['user_id', 'recorded_at']);
            // Retention pruning deletes by age across all users.
            $table->index('recorded_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_snapshots');
    }
};
