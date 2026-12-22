<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'tipo_falta' => fn (Blueprint $table) => $table->string('tipo_falta', 100)->nullable(),
            'estado' => fn (Blueprint $table) => $table->unsignedTinyInteger('estado')->default(1),
            'comentarios_descargos' => fn (Blueprint $table) => $table->text('comentarios_descargos')->nullable(),
            'compromiso' => fn (Blueprint $table) => $table->boolean('compromiso')->default(false),
            'fecha_citacion' => fn (Blueprint $table) => $table->date('fecha_citacion')->nullable(),
            'hora_citacion' => fn (Blueprint $table) => $table->time('hora_citacion')->nullable(),
            'apelo' => fn (Blueprint $table) => $table->boolean('apelo')->nullable(),
            'comentario_apelacion' => fn (Blueprint $table) => $table->text('comentario_apelacion')->nullable(),
            'respondio_apelacion' => fn (Blueprint $table) => $table->boolean('respondio_apelacion')->nullable(),
            'respuesta_apelacion' => fn (Blueprint $table) => $table->text('respuesta_apelacion')->nullable(),
            'suspencion' => fn (Blueprint $table) => $table->unsignedTinyInteger('suspencion')->default(0),
            'pdf_descargo' => fn (Blueprint $table) => $table->string('pdf_descargo', 500)->nullable(),
            'firma_empleado' => fn (Blueprint $table) => $table->string('firma_empleado', 500)->nullable(),
            'usuario_id' => fn (Blueprint $table) => $table->unsignedBigInteger('usuario_id')->nullable(),
            'workflow_version' => fn (Blueprint $table) => $table->unsignedTinyInteger('workflow_version')->default(1),
            'decision_principal' => fn (Blueprint $table) => $table->string('decision_principal', 50)->nullable(),
            'resultado_final' => fn (Blueprint $table) => $table->string('resultado_final', 50)->nullable(),
            'motivo_cierre' => fn (Blueprint $table) => $table->text('motivo_cierre')->nullable(),
            'motivo_omision_descargos' => fn (Blueprint $table) => $table->text('motivo_omision_descargos')->nullable(),
            'lugar_citacion' => fn (Blueprint $table) => $table->string('lugar_citacion')->nullable(),
            'medio_notificacion_citacion' => fn (Blueprint $table) => $table->string('medio_notificacion_citacion', 50)->nullable(),
            'fecha_envio_aviso' => fn (Blueprint $table) => $table->dateTime('fecha_envio_aviso')->nullable(),
            'fecha_primera_decision' => fn (Blueprint $table) => $table->dateTime('fecha_primera_decision')->nullable(),
            'fecha_notificacion_decision' => fn (Blueprint $table) => $table->dateTime('fecha_notificacion_decision')->nullable(),
            'fecha_limite_apelacion' => fn (Blueprint $table) => $table->date('fecha_limite_apelacion')->nullable(),
            'fecha_apelacion' => fn (Blueprint $table) => $table->dateTime('fecha_apelacion')->nullable(),
            'fecha_respuesta_apelacion' => fn (Blueprint $table) => $table->dateTime('fecha_respuesta_apelacion')->nullable(),
            'fecha_decision_final' => fn (Blueprint $table) => $table->dateTime('fecha_decision_final')->nullable(),
            'fecha_notificacion_final' => fn (Blueprint $table) => $table->dateTime('fecha_notificacion_final')->nullable(),
        ];

        foreach ($columns as $column => $definition) {
            $this->addColumnIfMissing('faltas_disciplinarias', $column, $definition);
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
