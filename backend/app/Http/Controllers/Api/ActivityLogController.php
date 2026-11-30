<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Models\Task;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ActivityLogController extends Controller
{
    /**
     * GET /api/tasks/{task}/activity
     * Historial de cambios de estado de la tarea, del más reciente al más antiguo.
     * Lo puede ver quien puede ver la tarea (admin, o el member asignado).
     */
    public function index(Task $task): AnonymousResourceCollection
    {
        Gate::authorize('view', $task); // 403 si no tiene permiso

        // La relación activityLogs() ya ordena por created_at (más reciente primero)
        $logs = $task->activityLogs()
            ->with('user')     // evita N+1 al mostrar quién hizo cada cambio
            ->latest('id')     // desempate si dos cambios tienen la misma hora
            ->limit(50)        // suficiente para el historial de una tarea
            ->get();

        return ActivityLogResource::collection($logs);
    }
}