<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kyc_submissions', function (Blueprint $table) {
            $table->string('citizenship_type', 10)->default('wni')->after('nationality');
            $table->string('country')->nullable()->after('citizenship_type');
            $table->string('phone', 20)->nullable()->after('country');
            $table->date('date_of_birth')->nullable()->after('phone');
            $table->text('address')->nullable()->after('date_of_birth');
            $table->string('occupation')->nullable()->after('address');
        });
    }

    public function down(): void
    {
        Schema::table('kyc_submissions', function (Blueprint $table) {
            $table->dropColumn(['citizenship_type', 'country', 'phone', 'date_of_birth', 'address', 'occupation']);
        });
    }
};
