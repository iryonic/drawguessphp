<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ForeignKeyDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('players', function (Blueprint $table): void {
            if (! Schema::hasColumn('players', 'voice_joined')) {
                $table->boolean('voice_joined')->default(false)->after('turn_order');
            }
            if (! Schema::hasColumn('players', 'voice_muted')) {
                $table->boolean('voice_muted')->default(false)->after('voice_joined');
            }
            if (! Schema::hasColumn('players', 'voice_joined_at')) {
                $table->timestamp('voice_joined_at')->nullable()->after('voice_muted');
            }
        });

        if (! Schema::hasTable('voice_signals')) {
            $roomKeyType = $this->resolveMysqlColumnType('rooms', 'id');
            $playerKeyType = $this->resolveMysqlColumnType('players', 'id');

            Schema::create('voice_signals', function (Blueprint $table) use ($roomKeyType, $playerKeyType): void {
                $table->id();
                $this->defineForeignColumn($table, 'room_id', $roomKeyType)->references('id')->on('rooms')->cascadeOnDelete();
                $this->defineForeignColumn($table, 'sender_id', $playerKeyType)->references('id')->on('players')->cascadeOnDelete();
                $this->defineForeignColumn($table, 'target_id', $playerKeyType)->references('id')->on('players')->cascadeOnDelete();
                $table->string('signal_type', 16);
                $table->mediumText('payload')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['room_id', 'target_id', 'id'], 'idx_voice_target_seq');
                $table->index('created_at', 'idx_voice_created_at');
            });
        }
    }

    private function resolveMysqlColumnType(string $table, string $column): ?string
    {
        $driver = Schema::getConnection()->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return null;
        }

        $row = DB::selectOne("SHOW COLUMNS FROM `{$table}` WHERE Field = ?", [$column]);

        return $row && isset($row->Type) ? strtolower((string) $row->Type) : null;
    }

    private function defineForeignColumn(Blueprint $table, string $name, ?string $nativeType): ForeignKeyDefinition
    {
        if ($nativeType !== null) {
            $isUnsigned = str_contains($nativeType, 'unsigned');
            if (str_starts_with($nativeType, 'int(') || $nativeType === 'int' || str_starts_with($nativeType, 'int ')) {
                $isUnsigned ? $table->unsignedInteger($name) : $table->integer($name);

                return $table->foreign($name);
            }
            if (str_starts_with($nativeType, 'bigint')) {
                $isUnsigned ? $table->unsignedBigInteger($name) : $table->bigInteger($name);

                return $table->foreign($name);
            }
        }

        $table->unsignedBigInteger($name);

        return $table->foreign($name);
    }

    public function down(): void
    {
        Schema::dropIfExists('voice_signals');

        Schema::table('players', function (Blueprint $table): void {
            $drop = array_values(array_filter(
                ['voice_joined', 'voice_muted', 'voice_joined_at'],
                static fn (string $col): bool => Schema::hasColumn('players', $col),
            ));
            if (! empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
