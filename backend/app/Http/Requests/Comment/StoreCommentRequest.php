<?php

namespace App\Http\Requests\Comment;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    /**
     * Admin: cualquier tarea. Member: solo las asignadas a él (Policy: comment).
     */
    public function authorize(): bool
    {
        return $this->user()->can('comment', $this->route('task'));
    }

    /**
     * El comentario debe tener texto real (ni vacío ni gigante).
     * task_id y user_id NO se reciben: salen de la URL y del token.
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ];
    }

    /**
     * Mensajes de error en español.
     */
    public function messages(): array
    {
        return [
            'body.required' => 'El comentario no puede estar vacío.',
            'body.string' => 'El comentario debe ser texto.',
            'body.min' => 'El comentario debe tener al menos 2 caracteres.',
            'body.max' => 'El comentario no puede superar los 2000 caracteres.',
        ];
    }
}