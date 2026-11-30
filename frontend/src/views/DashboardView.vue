<script setup lang="ts">
/**
 * Dashboard: contadores por estado, avance general y tareas próximas a vencer.
 */
import { computed, onMounted, ref, type Component } from 'vue'
import { CircleCheck, CirclePlay, Clock, Eye, TriangleAlert } from 'lucide-vue-next'
import { api } from '@/services/api'
import { getErrorMessage } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseTable from '@/components/ui/BaseTable.vue'
import StatCard from '@/components/dashboard/StatCard.vue'
import { dueLabel, daysUntil, formatDate } from '@/utils/dates'
import StatusChart from '@/components/dashboard/StatusChart.vue'
import PriorityChart from '@/components/dashboard/PriorityChart.vue'
import {
    TASK_PRIORITY_COLORS,
    TASK_STATUS_COLORS,
    TASK_STATUS_LABELS,
    type ColorName,
} from '@/utils/taskStyles'
import { TASK_STATUSES } from '@/types'
import type { DashboardStats, Single, TableColumn, TaskStatus } from '@/types'

const auth = useAuthStore()

const stats = ref<DashboardStats | null>(null)
const loading = ref(true)
const error = ref('')

// Ícono de cada estado
const STATUS_ICONS: Record<TaskStatus, Component> = {
    pendiente: Clock,
    en_progreso: CirclePlay,
    en_revision: Eye,
    completada: CircleCheck,
}

// Color de relleno para los segmentos de la barra de avance
const BAR_COLORS: Record<ColorName, string> = {
    slate: 'bg-slate-400',
    blue: 'bg-blue-500',
    amber: 'bg-amber-500',
    emerald: 'bg-emerald-500',
    red: 'bg-red-500',
}

const upcomingColumns: TableColumn[] = [
    { key: 'title', label: 'Tarea' },
    { key: 'assignee', label: 'Asignado a', class: 'hidden md:table-cell' },
    { key: 'priority', label: 'Prioridad' },
    { key: 'due_date', label: 'Vence', class: 'whitespace-nowrap' },
]

/** Primer nombre para el saludo. "Usuario Eduar" → "Usuario". */
const firstName = computed(() => auth.user?.name.split(' ')[0] ?? '')

/**
 * Una tarjeta por estado, con su conteo (0 mientras carga).
 */
const cards = computed(() =>
    TASK_STATUSES.map((status) => ({
        status,
        label: TASK_STATUS_LABELS[status],
        icon: STATUS_ICONS[status],
        color: TASK_STATUS_COLORS[status],
        count: stats.value?.by_status.find((item) => item.status === status)?.count ?? 0,
    })),
)

/**
 * Porcentaje de tareas completadas (0 si no hay tareas).
 */
const completionRate = computed(() => {
    const total = stats.value?.total ?? 0
    if (total === 0) return 0

    const completed = cards.value.find((card) => card.status === 'completada')?.count ?? 0
    return Math.round((completed / total) * 100)
})

/**
 * Pide el resumen al backend.
 */
async function loadStats(): Promise<void> {
    loading.value = true
    error.value = ''

    try {
        const { data } = await api.get<Single<DashboardStats>>('/dashboard')
        stats.value = data.data
    } catch (e) {
        error.value = getErrorMessage(e)
    } finally {
        loading.value = false
    }
}

onMounted(loadStats)
</script>

