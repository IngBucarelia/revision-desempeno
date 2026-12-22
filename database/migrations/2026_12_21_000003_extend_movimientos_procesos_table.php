<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'codigo_proceso' => fn (Blueprint $table) => $table->string('codigo_proceso', 100)->nullable(),
            'estado_anterior' => fn (Blueprint $table) => $table->unsignedTinyInteger('estado_anterior')->nullable(),
            'estado_nuevo' => fn (Blueprint $table) => $table->unsignedTinyInteger('estado_nuevo')->nullable(),
            'comentarios' => fn (Blueprint $table) => $table->text('comentarios')->nullable(),
            'documento_disciplinario_id' => fn (Blueprint $table) => $table->unsignedBigInteger('documento_disciplinario_id')->nullable(),
        ];

        foreach ($columns as $column => $definition) {
            $this->addColumnIfMissing('movimientos_procesos', $column, $definition);
        }
    }

    public function down(): void
    {
    }

    private function addColumnIfMissing(string $tableName, string $column, \Closure $definition): void
    {
        if (!Schema::hasTable($tableName) || Schema::hasColumn($tableName, $column)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($definition) {
            $definition($table);
        });
    }
};
