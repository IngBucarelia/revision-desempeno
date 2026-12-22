<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('descargos')) {
            return;
        }

        Schema::create('descargos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('falta_disciplinaria_id')
                ->unique()
                ->constrained('faltas_disciplinarias')
                ->cascadeOnDelete();
            $table->string('direccion_trabajador')->nullable();
            $table->string('telefono_trabajador')->nullable();
            $table->string('labor')->nullable();
            $table->text('comentarios')->nullable();
            $table->string('firma_implicado')->nullable();
            $table->string('firma_responsable')->nullable();
            $table->string('responsable_cargo')->nullable();

            for ($index = 1; $index <= 19; $index++) {
                $table->text("respuesta_{$index}")->nullable();
            }

            $table->timestamps();
        });
    }

    public function down(): void
    {
    }
};
