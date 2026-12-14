<?php

namespace Tests\Feature;

use App\Enums\RolUsuario;
use App\Models\AuditoriaEvento;
use App\Models\SesionTutoria;
use App\Services\AuditService;
use App\Support\SensitiveDataRedactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Concerns\CreaDatosTutoria;
use Tests\TestCase;

class ProteccionDatosTest extends TestCase
{
    use CreaDatosTutoria, RefreshDatabase;

    public function test_observaciones_y_compromisos_se_cifran_en_la_base_de_datos(): void
    {
        $estudiante = $this->estudiante();
        $tutor = $this->tutor();
        $observaciones = 'Contenido clínico ficticio que no debe quedar en texto plano.';
        $compromisos = 'Compromiso confidencial ficticio.';

        $sesion = SesionTutoria::create([
            'tutor_id' => $tutor->id,
            'estudiante_id' => $estudiante->id,
            'tipo_atencion' => 'academica',
            'fecha_sesion' => now()->toDateString(),
            'observaciones' => $observaciones,
            'compromisos' => $compromisos,
            'es_confidencial' => true,
        ]);

        $fila = DB::table('sesiones_tutoria')->where('id', $sesion->id)->first();

        $this->assertNotSame($observaciones, $fila->observaciones);
        $this->assertNotSame($compromisos, $fila->compromisos);
        $this->assertSame($observaciones, $sesion->fresh()->observaciones);
        $this->assertSame($compromisos, $sesion->fresh()->compromisos);
    }

    public function test_la_auditoria_redacta_credenciales_tokens_y_correos(): void
    {
        $user = $this->usuario(RolUsuario::ESTUDIANTE);
        $request = Request::create('/api/auditoria', 'POST');
        $request->server->set('REMOTE_ADDR', '127.0.0.1');

        app(AuditService::class)->log($user->id, 'prueba.seguridad', 'users', $user->id, [
            'password' => 'Secreto123',
            'token_temporal' => 'token-visible',
            'email' => $user->email,
            'detalle' => 'Sin datos sensibles.',
        ], $request);

        $evento = AuditoriaEvento::latest('id')->first();

        $this->assertSame('[REDACTADO]', $evento->detalle_json['password']);
        $this->assertSame('[REDACTADO]', $evento->detalle_json['token_temporal']);
        $this->assertNotSame($user->email, $evento->detalle_json['email']);
        $this->assertStringContainsString('***@unap.edu.pe', $evento->detalle_json['email']);
        $this->assertSame('127.0.0.1', $evento->ip_origen);
    }

    public function test_el_redactor_limpia_tokens_y_correos_en_cadenas_de_log(): void
    {
        $redactor = app(SensitiveDataRedactor::class);
        $resultado = $redactor->redact([
            'mensaje' => 'Authorization: Bearer abc.def.ghi y correo ana@unap.edu.pe',
            'password' => 'Secreto123',
            'nested' => ['otp' => '123456'],
        ]);

        $this->assertStringNotContainsString('abc.def.ghi', $resultado['mensaje']);
        $this->assertStringNotContainsString('ana@unap.edu.pe', $resultado['mensaje']);
        $this->assertSame('[REDACTADO]', $resultado['password']);
        $this->assertSame('[REDACTADO]', $resultado['nested']['otp']);
    }

    public function test_el_comando_rota_activaciones_otp_y_tokens_de_acceso(): void
    {
        $user = $this->usuario(RolUsuario::ESTUDIANTE);
        $user->forceFill([
            'activation_token_hash' => hash('sha256', Str::random(64)),
            'activation_token_expira_en' => now()->addHour(),
            'otp_codigo_hash' => Hash::make('123456'),
            'otp_expira_en' => now()->addMinutes(10),
            'otp_bloqueado_hasta' => now()->addMinutes(10),
        ])->save();
        $user->createToken('api');

        $this->artisan('security:rotate-tokens')->assertSuccessful();

        $user->refresh();
        $this->assertNull($user->activation_token_hash);
        $this->assertNull($user->activation_token_expira_en);
        $this->assertNull($user->otp_codigo_hash);
        $this->assertNull($user->otp_expira_en);
        $this->assertNull($user->otp_bloqueado_hasta);
        $this->assertSame(0, $user->tokens()->count());
    }
}
