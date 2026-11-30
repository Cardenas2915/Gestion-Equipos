/**
 * Convierte '2026-12-05' en una fecha LOCAL.
 * (new Date('2026-12-05') la toma en UTC y en Colombia mostraría el día anterior)
 */
function parseDate(date: string): Date {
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