<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('otrosis', 'revision_desempeno_id')) {
            return;
        }

        Schema::table('otrosis', function (Blueprint $table) {
            $table->foreignId('revision_desempeno_id')
                ->nullable()
                ->after('empleado_id')
                ->constrained('revision_desempenos')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('otrosis', 'revision_desempeno_id')) {
            return;
        }

        Schema::table('otrosis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('revision_desempeno_id');
        });
    }
};
