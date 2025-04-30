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
        Schema::table('task_stages', function (Blueprint $table) {
            $table->string('stage_role')->after('name'); // Role of the stage
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('task_stages', function (Blueprint $table) {
            $table->dropColumn('stage_role');
        });
    }
};
