<script setup lang="ts">
/**
 * Tarjeta de una tarea dentro del tablero Kanban.
 * Muestra prioridad, título, fecha límite, comentarios y responsable.
 * Incluye un selector "Mover a…" (útil en celular, donde no se puede arrastrar).
 */
import { computed } from 'vue'
import { CalendarClock, LoaderCircle, MessageSquare } from 'lucide-vue-next'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import { dueLabel } from '@/utils/dates'
import { TASK_PRIORITY_COLORS, TASK_STATUS_LABELS, TASK_TRANSITIONS } from '@/utils/taskStyles'
import type { Task, TaskStatus } from '@/types'

const props = defineProps<{
    task: Task
    updating?: boolean // true mientras se guarda el cambio de estado
}>()

const emit = defineEmits<{
    move: [status: TaskStatus]
    open: [] // clic en la tarjeta → abrir el detalle
}>()

/**
 * Iniciales del responsable. "Usuario Eduar" → "UE".
 */
const initials = computed(() =>
    (props.task.assignee?.name ?? '')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((word) => word[0]?.toUpperCase() ?? '')
        .join(''),
)

// Estados a los que esta tarea SÍ puede pasar (opciones de "Mover a…")
const nextStatuses = computed(() => TASK_TRANSITIONS[props.task.status])

/**
 * Al elegir un estado en "Mover a…": avisamos al padre y el selector vuelve a quedar vacío.
 */
function onSelect(event: Event): void {
    const select = event.target as HTMLSelectElement
    if (select.value) emit('move', select.value as TaskStatus)
    select.value = ''
}
</script>

<template>
    <article
        class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm transition hover:border-brand-300 hover:shadow-md dark:border-slate-700 dark:bg-slate-800"
        :class="updating ? 'opacity-60' : 'cursor-grab active:cursor-grabbing'" @click="emit('open')">
        <!-- Prioridad + spinner mientras se guarda -->
        <div class="mb-2 flex items-center justify-between gap-2">
            <BaseBadge :color="TASK_PRIORITY_COLORS[task.priority]">{{ task.priority_label }}</BaseBadge>
            <LoaderCircle v-if="updating" class="h-4 w-4 animate-spin text-brand-500" />
        </div>

        <h4 class="text-sm font-medium text-slate-900 dark:text-white">{{ task.title }}</h4>
        <p v-if="task.description" class="mt-1 line-clamp-2 text-xs text-slate-500">{{ task.description }}</p>

        <!-- Fecha, comentarios y responsable -->
        <div class="mt-3 flex items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1"
                    :class="task.is_overdue ? 'font-medium text-red-600' : 'text-slate-500'">
                    <CalendarClock class="h-3.5 w-3.5" />
                    {{ task.status === 'completada' ? 'Completada' : dueLabel(task.due_date) }}
                </span>
                <span v-if="task.comments_count" class="inline-flex items-center gap-1 text-slate-500">
                    <MessageSquare class="h-3.5 w-3.5" /> {{ task.comments_count }}
                </span>
            </div>

            <span v-if="task.assignee"
                class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-100 text-[10px] font-semibold text-brand-700 dark:bg-brand-900 dark:text-brand-200"
                :title="task.assignee.name">
                {{ initials }}
            </span>
            <span v-else class="italic text-slate-400">Sin asignar</span>
        </div>

        <!-- Mover a… (alternativa al arrastre). draggable="false" evita que el select arrastre la tarjeta -->
        <select
            class="mt-3 w-full rounded-md border border-slate-200 bg-slate-50 px-2 py-1 text-xs text-slate-600 outline-none focus:border-brand-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
            :disabled="updating" draggable="false" aria-label="Mover tarea a otro estado" @click.stop @change="onSelect">
            <option value="">Mover a…</option>
            <option v-for="status in nextStatuses" :key="status" :value="status">
                {{ TASK_STATUS_LABELS[status] }}
            </option>
        </select>
    </article>
</template>