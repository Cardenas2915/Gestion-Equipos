<?php

namespace App\Listeners;

use App\Events\TaskStatusChanged;
use App\Models\ActivityLog;
use App\Notifications\TaskStatusChangedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class RecordTaskStatusChange implements ShouldQueue
{
    use InteractsWithQueue;

    /** Si falla, se reintenta hasta 3 veces. */
    public int $tries = 3;

    /** Segundos de espera entre reintentos. */
    public int $backoff = 10;

    /**
     * Se ejecuta en la cola cuando ocurre TaskStatusChanged.
     * 1) Guarda el cambio en activity_logs.
     * 2) Notifica al asignado y al dueño del proyecto.
     */
    public function handle(TaskStatusChanged $event): void
    {
        $task = $event->task->loadMissing(['project.owner', 'assignee']);

        // ── 1. Registro de actividad ──
        ActivityLog::create([
            'task_id' => $task->id,
            'user_id' => $event->changedBy?->id,
            'action' => 'status_changed',
            'old_status' => $event->oldStatus->value,
            'new_status' => $event->newStatus->value,
            'created_at' => $event->changedAt,
        ]);

        Log::info('Cambio de estado de tarea registrado', [
            'task_id' => $task->id,
            'from' => $event->oldStatus->value,
            'to' => $event->newStatus->value,
            'by' => $event->changedBy?->id,
        ]);

        // ── 2. Notificación ──
        // Destinatarios: asignado + dueño del proyecto, sin repetir,
        // y sin notificar a quien hizo el cambio (ya lo sabe).
        $recipients = collect([$task->assignee, $task->project->owner])
            ->filter()
            ->unique('id')
            ->reject(fn ($user) => $user->id === $event->changedBy?->id);

        Notification::send(
            $recipients,
            new TaskStatusChangedNotification($task, $event->oldStatus, $event->newStatus, $event->changedBy)
        );
    }

    /**
     * Se ejecuta si el trabajo falla después de todos los reintentos.
     * Lo dejamos registrado para poder investigar.
     */
    public function failed(TaskStatusChanged $event, Throwable $exception): void
    {
        Log::error('No se pudo registrar el cambio de estado de la tarea', [
            'task_id' => $event->task->id,
            'error' => $exception->getMessage(),
        ]);
    }
}