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
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('chat_session_id');
            $table->unsignedBigInteger('sender_id'); // customer or agent
            $table->text('message')->nullable();
            $table->string('attachment')->nullable(); // file path for images/videos
            $table->enum('type', ['text', 'image', 'video', 'link'])->default('text');
            $table->timestamps();

            $table->foreign('chat_session_id')->references('id')->on('chat_sessions');
            $table->foreign('sender_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};
