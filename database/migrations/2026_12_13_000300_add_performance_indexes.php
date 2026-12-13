<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluaciones_riesgo', function (Blueprint $table) {
            $table->index(['carga_id', 'nivel_riesgo']);
        });

        Schema::table('sesiones_tutoria', function (Blueprint $table) {
            $table->index(['tutor_id', 'fecha_sesion']);
        });

        Schema::table('auditoria_eventos', function (Blueprint $table) {
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('auditoria_eventos', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
        });

        Schema::table('sesiones_tutoria', function (Blueprint $table) {
            $table->dropIndex(['tutor_id', 'fecha_sesion']);
        });

        Schema::table('evaluaciones_riesgo', function (Blueprint $table) {
            $table->dropIndex(['carga_id', 'nivel_riesgo']);
        });
    }
};
