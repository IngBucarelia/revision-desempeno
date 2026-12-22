<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('documentos_disciplinarios')) {
            return;
        }

        Schema::create('documentos_disciplinarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('falta_disciplinaria_id')
                ->constrained('faltas_disciplinarias')
                ->cascadeOnDelete();
            $table->foreignId('usuario_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('tipo', 50);
            $table->unsignedInteger('version')->default(1);
            $table->string('estado', 30)->default('borrador');
            $table->string('ruta', 500);
            $table->string('nombre_original')->nullable();
            $table->boolean('vigente')->default(true);
            $table->dateTime('fecha_generacion')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(
                ['falta_disciplinaria_id', 'tipo', 'version'],
                'documentos_disciplina_unica'
            );
            $table->index(
                ['falta_disciplinaria_id', 'tipo', 'vigente'],
                'documentos_disciplina_busqueda'
            );
        });
    }

    public function down(): void
    {
    }
};
