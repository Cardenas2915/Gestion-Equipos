import { api } from '@/services/api'
import type { Paginated, Single, Task, TaskPriority, TaskStatus } from '@/types'

/** Filtros que acepta GET /api/tasks. */
export interface TaskFilters {
    status?: TaskStatus
    priority?: TaskPriority
    project_id?: number
    assigned_to?: number
    page?: number
    per_page?: number
}

/**
 * Lista paginada de tareas con filtros opcionales.
 */
export async function listTasks(filters: TaskFilters = {}): Promise<Paginated<Task>> {
    const { data } = await api.get<Paginated<Task>>('/tasks', { params: filters })
    return data
}

/**
 * Cambia el estado de una tarea (PATCH /tasks/{id}/status).
 * Si la transición no es válida, el backend responde 422 con el motivo.
 */
export async function changeTaskStatus(id: number, status: TaskStatus): Promise<Task> {
    const { data } = await api.patch<Single<Task>>(`/tasks/${id}/status`, { status })
    return data.data
}