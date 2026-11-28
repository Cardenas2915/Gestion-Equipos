<?php

namespace App\Http\Requests\Task;

use App\Enums\TaskPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    /**
     * Admin: cualquier tarea. Member: solo las asignadas a él (Policy: update).
     * $this->route('task') es la tarea que viene en la URL /api/tasks/{task}.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('task'));
    }

    /**
     * Reglas para editar. Todo es "sometimes": se envía solo lo que cambia.
     * Un member NO puede reasignar la tarea ni moverla de proyecto.
     */
    public function rules(): array
    {
        $isMember = ! $this->user()->isAdmin();

        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
            'priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'due_date' => ['sometimes', 'nullable', 'date'],
            'project_id' => [
                Rule::prohibitedIf($isMember),
                'sometimes',
                'integer',
                Rule::exists('projects', 'id')->where('status', 'activo'),
            ],
            'assigned_to' => [
                Rule::prohibitedIf($isMember),
                'sometimes',
                'nullable',
                'integer',
                'exists:users,id',
            ],
            'status' => ['prohibited'],
            'completed_at' => ['prohibited'],
        ];
    }

    /**
     * Mensajes de error en español.
     */
    public function messages(): array
    {
        return [
            'title.required' => 'El título no puede quedar vacío.',
            'title.max' => 'El título no puede superar los 255 caracteres.',
            'description.required' => 'La descripción no puede quedar vacía.',
            'description.max' => 'La descripción no puede superar los 5000 caracteres.',
            'priority.enum' => 'La prioridad debe ser: baja, media, alta o critica.',
            'due_date.date' => 'La fecha límite no es una fecha válida.',
            'project_id.prohibited' => 'Solo un administrador puede mover la tarea a otro proyecto.',
            'project_id.integer' => 'El proyecto debe ser un id numérico.',
            'project_id.exists' => 'El proyecto no existe o está archivado.',
            'assigned_to.prohibited' => 'Solo un administrador puede reasignar la tarea.',
            'assigned_to.integer' => 'El usuario asignado debe ser un id numérico.',
            'assigned_to.exists' => 'El usuario asignado no existe.',
            'status.prohibited' => 'Para cambiar el estado usa el endpoint PATCH /api/tasks/{id}/status.',
            'completed_at.prohibited' => 'La fecha de completado la asigna el sistema.',
        ];
    }
}