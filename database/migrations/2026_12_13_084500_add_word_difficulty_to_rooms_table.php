<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('rooms', 'word_difficulty')) {
            Schema::table('rooms', function (Blueprint $table): void {
                $table->string('word_difficulty', 20)->default('mixed')->after('max_players');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('rooms', 'word_difficulty')) {
            Schema::table('rooms', function (Blueprint $table): void {
                $table->dropColumn('word_difficulty');
            });
        }
    }
};
