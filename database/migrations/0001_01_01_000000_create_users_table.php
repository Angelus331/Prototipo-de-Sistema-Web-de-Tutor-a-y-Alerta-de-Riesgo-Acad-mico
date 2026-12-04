<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_institucional', 12)->nullable()->unique();
            $table->string('nombres', 100);
            $table->string('apellidos', 100);
            $table->string('email', 150)->unique();
            $table->string('password')->nullable();
            $table->string('rol', 20);
            $table->string('estado_cuenta', 30)->default('pendiente_activacion');
            $table->boolean('mfa_habilitado')->default(true);
            $table->string('otp_codigo_hash')->nullable();
            $table->timestamp('otp_expira_en')->nullable();
            $table->unsignedSmallInteger('otp_intentos')->default(0);
            $table->string('activation_token_hash')->nullable();
            $table->timestamp('activation_token_expira_en')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('ultimo_acceso_at')->nullable();
            $table->boolean('activo')->default(true);
            $table->rememberToken();
            $table->timestamps();

            $table->index(['rol', 'activo']);
            $table->index('estado_cuenta');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
