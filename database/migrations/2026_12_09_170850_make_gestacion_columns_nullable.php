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
        Schema::table('estados_gestacion', function (Blueprint $table) {
            $table->string('nombre_trabajadora')->nullable()->change();
            $table->date('fecha_reporte')->nullable()->change();
            $table->date('fecha_probable_parto')->nullable()->change();
            $table->string('eps')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('estados_gestacion', function (Blueprint $table) {
            $table->string('nombre_trabajadora')->nullable(false)->change();
            $table->date('fecha_reporte')->nullable(false)->change();
            $table->date('fecha_probable_parto')->nullable(false)->change();
            $table->string('eps')->nullable(false)->change();
        });
    }
};
