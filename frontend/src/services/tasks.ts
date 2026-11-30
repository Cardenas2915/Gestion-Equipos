import { api } from '@/services/api'
import type {
    ActivityLog,
    Paginated,
    Single,
    Task,
    TaskPayload,
    TaskPriority,
    TaskStatus,
} from '@/types'

/** Filtros que acepta GET /api/tasks. */
export interface TaskFilters {
    search?: string 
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
 * Crea una tarea (solo admin). Siempre nace en "pendiente".
 */
export async function createTask(payload: TaskPayload): Promise<Task> {
    const { data } = await api.post<Single<Task>>('/tasks', payload)
    return data.data
}

/**
 * Edita una tarea. Se envía solo lo que el usuario puede cambiar.
 */
export async function updateTask(id: number, payload: Partial<TaskPayload>): Promise<Task> {
    const { data } = await api.put<Single<Task>>(`/tasks/${id}`, payload)
    return data.data
}

/**
 * Elimina una tarea (solo admin; en el backend es soft delete).
 */
export async function deleteTask(id: number): Promise<void> {
    await api.delete(`/tasks/${id}`)
}

/**
 * Historial de cambios de estado de una tarea (más reciente primero).
 */
export async function listTaskActivity(id: number): Promise<ActivityLog[]> {
    const { data } = await api.get<{ data: ActivityLog[] }>(`/tasks/${id}/activity`)
    return data.data
}


/**
 * Cambia el estado de una tarea (PATCH /tasks/{id}/status).
 * Si la transición no es válida, el backend responde 422 con el motivo.
 */
export async function changeTaskStatus(id: number, status: TaskStatus): Promise<Task> {
    const { data } = await api.patch<Single<Task>>(`/tasks/${id}/status`, { status })
    return data.data
}