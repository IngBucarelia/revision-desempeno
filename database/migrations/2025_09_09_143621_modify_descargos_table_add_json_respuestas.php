<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('descargos', function (Blueprint $table) {
            // 1. Primero agregar el nuevo campo JSON
            $table->json('respuestas')->nullable()->after('firma_responsable');
        });

        // 2. Migrar datos existentes (opcional)
        // Esto puede hacerse en un job separado si hay muchos datos
        
        // 3. Eliminar las columnas viejas (en una transacción para seguridad)
        Schema::table('descargos', function (Blueprint $table) {
            for ($i = 1; $i <= 19; $i++) {
                if (Schema::hasColumn('descargos', 'respuesta_' . $i)) {
                    $table->dropColumn('respuesta_' . $i);
                }
            }
        });
    }

    public function down()
    {
        Schema::table('descargos', function (Blueprint $table) {
            // 1. Recrear las columnas viejas en el rollback
            for ($i = 1; $i <= 19; $i++) {
                $table->text('respuesta_' . $i)->nullable()->after('firma_responsable');
            }
            
            // 2. Eliminar el campo JSON
            $table->dropColumn('respuestas');
        });
    }
};