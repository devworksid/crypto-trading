<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            // 'crypto': wallet address + QR, credited asset derived from
            // `asset`. 'bank' / 'e_wallet': account details relayed to the
            // user by an admin over chat instead of shown on the public
            // deposit form, since these change often.
            $table->enum('type', ['crypto', 'bank', 'e_wallet']);
            $table->string('label');
            $table->string('asset')->nullable();
            $table->string('chain')->nullable();
            $table->string('address')->nullable();
            $table->string('qr_image')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('account_holder')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
