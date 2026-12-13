<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('players', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('username', 50);
            $table->string('avatar', 255)->nullable();
            $table->integer('score')->default(0);
            $table->boolean('is_host')->default(false);
            $table->integer('turn_order')->default(0);
            $table->timestamp('last_active')->useCurrent()->index('idx_player_last_active');
            $table->string('session_token', 64)->index();

            $table->unique(['room_id', 'username']);
            $table->index('room_id', 'idx_player_room');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('players');
    }
};
