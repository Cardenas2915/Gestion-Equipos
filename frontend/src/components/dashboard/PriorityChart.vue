<script setup lang="ts">
/**
 * Gráfico de barras: tareas SIN completar por prioridad (cuánto trabajo urgente queda).
 * Uso: <PriorityChart :items="stats.by_priority" />
 */
import { computed } from 'vue'
import { Bar } from 'vue-chartjs'
import type { ChartData, ChartOptions } from 'chart.js'
import { useChartTheme } from '@/composables/useChartTheme'
import { CHART_COLORS, TASK_PRIORITY_COLORS } from '@/utils/taskStyles'
import type { PriorityCount } from '@/types'

const props = defineProps<{ items: PriorityCount[] }>()

const { textColor, gridColor } = useChartTheme()

/**
 * Datos: una barra por prioridad, con el color de su etiqueta (Crítica = rojo, etc.).
 */
const data = computed<ChartData<'bar'>>(() => ({
    labels: props.items.map((item) => item.label),
    datasets: [
        {
            label: 'Tareas pendientes',
            data: props.items.map((item) => item.count),
            backgroundColor: props.items.map((item) => CHART_COLORS[TASK_PRIORITY_COLORS[item.priority]]),
            borderRadius: 6,
            maxBarThickness: 48,
        },
    ],
}))

/**
 * Opciones: sin leyenda (las etiquetas ya dicen la prioridad) y eje Y solo con números enteros.
 */
const options = computed<ChartOptions<'bar'>>(() => ({
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
        x: {
            ticks: { color: textColor.value },
            grid: { display: false },
        },
        y: {
            beginAtZero: true,
            ticks: { color: textColor.value, precision: 0 }, // precision 0 = no muestra 0.5, 1.5…
            grid: { color: gridColor.value },
            border: { display: false },
        },
    },
}))
</script>

<template>
    <div class="h-64">
        <Bar :data="data" :options="options" aria-label="Tareas pendientes por prioridad" />
    </div>
</template>