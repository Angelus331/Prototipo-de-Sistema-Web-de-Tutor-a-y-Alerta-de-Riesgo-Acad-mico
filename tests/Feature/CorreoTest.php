<?php

namespace Tests\Feature;

use App\Enums\NivelRiesgo;
use App\Models\Cita;
use App\Models\EvaluacionRiesgo;
use App\Models\User;
use App\Notifications\ActivarCuentaNotification;
use App\Notifications\AlertaRiesgoNotification;
use App\Notifications\CitaConfirmadaNotification;
use App\Notifications\OtpCodeNotification;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CorreoTest extends TestCase
{
    public function test_los_correos_salen_en_espanol(): void
    {
        $usuario = new User(['email' => 'ficticio@unap.edu.pe']);
        $evaluacion = new EvaluacionRiesgo([
            'semestre' => '2026-II',
            'promedio_nota' => 9.5,
            'porcentaje_asistencia' => 78.0,
            'nivel_riesgo' => NivelRiesgo::MEDIO,
        ]);
        $cita = new Cita([
            'fecha' => Carbon::parse('2026-12-15'),
            'hora_inicio' => '09:00:00',
            'hora_fin' => '09:30:00',
        ]);

        $correos = [
            new ActivarCuentaNotification('http://localhost/activar-cuenta?token=x', 24),
            new OtpCodeNotification('123456', 10),
            new AlertaRiesgoNotification($evaluacion, 'estudiante'),
            new CitaConfirmadaNotification($cita, 'creada'),
        ];

        foreach ($correos as $correo) {
            $html = html_entity_decode((string) $correo->toMail($usuario)->render(), ENT_QUOTES);

            $this->assertStringContainsString('¡Hola!', $html);
            $this->assertStringContainsString('Saludos cordiales,', $html);
            $this->assertStringContainsString('Todos los derechos reservados.', $html);
            foreach (['Hello!', 'Regards', 'having trouble', 'All rights reserved'] as $ingles) {
                $this->assertStringNotContainsString($ingles, $html);
            }
        }

        $activacion = html_entity_decode((string) $correos[0]->toMail($usuario)->render(), ENT_QUOTES);
        $this->assertStringContainsString('Si tienes problemas con el botón "Activar cuenta"', $activacion);
    }
}
