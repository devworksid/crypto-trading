<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indexes matching the Fast Trading page's actual queries. EXPLAIN before
     * this showed full scans + filesort for:
     *
     *   - active / recent settled positions:
     *       WHERE user_id = ? AND status = ? ORDER BY created_at DESC [LIMIT 10]
     *   - pending payouts (cards, badge count/sum, status polls):
     *       WHERE user_id = ? AND result = 'win' AND payout_status = 'pending'
     *       ORDER BY created_at DESC
     *   - settlement sweep (every 5s, app:settle-fast-trades):
     *       WHERE status = 'active' AND expires_at <= ?
     */
    public function up(): void
    {
        Schema::table('fast_trades', function (Blueprint $table) {
            $table->index(['user_id', 'status', 'created_at'], 'fast_trades_user_status_created_index');
            $table->index(['user_id', 'result', 'payout_status', 'created_at'], 'fast_trades_user_payout_created_index');
            $table->index(['status', 'expires_at'], 'fast_trades_status_expires_index');
        });
    }

    public function down(): void
    {
        Schema::table('fast_trades', function (Blueprint $table) {
            $table->dropIndex('fast_trades_user_status_created_index');
            $table->dropIndex('fast_trades_user_payout_created_index');
            $table->dropIndex('fast_trades_status_expires_index');
        });
    }
};
