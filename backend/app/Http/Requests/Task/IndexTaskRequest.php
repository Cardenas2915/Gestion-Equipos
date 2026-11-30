<?php

namespace App\Http\Requests\Task;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexTaskRequest extends FormRequest
{
    /**
     * Cualquier usuario autenticado puede listar (la Policy dice viewAny = true).
     * Qué tareas ve cada uno lo decide el controlador.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Task::class);
    }

    /**
     * Valida los filtros que llegan por la URL.
     * Ejemplo: /api/tasks?status=pendiente&priority=alta&project_id=1&assigned_to=2
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(TaskStatus::class)],
            'priority' => ['nullable', Rule::enum(TaskPriority::class)],
            'project_id' => ['nullable', 'integer'],
            'assigned_to' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * Mensajes de error en español.
     */
    public function messages(): array
    {
        return [
            'search.max' => 'La búsqueda no puede superar los 100 caracteres.',
            'status.enum' => 'El estado debe ser: pendiente, en_progreso, en_revision o completada.',
            'priority.enum' => 'La prioridad debe ser: baja, media, alta o critica.',
            'project_id.integer' => 'El proyecto debe ser un id numérico.',
            'assigned_to.integer' => 'El usuario asignado debe ser un id numérico.',
            'per_page.integer' => 'La cantidad por página debe ser un número entero.',
            'per_page.min' => 'La cantidad por página debe ser al menos 1.',
            'per_page.max' => 'La cantidad por página no puede ser mayor a 100.',
        ];
    }
}