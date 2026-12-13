<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->unsignedBigInteger('round_id')->nullable();
            $table->unsignedBigInteger('player_id')->nullable();
            $table->string('message', 255)->nullable();
            $table->enum('type', ['chat', 'guess', 'system', 'reaction'])->default('chat')->index();
            $table->timestamp('created_at')->useCurrent();

            $table->index('room_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
