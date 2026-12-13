<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('rooms', 'used_word_ids')) {
            Schema::table('rooms', function (Blueprint $table): void {
                $table->text('used_word_ids')->nullable()->after('word_difficulty');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('rooms', 'used_word_ids')) {
            Schema::table('rooms', function (Blueprint $table): void {
                $table->dropColumn('used_word_ids');
            });
        }
    }
};
