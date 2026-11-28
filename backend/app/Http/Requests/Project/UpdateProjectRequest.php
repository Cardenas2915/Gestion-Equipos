<?php

namespace App\Http\Requests\Project;

use App\Enums\ProjectStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectRequest extends FormRequest
{
    /**
     * Solo los administradores pueden editar proyectos.
     */
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    /**
     * Reglas para actualizar. Todo lleva "sometimes":
     * se puede enviar solo lo que cambia (ej: solo el estado para archivar).
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'status' => ['sometimes', Rule::enum(ProjectStatus::class)],
            'owner_id' => ['sometimes', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * Mensajes de error en español.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del proyecto no puede quedar vacío.',
            'name.string' => 'El nombre debe ser un texto.',
            'name.max' => 'El nombre no puede superar los 255 caracteres.',
            'description.string' => 'La descripción debe ser un texto.',
            'description.max' => 'La descripción no puede superar los 5000 caracteres.',
            'status.enum' => 'El estado debe ser "activo" o "archivado".',
            'owner_id.integer' => 'El dueño debe ser un id de usuario válido.',
            'owner_id.exists' => 'El usuario indicado como dueño no existe.',
        ];
    }
}