<?php

namespace App\Http\Requests\Project;

use App\Enums\ProjectStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexProjectRequest extends FormRequest
{
    /**
     * Solo los administradores pueden listar proyectos.
     * (La ruta ya lo exige con role:admin; esto es una segunda barrera).
     */
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    /**
     * Valida los filtros que llegan por la URL (query string).
     * Ejemplo: /api/projects?status=activo&search=web&per_page=5
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(ProjectStatus::class)],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * Mensajes de error en español.
     */
    public function messages(): array
    {
        return [
            'status.enum' => 'El estado debe ser "activo" o "archivado".',
            'search.max' => 'La búsqueda no puede superar los 100 caracteres.',
            'per_page.integer' => 'La cantidad por página debe ser un número entero.',
            'per_page.min' => 'La cantidad por página debe ser al menos 1.',
            'per_page.max' => 'La cantidad por página no puede ser mayor a 100.',
        ];
    }
}