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
            DB::statement("ALTER TABLE chat_messages MODIFY type ENUM('text', 'image', 'video', 'link', 'stage') NOT NULL DEFAULT 'text'");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            // Revert back to original enum
        DB::statement("ALTER TABLE chat_messages MODIFY type ENUM('text', 'image', 'video', 'link') NOT NULL DEFAULT 'text'");
        });
    }
};
