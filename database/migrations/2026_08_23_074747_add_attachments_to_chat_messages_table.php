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
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->string('type', 20)->default('text')->after('sender_role');
            $table->string('attachment_path')->nullable()->after('body');
            $table->string('attachment_name')->nullable()->after('attachment_path');
            $table->string('attachment_mime')->nullable()->after('attachment_name');
            $table->unsignedBigInteger('attachment_size')->nullable()->after('attachment_mime');
            $table->boolean('is_voice_note')->default(false)->after('attachment_size');
            $table->decimal('latitude', 10, 7)->nullable()->after('is_voice_note');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });

        // Attachment-only / location-only messages have no text body.
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->text('body')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropColumn([
                'type',
                'attachment_path',
                'attachment_name',
                'attachment_mime',
                'attachment_size',
                'is_voice_note',
                'latitude',
                'longitude',
            ]);
        });

        Schema::table('chat_messages', function (Blueprint $table) {
            $table->text('body')->nullable(false)->change();
        });
    }
};
