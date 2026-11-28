<?php

namespace App\Events;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class TaskStatusChanged
{
    use Dispatchable, SerializesModels;

    /** Momento exacto del cambio (no el momento en que la cola lo procesa). */
    public Carbon $changedAt;

    /**
     * Crea el evento con toda la información del cambio.
     *
     * @param Task       $task       La tarea que cambió
     * @param TaskStatus $oldStatus  Estado anterior
     * @param TaskStatus $newStatus  Estado nuevo
     * @param User|null  $changedBy  Quién hizo el cambio (null si fue el sistema)
     */
    public function __construct(
        public Task $task,
        public TaskStatus $oldStatus,
        public TaskStatus $newStatus,
        public ?User $changedBy = null,
    ) {
        $this->changedAt = now();
    }
}