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
            // Rename original 'attachment' column if it stores the original path
            // $table->renameColumn('attachment', 'attachment_original_path'); // Optional rename

            // Or, if 'attachment' wasn't consistently the original path, add it:
            $table->string('attachment_original_path')->nullable()->after('message');

            // Add columns for processed media and thumbnails
            $table->string('attachment_processed_path')->nullable()->after('attachment_original_path'); // HLS manifest path or optimized image path
            $table->string('attachment_thumbnail_path')->nullable()->after('attachment_processed_path');
            $table->enum('processing_status', ['pending', 'processing', 'completed', 'failed'])->default('pending')->after('attachment_thumbnail_path');
            $table->text('processing_error')->nullable()->after('processing_status');

            // Add index for status lookup
            $table->index('processing_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            // Reverse the changes
            $table->dropIndex(['processing_status']);
            $table->dropColumn([
                'attachment_original_path', // Drop if added, otherwise rename back if you renamed
                'attachment_processed_path',
                'attachment_thumbnail_path',
                'processing_status',
                'processing_error',
            ]);
            // If you renamed:
            // $table->renameColumn('attachment_original_path', 'attachment');
        });
    }
};
