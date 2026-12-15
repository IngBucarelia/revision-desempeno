<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('llamados_atencion', 'pdf_recibido')) {
            Schema::table('llamados_atencion', function (Blueprint $table) {
                $table->string('pdf_recibido')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('llamados_atencion', 'pdf_recibido')) {
            Schema::table('llamados_atencion', function (Blueprint $table) {
                $table->dropColumn('pdf_recibido');
            });
        }
    }
};
