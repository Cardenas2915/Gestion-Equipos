<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    /**
     * Se ejecuta ANTES que cualquier otro método.
     * Si el usuario es admin, tiene permiso para todo y no se revisa nada más.
     * Si devuelve null, sigue con el método específico (view, update...).
     */
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    /**
     * listado de tareas
     * Sí: el member entra, pero el controlador solo le muestra las suyas.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * tarea en particular
     * El member solo si está asignada a él.
     */
    public function view(User $user, Task $task): bool
    {
        return $task->assigned_to === $user->id;
    }

    /**
     * crear tareas
     * El member no. (El admin ya pasó por before()).
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * editar tareas
     * El member solo las suyas.
     */
    public function update(User $user, Task $task): bool
    {
        return $task->assigned_to === $user->id;
    }

    /**
     * eliminar tareas
     * El member no.
     */
    public function delete(User $user, Task $task): bool
    {
        return false;
    }

        /**
     * El member solo cambia de estado las tareas asignadas a él.
     */
    public function changeStatus(User $user, Task $task): bool
    {
        return $task->assigned_to === $user->id;
    }

    /**
     * El member solo en las asignadas a él .
     */
    public function comment(User $user, Task $task): bool
    {
        return $task->assigned_to === $user->id;
    }
}