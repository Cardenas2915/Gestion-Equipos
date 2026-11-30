import type { ProjectStatus, SelectOption, TaskPriority, TaskStatus } from '@/types'
import { PROJECT_STATUSES, TASK_PRIORITIES, TASK_STATUSES } from '@/types'

/** Colores disponibles para etiquetas y tarjetas. */
export type ColorName = 'slate' | 'blue' | 'amber' | 'emerald' | 'red'



/**
 * Son los tonos 400/500 de Tailwind, para que los gráficos combinen con las etiquetas.
 */
export const CHART_COLORS: Record<ColorName, string> = {
  slate: '#94a3b8',
  blue: '#3b82f6',
  amber: '#f59e0b',
  emerald: '#10b981',
  red: '#ef4444',
}


// ── Textos en español ──
export const TASK_STATUS_LABELS: Record<TaskStatus, string> = {
  pendiente: 'Pendiente',
  en_progreso: 'En progreso',
  en_revision: 'En revisión',
  completada: 'Completada',
}

export const TASK_PRIORITY_LABELS: Record<TaskPriority, string> = {
  baja: 'Baja',
  media: 'Media',
  alta: 'Alta',
  critica: 'Crítica',
}

// ── Color de cada uno ──
export const TASK_STATUS_COLORS: Record<TaskStatus, ColorName> = {
  pendiente: 'slate',
  en_progreso: 'blue',
  en_revision: 'amber',
  completada: 'emerald',
}

export const TASK_PRIORITY_COLORS: Record<TaskPriority, ColorName> = {
  baja: 'slate',
  media: 'blue',
  alta: 'amber',
  critica: 'red',
}

// ── Opciones listas para BaseSelect (filtros y formularios) ──
export const TASK_STATUS_OPTIONS: SelectOption<TaskStatus>[] = TASK_STATUSES.map((value) => ({
  value,
  label: TASK_STATUS_LABELS[value],
}))

export const TASK_PRIORITY_OPTIONS: SelectOption<TaskPriority>[] = TASK_PRIORITIES.map((value) => ({
  value,
  label: TASK_PRIORITY_LABELS[value],
}))

// ── Proyectos ──
export const PROJECT_STATUS_LABELS: Record<ProjectStatus, string> = {
  activo: 'Activo',
  archivado: 'Archivado',
}

export const PROJECT_STATUS_COLORS: Record<ProjectStatus, ColorName> = {
  activo: 'emerald',
  archivado: 'slate',
}

export const PROJECT_STATUS_OPTIONS: SelectOption<ProjectStatus>[] = PROJECT_STATUSES.map((value) => ({
  value,
  label: PROJECT_STATUS_LABELS[value],
}))


// ── Flujo de estados  ──
export const TASK_TRANSITIONS: Record<TaskStatus, TaskStatus[]> = {
  pendiente: ['en_progreso'],
  en_progreso: ['pendiente', 'en_revision'],
  en_revision: ['en_progreso', 'completada'],
  completada: ['en_progreso'],
}

/**
 * pasar de un estado a otro (el backend lo vuelve a validar)
 */
export function canTransition(from: TaskStatus, to: TaskStatus): boolean {
  return TASK_TRANSITIONS[from].includes(to)
}