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
        if (Schema::hasColumn('novedades_contrato', 'activo')) {
            return;
        }

        Schema::table('novedades_contrato', function (Blueprint $table) {
            $table->boolean('activo')->default(true)->after('tipo_contrato');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('novedades_contrato', function (Blueprint $table) {
            $table->dropColumn('activo');
        });
    }
};
