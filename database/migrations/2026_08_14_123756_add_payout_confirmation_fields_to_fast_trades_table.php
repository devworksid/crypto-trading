<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('fast_trades', function (Blueprint $table) {
            // Null for 'lose'/'draw' (nothing to confirm — no profit moves).
            // 'pending'/'completed'/'rejected' for 'win' — the wallet is only
            // credited once an admin confirms, per the confirmed business
            // rule: win/lose is still decided purely by price, but releasing
            // the profit requires admin sign-off.
            $table->string('payout_status')->nullable()->after('payout_amount');
            $table->foreignId('payout_confirmed_by')->nullable()->after('payout_status')->constrained('users')->nullOnDelete();
            $table->timestamp('payout_confirmed_at')->nullable()->after('payout_confirmed_by');
            $table->text('payout_rejection_reason')->nullable()->after('payout_confirmed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fast_trades', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payout_confirmed_by');
            $table->dropColumn(['payout_status', 'payout_confirmed_at', 'payout_rejection_reason']);
        });
    }
};
