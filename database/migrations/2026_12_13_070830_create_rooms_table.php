<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_code', 10)->unique();
            $table->unsignedBigInteger('host_id')->nullable();
            $table->integer('current_round')->default(1);
            $table->integer('max_rounds')->default(3);
            $table->integer('round_duration')->default(60);
            $table->enum('status', ['lobby', 'playing', 'finished'])->default('lobby');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
