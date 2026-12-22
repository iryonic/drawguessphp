<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('strokes', function (Blueprint $table): void {
            if (! Schema::hasColumn('strokes', 'op_id')) {
                $table->string('op_id', 64)->nullable()->after('is_start');
            }
        });

        $driver = Schema::getConnection()->getDriverName();
        $hasRoundIdIdx = false;
        $hasUniqueOpIdx = false;

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $indexes = collect(DB::select('SHOW INDEX FROM strokes'))->pluck('Key_name')->all();
            $hasRoundIdIdx = in_array('idx_stroke_round_id_seq', $indexes, true);
            $hasUniqueOpIdx = in_array('uniq_stroke_round_op', $indexes, true);
        }

        Schema::table('strokes', function (Blueprint $table) use ($hasRoundIdIdx, $hasUniqueOpIdx): void {
            if (! $hasRoundIdIdx) {
                $table->index(['round_id', 'id'], 'idx_stroke_round_id_seq');
            }
            if (! $hasUniqueOpIdx) {
                $table->unique(['round_id', 'op_id'], 'uniq_stroke_round_op');
            }
        });
    }

    public function down(): void
    {
        Schema::table('strokes', function (Blueprint $table): void {
            if (Schema::hasColumn('strokes', 'op_id')) {
                $table->dropUnique('uniq_stroke_round_op');
                $table->dropIndex('idx_stroke_round_id_seq');
                $table->dropColumn('op_id');
            }
        });
    }
};
