<?php

namespace App\Http\Requests\Task;

use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ChangeTaskStatusRequest extends FormRequest
{
    /**
     * Admin: cualquier tarea. Member: solo las asignadas a él (Policy: changeStatus).
     */
    public function authorize(): bool
    {
        return $this->user()->can('changeStatus', $this->route('task'));
    }

    /**
     * Primera validación: el estado es obligatorio y debe existir en el Enum.
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(TaskStatus::class)],
        ];
    }

    /**
     * Segunda validación:
     * revisa que la transición desde el estado actual sea permitida.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Si el estado ya falló en rules(), no seguimos
                if ($validator->errors()->has('status')) {
                    return;
                }

                $current = $this->route('task')->status;
                $next = TaskStatus::from($this->input('status'));

                if ($current === $next) {
                    $validator->errors()->add(
                        'status',
                        "La tarea ya se encuentra en estado \"{$current->label()}\"."
                    );

                    return;
                }

                if (! $current->canTransitionTo($next)) {
                    $allowed = collect($current->allowedTransitions())
                        ->map(fn (TaskStatus $s) => $s->label())
                        ->join(', ', ' o ');

                    $validator->errors()->add(
                        'status',
                        "No se puede pasar de {$current->label()} a {$next->label()}. Desde este estado solo se permite: {$allowed}."
                    );
                }
            },
        ];
    }

    /**
     * Mensajes de error en español.
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Debes indicar el nuevo estado.',
            'status.enum' => 'El estado debe ser: pendiente, en_progreso, en_revision o completada.',
        ];
    }
}