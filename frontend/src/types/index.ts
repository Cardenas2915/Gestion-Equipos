/*
|--------------------------------------------------------------------------
| Tipos de la app
|--------------------------------------------------------------------------
| Reflejan EXACTAMENTE lo que devuelven los API Resources de Laravel.
| Si cambia un Resource en el backend, se actualiza aquí.
*/

// ── Valores permitidos (espejo de los Enums de PHP) ─────────────────────
// "as const" convierte el arreglo en una lista fija de valores exactos.
// De la lista sacamos el tipo: así la lista (para los <select>) y el tipo
// nunca se desincronizan.

export const USER_ROLES = ['admin', 'member'] as const
export type UserRole = (typeof USER_ROLES)[number] // 'admin' | 'member'

export const PROJECT_STATUSES = ['activo', 'archivado'] as const
export type ProjectStatus = (typeof PROJECT_STATUSES)[number]

export const TASK_STATUSES = ['pendiente', 'en_progreso', 'en_revision', 'completada'] as const
export type TaskStatus = (typeof TASK_STATUSES)[number]

export const TASK_PRIORITIES = ['baja', 'media', 'alta', 'critica'] as const
export type TaskPriority = (typeof TASK_PRIORITIES)[number]

// ── Entidades ───────────────────────────────────────────────────────────

/** Usuario (UserResource). */
export interface User {
  id: number
  name: string
  email: string
  role: UserRole
  role_label: string
  avatar: string | null
}

/** Proyecto (ProjectResource). Los campos con "?" solo vienen si el backend los cargó. */
export interface Project {
  id: number
  name: string
  description: string | null
  status: ProjectStatus
  status_label: string
  owner?: User
  tasks_count?: number
  created_at: string
  updated_at: string
}

/** Tarea (TaskResource). */
export interface Task {
  id: number
  title: string
  description: string
  status: TaskStatus
  status_label: string
  priority: TaskPriority
  priority_label: string
  due_date: string | null // '2026-12-05'
  completed_at: string | null
  is_overdue: boolean
  project?: Project
  assignee?: User | null // undefined = no se cargó; null = sin asignar
  comments_count?: number
  created_at: string
  updated_at: string
}

/** Comentario (CommentResource). */
export interface Comment {
  id: number
  body: string
  task_id: number
  author?: User
  created_at: string
  updated_at: string
}

/** Registro del historial de una tarea (ActivityLogResource). */
export interface ActivityLog {
  id: number
  action: string // 'status_changed'
  old_status: TaskStatus | null // null = la tarea se creó
  old_status_label: string | null
  new_status: TaskStatus
  new_status_label: string
  user?: User | null // null = cambio hecho por el sistema
  created_at: string
}

// ── Respuestas de la API ────────────────────────────────────────────────

/** Respuesta del login y del refresh. */
export interface LoginResponse {
  access_token: string
  token_type: 'bearer'
  expires_in: number
  user: User
}

/**
 * Listado paginado de Laravel. Es "genérico": <T> es el tipo de cada elemento.
 * Paginated<Task> = página de tareas, Paginated<Project> = página de proyectos.
 */
export interface Paginated<T> {
  data: T[]
  links: {
    first: string | null
    last: string | null
    prev: string | null
    next: string | null
  }
  meta: {
    current_page: number
    from: number | null
    last_page: number
    per_page: number
    to: number | null
    total: number
  }
}

/** Respuesta de un solo recurso (show, store, update): Laravel lo envuelve en "data". */
export interface Single<T> {
  data: T
}

// ── Datos que ENVIAMOS (formularios) ────────────────────────────────────

export interface LoginPayload {
  email: string
  password: string
}

export interface ProjectPayload {
  name: string
  description?: string | null
  status?: ProjectStatus
}

export interface TaskPayload {
  title: string
  description: string
  priority?: TaskPriority
  project_id?: number
  assigned_to?: number | null
  due_date?: string | null
}

// ── Componentes de UI ───────────────────────────────────────────────────

/**
 * Opción de un <select>: lo que se guarda (value) y lo que se ve (label).
 * <T> permite decir exactamente qué valores admite: SelectOption<TaskStatus>
 */
export interface SelectOption<T extends string | number = string | number> {
  value: T
  label: string
}

/** Columna de BaseTable. "key" es el campo del objeto que se muestra. */
export interface TableColumn {
  key: string
  label: string
  class?: string // clases extra para la celda (ej: 'text-right', 'hidden md:table-cell')
}

// ── Dashboard ───────────────────────────────────────────────────────────

/** Cantidad de tareas en un estado. */
export interface StatusCount {
  status: TaskStatus
  label: string
  count: number
}

/** Respuesta de GET /api/dashboard. */
export interface DashboardStats {
  total: number
  overdue: number
  by_status: StatusCount[]
  by_priority: PriorityCount[]
  upcoming: Task[]
}

/** Cantidad de tareas SIN completar de una prioridad. */
export interface PriorityCount {
  priority: TaskPriority
  label: string
  count: number
}
