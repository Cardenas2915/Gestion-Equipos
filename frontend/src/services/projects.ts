import { api } from '@/services/api'
import type { Paginated, Project, ProjectPayload, ProjectStatus, Single } from '@/types'

/** Filtros que acepta GET /api/projects. */
export interface ProjectFilters {
    search?: string
    status?: ProjectStatus
    page?: number
    per_page?: number
}

/**
 * Lista paginada de proyectos con filtros opcionales.
 */
export async function listProjects(filters: ProjectFilters = {}): Promise<Paginated<Project>> {
    const { data } = await api.get<Paginated<Project>>('/projects', { params: filters })
    return data
}

/**
 * Un proyecto por id.
 */
export async function getProject(id: number): Promise<Project> {
    const { data } = await api.get<Single<Project>>(`/projects/${id}`)
    return data.data
}

/**
 * Crea un proyecto y devuelve el proyecto creado.
 */
export async function createProject(payload: ProjectPayload): Promise<Project> {
    const { data } = await api.post<Single<Project>>('/projects', payload)
    return data.data
}

/**
 * Actualiza un proyecto y devuelve la versión nueva.
 */
export async function updateProject(id: number, payload: ProjectPayload): Promise<Project> {
    const { data } = await api.put<Single<Project>>(`/projects/${id}`, payload)
    return data.data
}

/**
 * Elimina un proyecto (y en cascada sus tareas).
 */
export async function deleteProject(id: number): Promise<void> {
    await api.delete(`/projects/${id}`)
}