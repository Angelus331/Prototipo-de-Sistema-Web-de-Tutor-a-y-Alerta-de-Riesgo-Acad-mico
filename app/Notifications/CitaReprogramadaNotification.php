<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

class CitaReprogramadaNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $tipo,
        public string $fechaAnterior,
        public string $horaAnterior,
        public string $fechaNueva,
        public string $horaNueva,
    ) {}

    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        $tipo = $this->tipo === 'psicologica' ? 'psicológica' : 'académica';
        $fechaAnterior = Carbon::parse($this->fechaAnterior)->format('d/m/Y');
        $fechaNueva = Carbon::parse($this->fechaNueva)->format('d/m/Y');

        return (new MailMessage)
            ->subject('Cita reprogramada - Tutoría UNAP')
            ->line("La cita {$tipo} fue reprogramada.")
            ->line("Fecha anterior: {$fechaAnterior}, {$this->horaAnterior}.")
            ->line("Nueva fecha: {$fechaNueva}, {$this->horaNueva}.")
            ->line('Si no reconoces este cambio, comunícate con Bienestar Universitario.');
    }
}
