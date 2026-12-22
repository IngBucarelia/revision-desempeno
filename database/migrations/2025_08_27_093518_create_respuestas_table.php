<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('respuestas')) {
            return;
        }

        Schema::create('respuestas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuestionario_id')
                ->nullable()
                ->constrained('cuestionarios')
                ->nullOnDelete();
            $table->foreignId('pregunta_id')
                ->constrained('preguntas')
                ->cascadeOnDelete();
            $table->foreignId('falta_disciplinaria_id')
                ->constrained('faltas_disciplinarias')
                ->cascadeOnDelete();
            $table->text('respuesta');
            $table->timestamps();
        });
    }

    public function down(): void
    {
    }
};
