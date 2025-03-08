<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Str;


return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            // Step 1: Check if columns already exist
            if (!Schema::hasColumn('chat_sessions', 'uuid')) {
                Schema::table('chat_sessions', function (Blueprint $table) {
                    $table->string('uuid')->after('id');
                    $table->string('name')->after('uuid')->nullable();
                });
            }
            
            // Step 2: Generate UUIDs for all records
            DB::table('chat_sessions')->get()->each(function ($session) {
                DB::table('chat_sessions')
                    ->where('id', $session->id)
                    ->update([
                        'uuid' => Str::uuid()->toString(),
                        'name' => 'Chat #' . $session->id
                    ]);
            });
            
            // Step 3: Add unique constraint after populating with values
            Schema::table('chat_sessions', function (Blueprint $table) {
                $table->unique('uuid');
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            $table->dropUnique(['uuid']);
        });
    }
};
