<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesiones_tutoria', function (Blueprint $table) {
            $table->string('resultado', 20)->default('asistio');
        });
    }

    public function down(): void
    {
        Schema::table('sesiones_tutoria', function (Blueprint $table) {
            $table->dropColumn('resultado');
        });
    }
};
