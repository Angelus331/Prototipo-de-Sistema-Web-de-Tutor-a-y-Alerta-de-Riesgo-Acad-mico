<?php

namespace Tests\Feature;

use App\Enums\EstadoCuenta;
use App\Enums\RolUsuario;
use App\Enums\TipoEspecialista;
use App\Models\User;
use App\Notifications\OtpCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreaDatosTutoria;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    use CreaDatosTutoria, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function iniciarSesion(User $user, string $password = 'password')
    {
        return $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => $password]);
    }

    public function test_la_pagina_de_login_se_renderiza(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Portal Institucional de Tutoría UNAP')
            ->assertSee('Iniciar sesión');
    }

    private function prepararOtp(User $user): array
    {
        $user->forceFill(['otp_codigo_hash' => Hash::make('123456'), 'otp_expira_en' => now()->addMinutes(10)])->save();
        Cache::put('otp:temporal', $user->id, now()->addMinutes(10));

        return ['token_temporal' => 'temporal', 'codigo_otp' => '123456'];
    }

    public function test_el_login_informa_que_la_cuenta_esta_pendiente(): void
    {
        $user = $this->usuario(RolUsuario::ESTUDIANTE, [
            'password' => null,
            'estado_cuenta' => EstadoCuenta::PENDIENTE_ACTIVACION,
        ]);

        $this->iniciarSesion($user, 'cualquiera')
            ->assertForbidden()
            ->assertJsonPath('mensaje', 'Cuenta pendiente de activación.')
            ->assertJsonPath('data.estado_cuenta', 'pendiente_activacion');

        Notification::assertNothingSent();
    }

    public function test_una_cuenta_pendiente_dada_de_baja_no_se_informa_como_pendiente(): void
    {
        $user = $this->usuario(RolUsuario::ESTUDIANTE, [
            'password' => null,
            'estado_cuenta' => EstadoCuenta::PENDIENTE_ACTIVACION,
            'activo' => false,
        ]);

        $this->iniciarSesion($user)->assertUnprocessable()->assertJsonMissingPath('data.estado_cuenta');
    }

    public function test_el_login_normaliza_el_correo_a_minusculas(): void
    {
        $this->usuario(RolUsuario::ESTUDIANTE, ['email' => 'Tutor.Mayus@unap.edu.pe']);

        $this->postJson('/api/auth/login', [
            'email' => 'tutor.mayus@unap.edu.pe',
            'password' => 'password',
        ])->assertOk()->assertJsonPath('data.requiere_mfa', true);
    }

    public function test_un_usuario_sin_mfa_inicia_sesion_directamente_sin_otp(): void
    {
        $user = $this->usuario(RolUsuario::ESTUDIANTE, ['mfa_habilitado' => false]);

        $this->iniciarSesion($user)
            ->assertOk()
            ->assertJsonMissingPath('data.requiere_mfa')
            ->assertJsonStructure([
                'data' => ['access_token', 'token_type', 'usuario', 'ruta_inicio'],
            ]);

        Notification::assertNothingSent();
        $this->assertNotNull($user->fresh()->ultimo_acceso_at);
    }

    public function test_credenciales_invalidas_no_marcan_cuenta_pendiente(): void
    {
        $this->iniciarSesion($this->usuario(RolUsuario::ESTUDIANTE), 'incorrecta')
            ->assertUnprocessable()
            ->assertJsonPath('errores.email.0', 'Credenciales inválidas.');
    }

    public function test_una_cuenta_inactiva_o_bloqueada_no_puede_iniciar_sesion(): void
    {
        foreach ([EstadoCuenta::INACTIVA, EstadoCuenta::BLOQUEADA] as $estado) {
            $user = $this->usuario(RolUsuario::ESTUDIANTE, ['estado_cuenta' => $estado, 'activo' => true]);

            $this->iniciarSesion($user)->assertForbidden()->assertJsonPath('mensaje', 'Cuenta no activa.');
        }

        Notification::assertNothingSent();
    }

    public function test_una_cuenta_activa_recibe_el_otp(): void
    {
        $user = $this->usuario(RolUsuario::ESTUDIANTE);

        $this->iniciarSesion($user)->assertOk()->assertJsonPath('data.requiere_mfa', true);

        Notification::assertSentTo($user, OtpCodeNotification::class);
    }

    public function test_no_se_verifica_el_otp_si_la_cuenta_se_inactivo(): void
    {
        $user = $this->usuario(RolUsuario::ESTUDIANTE, ['estado_cuenta' => EstadoCuenta::INACTIVA]);

        $this->postJson('/api/auth/verificar-otp', $this->prepararOtp($user))->assertForbidden();

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_verificar_otp_y_me_devuelven_el_tipo_de_especialista(): void
    {
        $user = $this->tutor(TipoEspecialista::PSICOLOGO)->user;

        $this->postJson('/api/auth/verificar-otp', $this->prepararOtp($user))
            ->assertOk()
            ->assertJsonPath('data.usuario.tipo_especialista', 'psicologo');

        Sanctum::actingAs($user);
        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.tipo_especialista', 'psicologo');
    }

    public function test_el_tipo_de_especialista_es_nulo_si_no_es_tutor(): void
    {
        Sanctum::actingAs($this->usuario(RolUsuario::BIENESTAR));

        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.tipo_especialista', null);
    }

    public function test_bloquea_el_login_tras_cinco_intentos_y_permite_reintentar_al_expirar(): void
    {
        $user = $this->usuario(RolUsuario::ESTUDIANTE);

        for ($i = 0; $i < 4; $i++) {
            $this->iniciarSesion($user, 'incorrecta')->assertUnprocessable();
        }

        $this->iniciarSesion($user, 'incorrecta')
            ->assertStatus(429)
            ->assertHeader('Retry-After');

        $user->refresh();
        $this->assertSame(5, (int) $user->intentos_fallidos);
        $this->assertNotNull($user->bloqueado_hasta);
        $this->assertDatabaseHas('auditoria_eventos', [
            'accion' => 'auth.login.bloqueado',
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('notificaciones_sistema', [
            'user_id' => $user->id,
            'tipo' => 'seguridad_login',
        ]);

        $this->iniciarSesion($user)->assertStatus(429);

        $this->travel(16)->minutes();

        $this->iniciarSesion($user)->assertOk();
        $user->refresh();
        $this->assertSame(0, (int) $user->intentos_fallidos);
        $this->assertNull($user->bloqueado_hasta);
        Notification::assertSentTo($user, OtpCodeNotification::class);
    }

    public function test_bloquea_el_otp_tras_cinco_codigos_invalidos(): void
    {
        $user = $this->usuario(RolUsuario::ESTUDIANTE);
        $payload = $this->prepararOtp($user);

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/auth/verificar-otp', [
                ...$payload,
                'codigo_otp' => '000000',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/auth/verificar-otp', [
            ...$payload,
            'codigo_otp' => '000000',
        ])->assertStatus(429)->assertHeader('Retry-After');

        $user->refresh();
        $this->assertSame(5, (int) $user->otp_intentos);
        $this->assertNotNull($user->otp_bloqueado_hasta);
        $this->assertDatabaseHas('auditoria_eventos', [
            'accion' => 'auth.otp.bloqueado',
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('notificaciones_sistema', [
            'user_id' => $user->id,
            'tipo' => 'seguridad_otp',
        ]);

        $this->postJson('/api/auth/verificar-otp', $payload)->assertStatus(429);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_el_limite_por_ip_frena_intentos_contra_correos_inexistentes(): void
    {
        $datos = ['email' => 'noexiste@unap.edu.pe', 'password' => 'incorrecta'];

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/login', $datos)->assertUnprocessable();
        }

        $this->postJson('/api/auth/login', $datos)
            ->assertStatus(429)
            ->assertJsonPath('mensaje', 'Demasiadas solicitudes. Intente nuevamente más tarde.');
    }
}