<template>
    <div class="space-y-6">
        <!-- Encabezado -->
        <div>
            <h2 class="text-xl font-semibold text-slate-900 dark:text-white">Hola, {{ firstName }} 👋</h2>
            <p class="text-sm text-slate-500">
                {{ auth.isAdmin ? 'Resumen general del equipo' : 'Resumen de tus tareas asignadas' }}
            </p>
        </div>

        <!-- Error con opción de reintentar -->
        <BaseAlert v-if="error" variant="error" title="No se pudo cargar el resumen">
            <p>{{ error }}</p>
            <BaseButton variant="secondary" size="sm" class="mt-3" @click="loadStats">Reintentar</BaseButton>
        </BaseAlert>

        <!-- Tarjetas: 1 columna en móvil, 2 en tablet, 5 en escritorio grande -->
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <StatCard v-for="card in cards" :key="card.status" :label="card.label" :value="card.count" :icon="card.icon"
                :color="card.color" :loading="loading" />
            <StatCard label="Vencidas" :value="stats?.overdue ?? 0" :icon="TriangleAlert" color="red"
                :loading="loading" />
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Avance general -->
            <section
                class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Avance general</h3>

                <div v-if="loading" class="mt-4 space-y-3">
                    <div class="h-9 w-20 animate-pulse rounded bg-slate-200 dark:bg-slate-700" />
                    <div class="h-3 animate-pulse rounded-full bg-slate-200 dark:bg-slate-700" />
                </div>

                <template v-else-if="stats">
                    <p class="mt-3 text-4xl font-semibold text-slate-900 dark:text-white">
                        {{ completionRate }}%
                    </p>
                    <p class="text-sm text-slate-500">
                        {{cards.find((c) => c.status === 'completada')?.count ?? 0}} de {{ stats.total }}
                        tareas completadas
                    </p>

                    <!-- Barra dividida: cada segmento mide según su porcentaje -->
                    <div class="mt-5 flex h-3 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        <div v-for="card in cards" :key="card.status" :class="BAR_COLORS[card.color]"
                            :style="{ width: stats.total ? `${(card.count / stats.total) * 100}%` : '0%' }"
                            :title="`${card.label}: ${card.count}`" />
                    </div>

                    <!-- Leyenda -->
                    <ul class="mt-4 space-y-2 text-sm">
                        <li v-for="card in cards" :key="card.status" class="flex items-center justify-between">
                            <span class="flex items-center gap-2 text-slate-600 dark:text-slate-400">
                                <span class="h-2.5 w-2.5 rounded-full" :class="BAR_COLORS[card.color]" />
                                {{ card.label }}
                            </span>
                            <span class="font-medium text-slate-900 dark:text-white">{{ card.count }}</span>
                        </li>
                    </ul>
                </template>
            </section>

            <!-- Próximas a vencer (ocupa 2 de las 3 columnas) -->
            <section class="lg:col-span-2">
                <div class="mb-3 flex items-baseline justify-between">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Próximas a vencer</h3>
                    <span class="text-xs text-slate-500">Próximos 7 días</span>
                </div>

                <BaseTable :columns="upcomingColumns" :rows="stats?.upcoming ?? []" :loading="loading"
                    :skeleton-rows="4" empty-text="🎉 No hay tareas por vencer en los próximos 7 días.">
                    <!-- Título + nombre del proyecto debajo -->
                    <template #cell-title="{ row }">
                        <p class="font-medium text-slate-900 dark:text-white">{{ row.title }}</p>
                        <p class="text-xs text-slate-500">{{ row.project?.name }}</p>
                    </template>

                    <template #cell-assignee="{ row }">
                        {{ row.assignee?.name ?? 'Sin asignar' }}
                    </template>

                    <template #cell-priority="{ row }">
                        <BaseBadge :color="TASK_PRIORITY_COLORS[row.priority]">{{ row.priority_label }}</BaseBadge>
                    </template>

                    <!-- Hoy o mañana en ámbar; el resto normal. Fecha exacta al pasar el mouse -->
                    <template #cell-due_date="{ row }">
                        <span :class="row.due_date && daysUntil(row.due_date) <= 1
                                ? 'font-medium text-amber-600'
                                : 'text-slate-600 dark:text-slate-400'
                            " :title="formatDate(row.due_date)">
                            {{ dueLabel(row.due_date) }}
                        </span>
                    </template>
                </BaseTable>
            </section>
        </div>
                <!-- Gráficos (Chart.js) -->
        <div class="grid gap-6 lg:grid-cols-2">
            <section
                class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Tareas por estado</h3>
                <p class="mb-4 text-xs text-slate-500">Distribución de todas las tareas</p>
                <div v-if="loading" class="mx-auto h-64 w-64 animate-pulse rounded-full bg-slate-100 dark:bg-slate-800" />
                <StatusChart v-else-if="stats" :items="stats.by_status" />
            </section>

            <section
                class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Pendientes por prioridad</h3>
                <p class="mb-4 text-xs text-slate-500">Tareas sin completar</p>
                <div v-if="loading" class="h-64 animate-pulse rounded-lg bg-slate-100 dark:bg-slate-800" />
                <PriorityChart v-else-if="stats" :items="stats.by_priority" />
            </section>
        </div>

    </div>
</template>