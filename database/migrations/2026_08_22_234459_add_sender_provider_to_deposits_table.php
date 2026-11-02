<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which bank / e-wallet the user actually sent the transfer FROM — required
 * for bank_transfer and e_wallet deposits so admin has something concrete
 * to cross-check against the uploaded proof screenshot, since the
 * destination account itself isn't shown on the page (it's relayed over
 * chat and changes often — see PaymentMethodSeeder / deposits page).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deposits', function (Blueprint $table) {
            $table->string('sender_provider')->nullable()->after('network');
        });
    }

    public function down(): void
    {
        Schema::table('deposits', function (Blueprint $table) {
            $table->dropColumn('sender_provider');
        });
    }
};
