<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $addFechaTerminacion = ! Schema::hasColumn('empleados', 'fecha_terminacion');
        $addFechaTerminacionManual = ! Schema::hasColumn('empleados', 'fecha_terminacion_manual');

        if (! $addFechaTerminacion && ! $addFechaTerminacionManual) {
            return;
        }

        Schema::table('empleados', function (Blueprint $table) use ($addFechaTerminacion, $addFechaTerminacionManual) {
            if ($addFechaTerminacion) {
                $table->date('fecha_terminacion')->nullable();
            }

            if ($addFechaTerminacionManual) {
                $table->date('fecha_terminacion_manual')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('empleados', 'fecha_terminacion_manual')) {
            return;
        }

        Schema::table('empleados', function (Blueprint $table) {
            $table->dropColumn('fecha_terminacion_manual');
        });
    }
};
