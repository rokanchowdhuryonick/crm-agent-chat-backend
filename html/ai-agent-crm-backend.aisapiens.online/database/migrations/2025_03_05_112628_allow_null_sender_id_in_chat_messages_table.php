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
            // Drop the foreign key constraint first
            $table->dropForeign(['sender_id']);
            
            // Change the column to be nullable
            $table->unsignedBigInteger('sender_id')->nullable()->change();
            
            // Re-add foreign key with nullable constraint
            $table->foreign('sender_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            // Drop the modified foreign key
            $table->dropForeign(['sender_id']);
            
            // Change back to non-nullable
            $table->unsignedBigInteger('sender_id')->nullable(false)->change();
            
            // Re-add original foreign key constraint
            $table->foreign('sender_id')->references('id')->on('users');
        });
    }
};
