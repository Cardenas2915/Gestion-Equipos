<script setup lang="ts">
/**
 * Etiqueta de color.
 * Uso: <BaseBadge :color="TASK_STATUS_COLORS[task.status]">{{ task.status_label }}</BaseBadge>
 */
import type { ColorName } from '@/utils/taskStyles'

withDefaults(defineProps<{ color?: ColorName }>(), { color: 'slate' })

const colorClasses: Record<ColorName, string> = {
  slate: 'bg-slate-100 text-slate-700 ring-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-700',
  blue: 'bg-blue-50 text-blue-700 ring-blue-200 dark:bg-blue-950 dark:text-blue-300 dark:ring-blue-900',
  amber: 'bg-amber-50 text-amber-700 ring-amber-200 dark:bg-amber-950 dark:text-amber-300 dark:ring-amber-900',
  emerald:
    'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-950 dark:text-emerald-300 dark:ring-emerald-900',
  red: 'bg-red-50 text-red-700 ring-red-200 dark:bg-red-950 dark:text-red-300 dark:ring-red-900',
}
</script>

<template>
  <span
    class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
    :class="colorClasses[color]"
  >
    <slot />
  </span>
</template>