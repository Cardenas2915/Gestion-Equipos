<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    /**
     * Convierte un proyecto en el JSON que verá el frontend.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),

            // Solo se incluye si se cargó la relación con ->with('owner')
            'owner' => new UserResource($this->whenLoaded('owner')),

            // Solo se incluye si se contó con ->withCount('tasks')
            'tasks_count' => $this->whenCounted('tasks'),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}