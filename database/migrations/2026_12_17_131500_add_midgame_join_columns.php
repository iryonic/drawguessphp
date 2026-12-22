<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table): void {
            if (! Schema::hasColumn('rooms', 'allow_midgame_join')) {
                $table->boolean('allow_midgame_join')->default(true)->after('voice_enabled');
            }
        });

        Schema::table('players', function (Blueprint $table): void {
            if (! Schema::hasColumn('players', 'can_draw')) {
                $table->boolean('can_draw')->default(true)->after('turn_order');
            }
        });
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table): void {
            if (Schema::hasColumn('players', 'can_draw')) {
                $table->dropColumn('can_draw');
            }
        });

        Schema::table('rooms', function (Blueprint $table): void {
            if (Schema::hasColumn('rooms', 'allow_midgame_join')) {
                $table->dropColumn('allow_midgame_join');
            }
        });
    }
};
