<?php

namespace App\Http\Resources;

use App\Enums\TaskStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityLogResource extends JsonResource
{
    /**
     * Forma de un registro del historial en la respuesta JSON.
     * Incluye los estados con su texto en español para mostrarlos directamente.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => $this->action,

            // old_status es null cuando la tarea se creó (no había estado anterior)
            'old_status' => $this->old_status,
            'old_status_label' => $this->old_status
                ? TaskStatus::tryFrom($this->old_status)?->label()
                : null,
            'new_status' => $this->new_status,
            'new_status_label' => TaskStatus::tryFrom($this->new_status)?->label(),

            // Quién hizo el cambio (null si lo hizo el sistema)
            'user' => $this->whenLoaded('user', fn () => $this->user
                ? UserResource::make($this->user)
                : null),

            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}