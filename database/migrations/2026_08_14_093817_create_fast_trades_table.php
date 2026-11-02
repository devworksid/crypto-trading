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
        Schema::create('fast_trades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('pair');
            $table->string('side'); // 'up' or 'down'
            $table->decimal('amount', 20, 8);
            $table->decimal('entry_price', 20, 8);
            $table->decimal('exit_price', 20, 8)->nullable();
            $table->unsignedInteger('duration_seconds');
            $table->decimal('payout_multiplier', 5, 2);
            $table->decimal('payout_amount', 20, 8)->nullable();
            $table->string('result')->nullable(); // 'win', 'lose', 'draw'
            $table->string('status')->default('active'); // 'active', 'settled'
            $table->timestamp('expires_at');
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fast_trades');
    }
};
