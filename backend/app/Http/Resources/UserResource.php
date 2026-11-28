<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Convierte un usuario en el JSON que verá el frontend.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,          // 'admin' | 'member'  (para lógica)
            'role_label' => $this->role->label(),  // 'Administrador'     (para mostrar)
            'avatar' => $this->avatar,
        ];
    }
}