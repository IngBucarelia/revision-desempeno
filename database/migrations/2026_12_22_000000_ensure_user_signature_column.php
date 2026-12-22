<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'firma')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('firma')->nullable();
            });
        }
    }

    public function down(): void
    {
    }
};
