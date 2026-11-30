<script setup lang="ts">
/**
 * Tablero Kanban: una columna por estado, con arrastrar y soltar (drag & drop nativo de HTML5).
 * No guarda nada por sí mismo: avisa al padre con el evento "move" y el padre llama a la API.
 */
import { computed, ref } from 'vue'
import TaskCard from '@/components/tasks/TaskCard.vue'
import { canTransition, TASK_STATUS_LABELS } from '@/utils/taskStyles'
import { TASK_STATUSES, type Task, type TaskStatus } from '@/types'

const props = defineProps<{
    tasks: Task[]
    updatingIds: Set<number> // ids de las tareas que se están guardando
}>()

const emit = defineEmits<{
  move: [task: Task, status: TaskStatus]
  open: [task: Task] // clic en una tarjeta
}>()

// Tarea que se está arrastrando y columna que tiene el mouse encima
const draggingTask = ref<Task | null>(null)
const overStatus = ref<TaskStatus | null>(null)

// Color del puntico de cada columna
const dotClasses: Record<TaskStatus, string> = {
    pendiente: 'bg-slate-400',
    en_progreso: 'bg-blue-500',
    en_revision: 'bg-amber-500',
    completada: 'bg-emerald-500',
}

/**
 * Arma las 4 columnas, cada una con sus tareas.
 */
const columns = computed(() =>
    TASK_STATUSES.map((status) => ({
        status,
        label: TASK_STATUS_LABELS[status],
        tasks: props.tasks.filter((task) => task.status === status),
    })),
)

/**
 * Empieza el arrastre: recordamos qué tarea se mueve.
 */
function onDragStart(event: DragEvent, task: Task): void {
    draggingTask.value = task
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move'
        event.dataTransfer.setData('text/plain', String(task.id)) // Firefox lo exige para arrastrar
    }
}

/**
 * Termina el arrastre (soltó o canceló con Escape): limpiamos lo visual.
 */
function onDragEnd(): void {
    draggingTask.value = null
    overStatus.value = null
}

/**
 * El mouse pasa por encima de una columna. preventDefault() = "aquí se permite soltar".
 */
function onDragOver(event: DragEvent, status: TaskStatus): void {
    if (!draggingTask.value) return
    event.preventDefault()
    overStatus.value = status
}

/**
 * El mouse sale de la columna. Si solo pasó a una tarjeta de adentro, sigue "encima".
 */
function onDragLeave(event: DragEvent, status: TaskStatus): void {
    const column = event.currentTarget as HTMLElement
    if (column.contains(event.relatedTarget as Node | null)) return
    if (overStatus.value === status) overStatus.value = null
}

/**
 * Suelta la tarjeta: si cambió de columna, le avisamos al padre.
 */
function onDrop(status: TaskStatus): void {
    const task = draggingTask.value
    onDragEnd()

    if (task && task.status !== status) emit('move', task, status)
}

/**
 * Pinta las columnas mientras se arrastra:
 * verde = se puede soltar ahí, rojo/apagada = transición no permitida.
 */
function dropZoneClass(status: TaskStatus): string {
    const task = draggingTask.value
    if (!task || task.status === status) return ''

    const allowed = canTransition(task.status, status)

    if (overStatus.value === status) {
        return allowed
            ? 'ring-2 ring-emerald-400 bg-emerald-50 dark:bg-emerald-950/40'
            : 'ring-2 ring-red-400 bg-red-50 dark:bg-red-950/40'
    }

    return allowed ? 'ring-2 ring-emerald-200 dark:ring-emerald-900' : 'opacity-50'
}
</script>

<template>
    <!-- Celular: columnas en fila con scroll horizontal. Pantalla grande (lg): 4 columnas -->
    <div class="-mx-4 flex snap-x gap-4 overflow-x-auto px-4 pb-2 lg:mx-0 lg:grid lg:grid-cols-4 lg:px-0">
        <section v-for="column in columns" :key="column.status"
            class="flex w-72 shrink-0 snap-start flex-col rounded-xl bg-slate-100 transition lg:w-auto dark:bg-slate-900"
            :class="dropZoneClass(column.status)" @dragover="onDragOver($event, column.status)"
            @dragleave="onDragLeave($event, column.status)" @drop.prevent="onDrop(column.status)">
            <!-- Encabezado de la columna -->
            <header class="flex items-center gap-2 px-3 pt-3 pb-2">
                <span class="h-2.5 w-2.5 rounded-full" :class="dotClasses[column.status]" />
                <h3 class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ column.label }}</h3>
                <span
                    class="ml-auto rounded-full bg-white px-2 py-0.5 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    {{ column.tasks.length }}
                </span>
            </header>

            <!-- Tarjetas -->
            <div class="flex min-h-32 flex-1 flex-col gap-2 p-3 pt-1">
                <TaskCard v-for="task in column.tasks" :key="task.id" :task="task" :updating="updatingIds.has(task.id)"
                    :draggable="!updatingIds.has(task.id)" @dragstart="onDragStart($event, task)" @dragend="onDragEnd"
                    @move="(status) => emit('move', task, status) " @open="emit('open', task)" />

                <p v-if="column.tasks.length === 0"
                    class="rounded-lg border-2 border-dashed border-slate-200 py-6 text-center text-xs text-slate-400 dark:border-slate-700">
                    Sin tareas
                </p>
            </div>
        </section>
    </div>
</template>