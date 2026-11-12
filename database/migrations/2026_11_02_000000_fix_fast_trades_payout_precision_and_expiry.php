<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - payout_multiplier was decimal(5,2), so the configured 1.125 / 1.375 /
     *   1.625 / 1.875 were stored rounded up (1.13 ...) and every win paid
     *   more than advertised.
     * - On MySQL/MariaDB the first TIMESTAMP NOT NULL column was created with
     *   ON UPDATE CURRENT_TIMESTAMP, so any update to a trade (settling it)
     *   overwrote expires_at with the update time.
     */
    public function up(): void
    {
        Schema::table('fast_trades', function (Blueprint $table) {
            $table->decimal('payout_multiplier', 6, 3)->change();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE fast_trades MODIFY expires_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');
        }

        // Open positions still pay out from the stored multiplier, so give
        // them the exact configured value. Settled trades are left as history.
        foreach (config('fast_trading.payout_multipliers', []) as $seconds => $multiplier) {
            DB::table('fast_trades')
                ->where('status', 'active')
                ->where('duration_seconds', $seconds)
                ->update(['payout_multiplier' => $multiplier]);
        }
    }

    public function down(): void
    {
        Schema::table('fast_trades', function (Blueprint $table) {
            $table->decimal('payout_multiplier', 5, 2)->change();
        });
    }
};
