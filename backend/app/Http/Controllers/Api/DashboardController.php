<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Enums\TaskPriority;

class DashboardController extends Controller
{
    /** Días hacia adelante para considerar una tarea "próxima a vencer". */
    private const UPCOMING_DAYS = 7;

    /**
     * GET /api/dashboard
     * Resumen para el dashboard en UNA sola petición:
     * contadores por estado, vencidas y tareas próximas a vencer.
     * Respeta los permisos: el member solo cuenta sus tareas.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        // 1) Conteo por estado en UNA consulta:
        $countsByStatus = Task::visibleTo($user)
            ->toBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // Armamos los 4 estados SIEMPRE (aunque alguno tenga 0), en el orden del Enum
        $byStatus = collect(TaskStatus::cases())->map(fn (TaskStatus $status) => [
            'status' => $status->value,
            'label' => $status->label(),
            'count' => (int) ($countsByStatus[$status->value] ?? 0),
        ]);

        // Conteo por prioridad (para el gráfico de barras). Solo tareas sin completar:
        //     muestra cuánto trabajo pendiente hay de cada prioridad.
        $countsByPriority = Task::visibleTo($user)
            ->where('status', '!=', TaskStatus::Completada->value)
            ->toBase()
            ->selectRaw('priority, COUNT(*) as total')
            ->groupBy('priority')
            ->pluck('total', 'priority');

        $byPriority = collect(TaskPriority::cases())->map(fn (TaskPriority $priority) => [
            'priority' => $priority->value,
            'label' => $priority->label(),
            'count' => (int) ($countsByPriority[$priority->value] ?? 0),
        ]);


        // 2) Vencidas: con fecha límite pasada y sin completar
        $overdue = Task::visibleTo($user)
            ->whereDate('due_date', '<', today())
            ->where('status', '!=', TaskStatus::Completada->value)
            ->count();

        // 3) Próximas a vencer: de hoy a +7 días, sin completar, la más urgente primero
        $upcoming = Task::visibleTo($user)
            ->with(['project', 'assignee'])
            ->whereBetween('due_date', [today(), today()->addDays(self::UPCOMING_DAYS)])
            ->where('status', '!=', TaskStatus::Completada->value)
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        return response()->json([
            'data' => [
                'total' => $byStatus->sum('count'),
                'overdue' => $overdue,
                'by_status' => $byStatus->values(),
                'by_priority' => $byPriority->values(),
                'upcoming' => TaskResource::collection($upcoming),
            ],
        ]);
    }
}