<?php

namespace App\Http\Resources;

use App\Enums\TaskStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskResource extends JsonResource
{
    /**
     * Convierte una tarea en el JSON que verá el frontend.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,

            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'priority' => $this->priority->value,
            'priority_label' => $this->priority->label(),

            'due_date' => $this->due_date?->toDateString(),        // '2026-12-05'
            'completed_at' => $this->completed_at?->toIso8601String(),

            // Vencida = la fecha límite es ANTERIOR a hoy (si vence hoy, aún no está vencida)
            'is_overdue' => $this->due_date !== null
                && $this->due_date->lt(today())
                && $this->status !== TaskStatus::Completada,

            'project' => ProjectResource::make($this->whenLoaded('project')),

            // assigned_to puede ser null: devolvemos null en vez de romper
            'assignee' => $this->whenLoaded('assignee', fn () => $this->assignee
                ? UserResource::make($this->assignee)
                : null),

            'comments_count' => $this->whenCounted('comments'),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}