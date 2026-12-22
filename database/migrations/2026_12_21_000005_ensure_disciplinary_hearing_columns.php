<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('descargos')) {
            Schema::create('descargos', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('falta_disciplinaria_id');
                $table->string('direccion_trabajador')->nullable();
                $table->string('telefono_trabajador')->nullable();
                $table->string('labor')->nullable();
                $table->text('comentarios')->nullable();
                $table->string('firma_implicado')->nullable();
                $table->string('firma_responsable')->nullable();
                $table->string('responsable_cargo')->nullable();
                $table->json('respuestas')->nullable();
                $table->json('testigos')->nullable();
                $table->json('preguntas_snapshot')->nullable();
                $table->json('datos_acta')->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->string('estado', 30)->default('borrador');
                $table->dateTime('fecha_finalizacion')->nullable();
                $table->unsignedBigInteger('documento_disciplinario_id')->nullable();
                $table->timestamps();
            });

            return;
        }

        $columns = [
            'falta_disciplinaria_id' => fn (Blueprint $table) => $table->unsignedBigInteger('falta_disciplinaria_id')->nullable(),
            'direccion_trabajador' => fn (Blueprint $table) => $table->string('direccion_trabajador')->nullable(),
            'telefono_trabajador' => fn (Blueprint $table) => $table->string('telefono_trabajador')->nullable(),
            'labor' => fn (Blueprint $table) => $table->string('labor')->nullable(),
            'comentarios' => fn (Blueprint $table) => $table->text('comentarios')->nullable(),
            'firma_implicado' => fn (Blueprint $table) => $table->string('firma_implicado')->nullable(),
            'firma_responsable' => fn (Blueprint $table) => $table->string('firma_responsable')->nullable(),
            'responsable_cargo' => fn (Blueprint $table) => $table->string('responsable_cargo')->nullable(),
            'respuestas' => fn (Blueprint $table) => $table->json('respuestas')->nullable(),
            'testigos' => fn (Blueprint $table) => $table->json('testigos')->nullable(),
            'preguntas_snapshot' => fn (Blueprint $table) => $table->json('preguntas_snapshot')->nullable(),
            'datos_acta' => fn (Blueprint $table) => $table->json('datos_acta')->nullable(),
            'version' => fn (Blueprint $table) => $table->unsignedInteger('version')->default(1),
            'estado' => fn (Blueprint $table) => $table->string('estado', 30)->default('borrador'),
            'fecha_finalizacion' => fn (Blueprint $table) => $table->dateTime('fecha_finalizacion')->nullable(),
            'documento_disciplinario_id' => fn (Blueprint $table) => $table->unsignedBigInteger('documento_disciplinario_id')->nullable(),
        ];

        foreach ($columns as $column => $definition) {
            if (Schema::hasColumn('descargos', $column)) {
                continue;
            }

            Schema::table('descargos', function (Blueprint $table) use ($definition) {
                $definition($table);
            });
        }
    }

    public function down(): void
    {
    }
};
