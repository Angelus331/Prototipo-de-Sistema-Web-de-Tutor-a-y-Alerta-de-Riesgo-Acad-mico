<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cargas_masivas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subido_por_user_id')->constrained('users');
            $table->string('semestre', 10);
            $table->string('nombre_archivo', 180);
            $table->string('estado', 20)->default('pendiente');
            $table->unsignedInteger('total_filas')->default(0);
            $table->unsignedInteger('total_validos')->default(0);
            $table->unsignedInteger('total_rechazados')->default(0);
            $table->unsignedInteger('total_aprobados_omitidos')->default(0);
            $table->unsignedInteger('total_cuentas_creadas')->default(0);
            $table->jsonb('resumen_escuelas_json')->nullable();
            $table->jsonb('errores_json')->nullable();
            $table->timestamps();
            $table->index(['semestre', 'estado']);
        });

        Schema::create('evaluaciones_riesgo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('carga_id')->constrained('cargas_masivas')->cascadeOnDelete();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->cascadeOnDelete();
            $table->string('semestre', 10);
            $table->decimal('promedio_nota', 4, 2);
            $table->decimal('porcentaje_asistencia', 5, 2);
            $table->string('nivel_riesgo', 10);
            $table->jsonb('motivos_json')->nullable();
            $table->timestamp('alerta_enviada_at')->nullable();
            $table->timestamps();
            $table->index(['estudiante_id', 'semestre']);
            $table->index(['semestre', 'nivel_riesgo']);
        });

        Schema::create('asignaciones_tutoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained('tutores')->cascadeOnDelete();
            $table->string('semestre', 10);
            $table->string('origen', 20);
            $table->string('estado', 20)->default('activa');
            $table->string('motivo_reasignacion', 255)->nullable();
            $table->timestamp('asignado_en')->useCurrent();
            $table->timestamps();
            $table->index(['estudiante_id', 'semestre', 'estado']);
            $table->index(['tutor_id', 'estado']);
        });

        Schema::create('citas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained('tutores')->cascadeOnDelete();
            $table->string('tipo_cita', 20);
            $table->date('fecha');
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->string('estado', 20)->default('confirmada');
            $table->string('motivo_consulta', 300)->nullable();
            $table->string('motivo_cancelacion', 300)->nullable();
            $table->foreignId('cancelado_por_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['tutor_id', 'fecha', 'estado']);
            $table->index(['estudiante_id', 'fecha', 'estado']);
        });

        Schema::create('sesiones_tutoria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asignacion_id')->nullable()->constrained('asignaciones_tutoria')->nullOnDelete();
            $table->foreignId('cita_id')->nullable()->constrained('citas')->nullOnDelete();
            $table->foreignId('tutor_id')->constrained('tutores')->cascadeOnDelete();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->cascadeOnDelete();
            $table->string('tipo_atencion', 20);
            $table->date('fecha_sesion');
            $table->text('observaciones');
            $table->text('compromisos')->nullable();
            $table->boolean('es_confidencial')->default(false);
            $table->timestamps();
            $table->index(['estudiante_id', 'fecha_sesion']);
        });

        Schema::create('simulaciones_academicas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->cascadeOnDelete();
            $table->string('semestre', 10)->nullable();
            $table->string('nombre_curso', 120);
            $table->jsonb('unidades_json');
            $table->decimal('promedio_proyectado', 4, 2)->nullable();
            $table->decimal('nota_minima_restante', 4, 2)->nullable();
            $table->string('estado_proyeccion', 20);
            $table->timestamps();
        });

        Schema::create('notificaciones_sistema', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipo', 60);
            $table->string('titulo', 150);
            $table->text('mensaje');
            $table->jsonb('datos_json')->nullable();
            $table->timestamp('leida_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'leida_at']);
        });

        Schema::create('auditoria_eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('accion', 80);
            $table->string('entidad', 60);
            $table->unsignedBigInteger('entidad_id')->nullable();
            $table->string('ip_origen', 45)->nullable();
            $table->jsonb('detalle_json')->nullable();
            $table->timestamps();
            $table->index(['entidad', 'entidad_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria_eventos');
        Schema::dropIfExists('notificaciones_sistema');
        Schema::dropIfExists('simulaciones_academicas');
        Schema::dropIfExists('sesiones_tutoria');
        Schema::dropIfExists('citas');
        Schema::dropIfExists('asignaciones_tutoria');
        Schema::dropIfExists('evaluaciones_riesgo');
        Schema::dropIfExists('cargas_masivas');
    }
};
