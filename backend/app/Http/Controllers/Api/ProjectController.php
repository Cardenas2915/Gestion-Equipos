<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\IndexProjectRequest;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProjectController extends Controller
{
    /**
     * GET /api/projects
     * Lista los proyectos paginados, con filtros opcionales por estado y nombre.
     */
    public function index(IndexProjectRequest $request): AnonymousResourceCollection
    {
        $projects = Project::query()
            ->with('owner')            // carga el dueño en 1 sola consulta 
            ->withCount('tasks')       // agrega tasks_count sin traer las tareas
            ->when($request->validated('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->validated('search'), fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->latest()                 // más recientes primero (SQL Server exige ORDER BY para paginar)
            ->paginate($request->validated('per_page') ?? 10);

        return ProjectResource::collection($projects);
    }

    /**
     * POST /api/projects
     * Crea un proyecto. Si no se indica dueño, el dueño es el admin que lo crea.
     */
    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = Project::create([
            ...$request->validated(),
            'owner_id' => $request->validated('owner_id') ?? $request->user()->id,
        ]);

        return ProjectResource::make($project->load('owner'))
            ->response()
            ->setStatusCode(201); // 201 = "Creado"
    }

    /**
     * GET /api/projects/{project}
     * Muestra un proyecto con su dueño y la cantidad de tareas.
     */
    public function show(Project $project): ProjectResource
    {
        return ProjectResource::make($project->load('owner')->loadCount('tasks'));
    }

    /**
     * PUT/PATCH /api/projects/{project}
     * Actualiza solo los campos enviados.
     */
    public function update(UpdateProjectRequest $request, Project $project): ProjectResource
    {
        $project->update($request->validated());

        return ProjectResource::make($project->load('owner')->loadCount('tasks'));
    }

    /**
     * DELETE /api/projects/{project}
     * Elimina el proyecto. Sus tareas se eliminan en cascada.
     */
    public function destroy(Project $project): JsonResponse
    {
        $project->delete();

        return response()->json([
            'message' => 'Proyecto eliminado correctamente.',
        ]);
    }
}