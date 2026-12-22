<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $descargoColumns = [
            'respuestas' => fn (Blueprint $table) => $table->json('respuestas')->nullable(),
            'testigos' => fn (Blueprint $table) => $table->json('testigos')->nullable(),
            'preguntas_snapshot' => fn (Blueprint $table) => $table->json('preguntas_snapshot')->nullable(),
            'version' => fn (Blueprint $table) => $table->unsignedInteger('version')->default(1),
            'estado' => fn (Blueprint $table) => $table->string('estado', 30)->default('borrador'),
            'fecha_finalizacion' => fn (Blueprint $table) => $table->dateTime('fecha_finalizacion')->nullable(),
            'documento_disciplinario_id' => fn (Blueprint $table) => $table->unsignedBigInteger('documento_disciplinario_id')->nullable(),
        ];

        $cuestionarioColumns = [
            'version' => fn (Blueprint $table) => $table->unsignedInteger('version')->default(1),
            'estado' => fn (Blueprint $table) => $table->string('estado', 30)->default('borrador'),
            'cerrado_at' => fn (Blueprint $table) => $table->dateTime('cerrado_at')->nullable(),
        ];

        foreach ($descargoColumns as $column => $definition) {
            $this->addColumnIfMissing('descargos', $column, $definition);
        }

        foreach ($cuestionarioColumns as $column => $definition) {
            $this->addColumnIfMissing('cuestionarios', $column, $definition);
        }

        $this->addColumnIfMissing(
            'respuestas',
            'cuestionario_id',
            fn (Blueprint $table) => $table->unsignedBigInteger('cuestionario_id')->nullable()
        );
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
