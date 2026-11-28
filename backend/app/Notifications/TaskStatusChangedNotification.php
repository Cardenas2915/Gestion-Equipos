<?php

namespace App\Notifications;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskStatusChangedNotification extends Notification
{
    /**
     * Recibe los datos del cambio para armar el mensaje.
     */
    public function __construct(
        public Task $task,
        public TaskStatus $oldStatus,
        public TaskStatus $newStatus,
        public ?User $changedBy = null,
    ) {}

    /**
     * Por qué canales se envía. Usamos 'mail'
     * (con MAIL_MAILER=log el correo se escribe en storage/logs/laravel.log).
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Arma el contenido del correo en español.
     * $notifiable es el usuario que recibe la notificación.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Tarea actualizada: {$this->task->title}")
            ->greeting("Hola, {$notifiable->name}")
            ->line("La tarea \"{$this->task->title}\" del proyecto \"{$this->task->project->name}\" cambió de estado.")
            ->line("**{$this->oldStatus->label()}** → **{$this->newStatus->label()}**")
            ->line('Cambiado por: '.($this->changedBy?->name ?? 'Sistema'))
            ->salutation('Equipo de Gestión de Equipos');
    }
}