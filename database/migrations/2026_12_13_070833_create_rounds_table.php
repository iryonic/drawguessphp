<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->integer('round_number');
            $table->foreignId('drawer_id')->nullable()->constrained('players')->nullOnDelete();
            $table->foreignId('word_id')->nullable()->constrained('words')->nullOnDelete();
            $table->string('word_options', 255)->nullable();
            $table->string('hints_mask', 255)->nullable();
            $table->timestamp('start_time')->nullable();
            $table->timestamp('end_time')->nullable();
            $table->enum('status', ['choosing', 'countdown', 'drawing', 'ended', 'game_over'])->default('choosing');

            $table->index('room_id', 'idx_round_room');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rounds');
    }
};
