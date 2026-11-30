<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\IndexTaskRequest;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Enums\TaskStatus;
use App\Events\TaskStatusChanged;
use App\Http\Requests\Task\ChangeTaskStatusRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    /**
     * GET /api/tasks
     * Lista tareas paginadas con filtros por estado, prioridad, proyecto y asignado.
     * El admin ve todas; el member solo las asignadas a él.
     */
    public function index(IndexTaskRequest $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $filters = $request->validated();

        $tasks = Task::visibleTo($user)
            ->with(['project', 'assignee'])   // evita N+1
            ->withCount('comments')

            // Filtros opcionales (solo se aplican si vienen en la URL)
                        // search: busca el texto en el título o en la descripción
            ->when($filters['search'] ?? null, fn ($q, $v) => $q->where(
                fn ($sub) => $sub->where('title', 'like', "%{$v}%")
                    ->orWhere('description', 'like', "%{$v}%")
            ))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['priority'] ?? null, fn ($q, $v) => $q->where('priority', $v))
            ->when($filters['project_id'] ?? null, fn ($q, $v) => $q->where('project_id', $v))
            ->when($filters['assigned_to'] ?? null, fn ($q, $v) => $q->where('assigned_to', $v))

            ->latest()
            ->paginate($filters['per_page'] ?? 10);

        return TaskResource::collection($tasks);
    }

    /**
     * POST /api/tasks
     * Crea una tarea (solo admin). Nace con estado "pendiente".
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = Task::create($request->validated());

        return TaskResource::make($task->load(['project', 'assignee']))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /api/tasks/{task}
     * Muestra una tarea. El member solo puede ver las suyas.
     */
    public function show(Task $task): TaskResource
    {
        Gate::authorize('view', $task);   // 403 si no tiene permiso

        return TaskResource::make($task->load(['project', 'assignee'])->loadCount('comments'));
    }

    /**
     * PUT/PATCH /api/tasks/{task}
     * Edita una tarea. El permiso y los campos permitidos los valida UpdateTaskRequest.
     */
    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        $task->update($request->validated());

        return TaskResource::make($task->load(['project', 'assignee'])->loadCount('comments'));
    }

    /**
     * DELETE /api/tasks/{task}
     * Elimina la tarea con soft delete (solo admin): se marca deleted_at, no se borra la fila.
     */
    public function destroy(Task $task): JsonResponse
    {
        Gate::authorize('delete', $task);

        $task->delete();

        return response()->json([
            'message' => 'Tarea eliminada correctamente.',
        ]);
    }


        /**
     * PATCH /api/tasks/{task}/status
     * Cambia el estado respetando las transiciones válidas
     * y dispara el evento TaskStatusChanged.
     */
    public function changeStatus(ChangeTaskStatusRequest $request, Task $task): TaskResource
    {
        $oldStatus = $task->status;
        $newStatus = $request->enum('status', TaskStatus::class);

        $task->update([
            'status' => $newStatus,
            // completed_at se llena al completar y se limpia si se reabre
            'completed_at' => $newStatus === TaskStatus::Completada ? now() : null,
        ]);

        // Avisamos que el estado cambió; los listeners reaccionan (en cola)
        TaskStatusChanged::dispatch($task, $oldStatus, $newStatus, $request->user());

        return TaskResource::make($task->load(['project', 'assignee'])->loadCount('comments'));
    }
}