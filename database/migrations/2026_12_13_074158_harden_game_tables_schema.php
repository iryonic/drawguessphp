<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('rooms', 'max_players')) {
            Schema::table('rooms', function (Blueprint $table): void {
                $table->integer('max_players')->default(8)->after('round_duration');
            });
        }

        if (! Schema::hasColumn('rounds', 'drawer_turn_order')) {
            Schema::table('rounds', function (Blueprint $table): void {
                $table->integer('drawer_turn_order')->nullable()->after('drawer_id');
            });
        }

        $driver = Schema::getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE players MODIFY last_active TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');

            $hasIndex = collect(DB::select("SHOW INDEX FROM players WHERE Key_name = 'idx_player_last_active'"))->isNotEmpty();
            if (! $hasIndex) {
                Schema::table('players', function (Blueprint $table): void {
                    $table->index('last_active', 'idx_player_last_active');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('rounds', 'drawer_turn_order')) {
            Schema::table('rounds', function (Blueprint $table): void {
                $table->dropColumn('drawer_turn_order');
            });
        }

        if (Schema::hasColumn('rooms', 'max_players')) {
            Schema::table('rooms', function (Blueprint $table): void {
                $table->dropColumn('max_players');
            });
        }
    }
};
