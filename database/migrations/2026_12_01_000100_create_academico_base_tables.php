<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('escuelas_profesionales', function (Blueprint $table) {
            $table->id();
            $table->string('facultad', 120);
            $table->string('nombre', 120)->unique();
            $table->string('codigo_escuela', 20)->unique();
            $table->timestamps();
        });

        Schema::create('estudiantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->char('codigo_estudiante', 6)->unique();
            $table->foreignId('escuela_id')->constrained('escuelas_profesionales');
            $table->string('semestre_actual', 10)->nullable();
            $table->boolean('en_cuarta_matricula')->default(false);
            $table->timestamps();
        });

        Schema::create('tutores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('escuela_id')->nullable()->constrained('escuelas_profesionales');
            $table->string('tipo_especialista', 20);
            $table->unsignedSmallInteger('capacidad_maxima')->default(15);
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->index(['tipo_especialista', 'activo']);
        });

        Schema::create('horarios_tutores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_id')->constrained('tutores')->cascadeOnDelete();
            $table->unsignedSmallInteger('dia_semana'); // 1=Lun..6=Sab
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->index(['tutor_id', 'dia_semana', 'activo']);
        });

        Schema::create('configuraciones_sistema', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 80)->unique();
            $table->string('valor', 255);
            $table->string('descripcion', 255)->nullable();
            $table->foreignId('actualizado_por_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuraciones_sistema');
        Schema::dropIfExists('horarios_tutores');
        Schema::dropIfExists('tutores');
        Schema::dropIfExists('estudiantes');
        Schema::dropIfExists('escuelas_profesionales');
    }
};
