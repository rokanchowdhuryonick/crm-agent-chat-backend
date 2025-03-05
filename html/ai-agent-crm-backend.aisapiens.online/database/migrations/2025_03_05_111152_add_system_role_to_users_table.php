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
        Schema::table('users', function (Blueprint $table) {
             // Modify the enum to include 'system' 
             DB::statement("ALTER TABLE users MODIFY role ENUM('customer', 'agent', 'admin', 'system') DEFAULT 'customer'");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Revert to original enum values
            DB::statement("ALTER TABLE users MODIFY role ENUM('customer', 'agent', 'admin') DEFAULT 'customer'");
        });
    }
};
