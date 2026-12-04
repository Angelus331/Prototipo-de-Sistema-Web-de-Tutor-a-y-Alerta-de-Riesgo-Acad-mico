<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ActivarCuentaNotification;
use App\Notifications\OtpCodeNotification;
use Tests\TestCase;

class CorreoTest extends TestCase
{
    public function test_los_correos_salen_en_espanol(): void
    {
        $usuario = new User(['email' => 'ficticio@unap.edu.pe']);
        $correos = [
            new ActivarCuentaNotification('http://localhost/activar-cuenta?token=x', 24),
            new OtpCodeNotification('123456', 10),
        ];

        foreach ($correos as $correo) {
            $html = html_entity_decode((string) $correo->toMail($usuario)->render(), ENT_QUOTES);

            $this->assertStringContainsString('¡Hola!', $html);
            $this->assertStringContainsString('Saludos cordiales,', $html);
            $this->assertStringContainsString('Todos los derechos reservados.', $html);
            foreach (['Hello!', 'Regards', "having trouble", 'All rights reserved'] as $ingles) {
                $this->assertStringNotContainsString($ingles, $html);
            }
        }

        $activacion = html_entity_decode((string) $correos[0]->toMail($usuario)->render(), ENT_QUOTES);
        $this->assertStringContainsString('Si tienes problemas con el botón "Activar cuenta"', $activacion);
    }
}
