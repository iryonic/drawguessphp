<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('words', function (Blueprint $table) {
            $table->id();
            $table->string('word', 50)->unique();
            $table->enum('difficulty', ['easy', 'medium', 'hard'])->default('easy');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('words');
    }
};
