<script setup lang="ts">
/**
 * Tarjeta de estadística del dashboard.
 * Uso: <StatCard label="Pendientes" :value="3" :icon="Clock" color="slate" />
 */
import type { Component } from 'vue'
import type { ColorName } from '@/utils/taskStyles'

withDefaults(
  defineProps<{
    label: string
    value: number
    icon: Component
    color?: ColorName
    loading?: boolean
  }>(),
  { color: 'slate', loading: false },
)

const iconClasses: Record<ColorName, string> = {
  slate: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
  blue: 'bg-blue-100 text-blue-600 dark:bg-blue-950 dark:text-blue-300',
  amber: 'bg-amber-100 text-amber-600 dark:bg-amber-950 dark:text-amber-300',
  emerald: 'bg-emerald-100 text-emerald-600 dark:bg-emerald-950 dark:text-emerald-300',
  red: 'bg-red-100 text-red-600 dark:bg-red-950 dark:text-red-300',
}
</script>

<template>
  <div
    class="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
  >
    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg" :class="iconClasses[color]">
      <component :is="icon" class="h-5 w-5" />
    </div>

    <div class="min-w-0">
      <p class="truncate text-sm text-slate-500 dark:text-slate-400">{{ label }}</p>
      <div v-if="loading" class="mt-1 h-7 w-12 animate-pulse rounded bg-slate-200 dark:bg-slate-700" />
      <p v-else class="text-2xl font-semibold text-slate-900 dark:text-white">{{ value }}</p>
    </div>
  </div>
</template>