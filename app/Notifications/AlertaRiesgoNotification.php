<?php

namespace App\Notifications;

use App\Models\EvaluacionRiesgo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AlertaRiesgoNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public EvaluacionRiesgo $evaluacion,
        public string $destinatario = 'estudiante'
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $nivel = strtoupper($this->evaluacion->nivel_riesgo?->value ?? (string) $this->evaluacion->nivel_riesgo);
        $ruta = $this->destinatario === 'tutor' ? '/tutor/dashboard' : '/estudiante/dashboard';

        return (new MailMessage)
            ->subject("Alerta de riesgo académico ({$nivel}) - Tutoría UNAP")
            ->line("Se detectó un nivel de riesgo {$nivel} en el semestre {$this->evaluacion->semestre}.")
            ->line(sprintf(
                'Promedio: %.2f | Asistencia: %.1f%%',
                (float) $this->evaluacion->promedio_nota,
                (float) $this->evaluacion->porcentaje_asistencia
            ))
            ->action('Ver seguimiento', rtrim(config('app.url'), '/').$ruta)
            ->line('Este aviso busca facilitar el acompañamiento académico y socioemocional oportuno.');
    }
}
