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
        if (Schema::hasColumn('otrosis', 'activo')) {
            return;
        }

        Schema::table('otrosis', function (Blueprint $table) {
            $table->boolean('activo')->default(true)->after('numero_prorrogas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('otrosis', function (Blueprint $table) {
            $table->dropColumn('activo');
        });
    }
};
