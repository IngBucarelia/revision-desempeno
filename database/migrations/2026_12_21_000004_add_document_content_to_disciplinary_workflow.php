<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            Schema::hasTable('faltas_disciplinarias')
            && !Schema::hasColumn('faltas_disciplinarias', 'formulacion_cargos')
        ) {
            Schema::table('faltas_disciplinarias', function (Blueprint $table) {
                $table->json('formulacion_cargos')->nullable();
            });
        }

        if (
            Schema::hasTable('descargos')
            && !Schema::hasColumn('descargos', 'datos_acta')
        ) {
            Schema::table('descargos', function (Blueprint $table) {
                $table->json('datos_acta')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (
            Schema::hasTable('faltas_disciplinarias')
            && Schema::hasColumn('faltas_disciplinarias', 'formulacion_cargos')
        ) {
            Schema::table('faltas_disciplinarias', function (Blueprint $table) {
                $table->dropColumn('formulacion_cargos');
            });
        }

        if (
            Schema::hasTable('descargos')
            && Schema::hasColumn('descargos', 'datos_acta')
        ) {
            Schema::table('descargos', function (Blueprint $table) {
                $table->dropColumn('datos_acta');
            });
        }
    }
};
