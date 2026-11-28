<?php

namespace App\Http\Requests\Task;

use App\Enums\TaskPriority;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    /**
     * Solo el admin puede crear y asignar tareas (Policy: create).
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Task::class);
    }

    /**
     * Reglas para crear una tarea.
     * El estado NO se envía: toda tarea nace "pendiente".
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'priority' => ['sometimes', Rule::enum(TaskPriority::class)],
            'project_id' => [
                'required',
                'integer',
                // El proyecto debe existir Y estar activo
                Rule::exists('projects', 'id')->where('status', 'activo'),
            ],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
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
            'title.required' => 'El título es obligatorio.',
            'title.max' => 'El título no puede superar los 255 caracteres.',
            'description.required' => 'La descripción es obligatoria.',
            'description.max' => 'La descripción no puede superar los 5000 caracteres.',
            'priority.enum' => 'La prioridad debe ser: baja, media, alta o critica.',
            'project_id.required' => 'Debes indicar el proyecto de la tarea.',
            'project_id.integer' => 'El proyecto debe ser un id numérico.',
            'project_id.exists' => 'El proyecto no existe o está archivado.',
            'assigned_to.integer' => 'El usuario asignado debe ser un id numérico.',
            'assigned_to.exists' => 'El usuario asignado no existe.',
            'due_date.date' => 'La fecha límite no es una fecha válida.',
            'due_date.after_or_equal' => 'La fecha límite no puede ser anterior a hoy.',
            'status.prohibited' => 'Toda tarea nueva inicia como "pendiente"; no envíes el estado.',
            'completed_at.prohibited' => 'La fecha de completado la asigna el sistema.',
        ];
    }
}