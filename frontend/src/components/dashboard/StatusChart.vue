<script setup lang="ts">
/**
 * Gráfico de dona: cuántas tareas hay en cada estado.
 * Uso: <StatusChart :items="stats.by_status" />
 */
import { computed } from 'vue'
import { Doughnut } from 'vue-chartjs'
import type { ChartData, ChartOptions } from 'chart.js'
import { useChartTheme } from '@/composables/useChartTheme'
import { CHART_COLORS, TASK_STATUS_COLORS } from '@/utils/taskStyles'
import type { StatusCount } from '@/types'

const props = defineProps<{ items: StatusCount[] }>()

const { textColor, surfaceColor } = useChartTheme()

const total = computed(() => props.items.reduce((sum, item) => sum + item.count, 0))

/**
 * Datos del gráfico: una porción por estado, con el mismo color de sus etiquetas.
 */
const data = computed<ChartData<'doughnut'>>(() => ({
    labels: props.items.map((item) => item.label),
    datasets: [
        {
            data: props.items.map((item) => item.count),
            backgroundColor: props.items.map((item) => CHART_COLORS[TASK_STATUS_COLORS[item.status]]),
            borderColor: surfaceColor.value, // separa las porciones con el color del fondo
            borderWidth: 3,
        },
    ],
}))

/**
 * Opciones: leyenda abajo y tooltip con cantidad y porcentaje.
 */
const options = computed<ChartOptions<'doughnut'>>(() => ({
    responsive: true,
    maintainAspectRatio: false, // ocupa el alto del contenedor
    cutout: '65%', // grosor del anillo
    plugins: {
        legend: {
            position: 'bottom',
            labels: { color: textColor.value, usePointStyle: true, padding: 16 },
        },
        tooltip: {
            callbacks: {
                label: (ctx) => {
                    const value = Number(ctx.raw)
                    const percent = total.value ? Math.round((value / total.value) * 100) : 0
                    return ` ${ctx.label}: ${value} (${percent}%)`
                },
            },
        },
    },
}))
</script>

<template>
    <div class="relative h-64">
        <Doughnut v-if="total > 0" :data="data" :options="options" aria-label="Tareas por estado" />
        <p v-else class="flex h-full items-center justify-center text-sm text-slate-500">No hay tareas para mostrar.</p>

        <!-- Total en el centro de la dona (pointer-events-none: no bloquea el tooltip) -->
        <div v-if="total > 0"
            class="pointer-events-none absolute inset-x-0 top-0 bottom-12 flex flex-col items-center justify-center">
            <span class="text-2xl font-semibold text-slate-900 dark:text-white">{{ total }}</span>
            <span class="text-xs text-slate-500">tareas</span>
        </div>
    </div>
</template>