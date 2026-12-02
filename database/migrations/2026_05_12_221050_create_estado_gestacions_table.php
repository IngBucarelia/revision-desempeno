<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('estados_gestacion', function (Blueprint $table) {
        $table->id();
        $table->string('cedula');
        $table->string('nombre_trabajadora');
        $table->date('fecha_reporte');
        $table->integer('semanas_gestacion')->default(0);
        $table->date('fecha_probable_parto');
        $table->string('eps');
        $table->text('restricciones_medicas')->nullable();
        $table->enum('estado_proceso', ['Activo', 'Licencia', 'Finalizado'])->default('Activo');
        $table->string('pdf_certificado')->nullable(); // Para subir el soporte médico
        $table->boolean('activo')->default(true); // Para inhabilitar en lugar de borrar
        $table->foreignId('usuario_id')->constrained('users'); // Quién registró
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('estado_gestacions');
    }
};
