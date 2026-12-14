<?php

namespace App\Notifications;

use App\Models\Cita;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CitaConfirmadaNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Cita $cita,
        public string $evento = 'creada'
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $titulo = match ($this->evento) {
            'reprogramada' => 'Cita reprogramada',
            'cancelada' => 'Cita cancelada',
            default => 'Cita confirmada',
        };

        $fecha = $this->cita->fecha?->toDateString() ?? (string) $this->cita->fecha;

        return (new MailMessage)
            ->subject("{$titulo} - Tutoría UNAP")
            ->line("{$titulo} para el {$fecha} de ".substr($this->cita->hora_inicio, 0, 5).' a '.substr($this->cita->hora_fin, 0, 5).'.')
            ->action('Consultar citas', rtrim(config('app.url'), '/').'/login')
            ->line('Puedes revisar el estado actualizado desde tu panel de Tutoría UNAP.');
    }
}
