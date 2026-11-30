/**
 * Convierte '2026-12-05' en una fecha LOCAL.
 * (new Date('2026-12-05') la toma en UTC y en Colombia mostraría el día anterior)
 */
export function parseDate(date: string): Date {
  const [year = 0, month = 1, day = 1] = date.slice(0, 10).split('-').map(Number)
  return new Date(year, month - 1, day)
}

/**
 * Formato corto en español. '2026-12-05' → '5 dic 2026'
 */
export function formatDate(date: string | null): string {
  if (!date) return 'Sin fecha'

  return parseDate(date).toLocaleDateString('es-CO', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  })
}

/**
 * Días que faltan hasta la fecha (negativo si ya pasó). Hoy = 0.
 */
export function daysUntil(date: string): number {
  const today = new Date()
  today.setHours(0, 0, 0, 0)

  const MS_PER_DAY = 1000 * 60 * 60 * 24
  return Math.round((parseDate(date).getTime() - today.getTime()) / MS_PER_DAY)
}

/**
 * Texto relativo para la fecha límite: 'Vence hoy', 'Vence mañana', 'En 3 días', 'Vencida hace 2 días'.
 */
export function dueLabel(date: string | null): string {
  if (!date) return 'Sin fecha'

  const days = daysUntil(date)

  if (days < 0) return `Vencida hace ${-days} ${-days === 1 ? 'día' : 'días'}`
  if (days === 0) return 'Vence hoy'
  if (days === 1) return 'Vence mañana'
  return `En ${days} días`
}


/**
 * Fecha de HOY en formato 'AAAA-MM-DD' (hora local), útil para comparar con un <input type="date">.
 */
export function todayISO(): string {
  const now = new Date()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  const day = String(now.getDate()).padStart(2, '0')
  return `${now.getFullYear()}-${month}-${day}`
}

/**
 * Fecha y hora completas. '2026-11-28T22:56:09+00:00' → '28 nov 2026, 5:56 p. m.'
 */
export function formatDateTime(iso: string): string {
  return new Date(iso).toLocaleString('es-CO', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
  })
}

/**
 * Tiempo relativo: 'hace un momento', 'hace 5 min', 'hace 3 h', 'hace 2 días'.
 * Si pasó más de una semana, muestra la fecha.
 */
export function timeAgo(iso: string): string {
  const seconds = Math.floor((Date.now() - new Date(iso).getTime()) / 1000)

  if (seconds < 60) return 'hace un momento'
  if (seconds < 3600) return `hace ${Math.floor(seconds / 60)} min`
  if (seconds < 86400) return `hace ${Math.floor(seconds / 3600)} h`

  const days = Math.floor(seconds / 86400)
  if (days < 7) return `hace ${days} ${days === 1 ? 'día' : 'días'}`

  return formatDateTime(iso)
}