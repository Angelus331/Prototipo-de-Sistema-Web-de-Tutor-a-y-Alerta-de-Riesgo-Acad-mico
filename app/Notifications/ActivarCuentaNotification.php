<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ActivarCuentaNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $url, public int $hours) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Activa tu cuenta - Tutoría UNAP')
            ->line('Se ha creado una cuenta para ti en el Sistema de Tutoría UNAP.')
            ->action('Activar cuenta', $this->url)
            ->line('El enlace expira en '.$this->hours.' horas.');
    }
}
