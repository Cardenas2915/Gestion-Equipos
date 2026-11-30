import { listTasks, type TaskFilters } from '@/services/tasks'
import { parseDate, todayISO } from '@/utils/dates'
import type { Task } from '@/types'

/**
 * Exportación de tareas a CSV y Excel, 100% en el navegador.
 * Usa la MISMA API que el listado, así que respeta permisos (el member solo exporta las suyas)
 * y los filtros que el usuario tenga aplicados.
 */

/** Columnas del archivo: título de la columna + cómo sacar el valor de una tarea. */
const COLUMNS: { header: string; width: number; value: (task: Task) => string | number | Date | null }[] = [
    { header: 'ID', width: 6, value: (t) => t.id },
    { header: 'Título', width: 40, value: (t) => t.title },
    { header: 'Proyecto', width: 28, value: (t) => t.project?.name ?? '' },
    { header: 'Estado', width: 14, value: (t) => t.status_label },
    { header: 'Prioridad', width: 12, value: (t) => t.priority_label },
    { header: 'Responsable', width: 24, value: (t) => t.assignee?.name ?? 'Sin asignar' },
    { header: 'Fecha límite', width: 14, value: (t) => (t.due_date ? parseDate(t.due_date) : null) },
    { header: 'Vencida', width: 10, value: (t) => (t.is_overdue ? 'Sí' : 'No') },
    { header: 'Comentarios', width: 13, value: (t) => t.comments_count ?? 0 },
    { header: 'Descripción', width: 60, value: (t) => t.description },
]

/**
 * Trae TODAS las tareas que cumplen los filtros, recorriendo todas las páginas
 * (la API devuelve máximo 100 por página).
 */
export async function fetchAllTasks(filters: Omit<TaskFilters, 'page' | 'per_page'>): Promise<Task[]> {
    const all: Task[] = []
    let page = 1
    let lastPage = 1

    do {
        const response = await listTasks({ ...filters, page, per_page: 100 })
        all.push(...response.data)
        lastPage = response.meta.last_page
        page++
    } while (page <= lastPage)

    return all
}

/** Nombre del archivo con la fecha de hoy: tareas-2026-11-30.csv */
function fileName(extension: 'csv' | 'xlsx'): string {
    return `tareas-${todayISO()}.${extension}`
}

/**
 * Descarga un Blob como archivo (crea un enlace temporal y le hace clic).
 */
function downloadBlob(blob: Blob, name: string): void {
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = name
    link.click()
    setTimeout(() => URL.revokeObjectURL(url), 1000) // liberamos la memoria cuando ya empezó la descarga
}

/**
 * Escapa un valor para CSV: si tiene el separador, comillas o saltos de línea,
 * lo envuelve en comillas y duplica las comillas internas ( "hola" → ""hola"" ).
 */
function csvCell(value: string | number | Date | null, separator: string): string {
    if (value === null) return ''
    const text = value instanceof Date ? value.toLocaleDateString('es-CO') : String(value) // 5/12/2026
    return /["\n\r]/.test(text) || text.includes(separator) ? `"${text.replace(/"/g, '""')}"` : text
}

/**
 * Exporta a CSV.
 * - Separador ";" porque Excel en español (Colombia) lo espera así: con "," todo quedaría en una columna.
 * - BOM (\uFEFF) al inicio para que Excel lea bien las tildes y la ñ (UTF-8).
 */
export function exportTasksToCsv(tasks: Task[]): void {
    const SEPARATOR = ';'

    const lines = [
        COLUMNS.map((col) => csvCell(col.header, SEPARATOR)).join(SEPARATOR),
        ...tasks.map((task) => COLUMNS.map((col) => csvCell(col.value(task), SEPARATOR)).join(SEPARATOR)),
    ]

    const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' })
    downloadBlob(blob, fileName('csv'))
}

/**
 * Exporta a Excel (.xlsx) real: encabezado en negrita y fijo, anchos de columna y fechas como fecha.
 * La librería se carga SOLO cuando el usuario exporta (import dinámico), así no pesa en la carga inicial.
 */
export async function exportTasksToExcel(tasks: Task[]): Promise<void> {
    const { default: writeXlsxFile } = await import('write-excel-file/browser')

    const header = COLUMNS.map((col) => ({
        value: col.header,
        fontWeight: 'bold' as const,
        color: '#ffffff',
        backgroundColor: '#1d4ed8', // brand-700
    }))

    const rows = tasks.map((task) =>
        COLUMNS.map((col) => {
            const value = col.value(task)
            if (value === null) return null
            if (value instanceof Date) return { value, type: Date, format: 'dd/mm/yyyy' }
            return { value }
        }),
    )

    await writeXlsxFile([header, ...rows], {
        sheet: 'Tareas',
        columns: COLUMNS.map((col) => ({ width: col.width })),
        stickyRowsCount: 1, // el encabezado queda fijo al hacer scroll
    }).toFile(fileName('xlsx'))
}