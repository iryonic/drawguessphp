<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('strokes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('round_id')->constrained('rounds')->cascadeOnDelete();
            $table->string('color', 20)->default('#000000');
            $table->integer('size')->default(5);
            $table->mediumText('points');
            $table->integer('sequence_id')->default(0);
            $table->boolean('is_start')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index('round_id', 'idx_stroke_round');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('strokes');
    }
};
