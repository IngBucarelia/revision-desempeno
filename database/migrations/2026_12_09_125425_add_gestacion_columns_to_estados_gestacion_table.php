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
            if (! Schema::hasColumn('estados_gestacion', 'nombre_trabajador')) {
                $table->string('nombre_trabajador')->nullable()->after('cedula');
            }

            if (! Schema::hasColumn('estados_gestacion', 'fecha_documento')) {
                $table->date('fecha_documento')->nullable()->after('nombre_trabajador');
            }

            if (! Schema::hasColumn('estados_gestacion', 'caso')) {
                $table->string('caso')->nullable()->after('fecha_documento');
            }

            if (! Schema::hasColumn('estados_gestacion', 'nombre_esposa')) {
                $table->string('nombre_esposa')->nullable()->after('caso');
            }

            if (! Schema::hasColumn('estados_gestacion', 'fecha_nacimiento')) {
                $table->date('fecha_nacimiento')->nullable()->after('nombre_esposa');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('estados_gestacion', function (Blueprint $table) {
            $table->dropColumn([
                'nombre_trabajador',
                'fecha_documento',
                'caso',
                'nombre_esposa',
                'fecha_nacimiento',
            ]);
        });
    }
};
