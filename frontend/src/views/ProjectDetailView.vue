<script setup lang="ts">
/**
 * Detalle de un proyecto: encabezado con sus datos y tablero Kanban de sus tareas.
 * Mover una tarjeta cambia el estado en el backend (PATCH /tasks/{id}/status).
 */
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { ArrowLeft, Plus, Search } from 'lucide-vue-next'
import { getProject } from '@/services/projects'
import { changeTaskStatus, listTasks } from '@/services/tasks'
import { getErrorMessage } from '@/services/errors'
import { useToastStore } from '@/stores/toast'
import {
    canTransition,
    PROJECT_STATUS_COLORS,
    TASK_PRIORITY_OPTIONS,
    TASK_STATUS_LABELS,
    TASK_TRANSITIONS,
} from '@/utils/taskStyles'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseSelect from '@/components/ui/BaseSelect.vue'
import KanbanBoard from '@/components/tasks/KanbanBoard.vue'
import TaskModal from '@/components/tasks/TaskModal.vue'
import type { Project, Task, TaskPriority, TaskStatus } from '@/types'

const route = useRoute()
const toast = useToastStore()

// El id viene de la URL: /projects/3 → 3
const projectId = computed(() => Number(route.params.id))

// ── Datos ──
const project = ref<Project | null>(null)
const tasks = ref<Task[]>([])
const loading = ref(true)
const error = ref('')
const updatingIds = ref(new Set<number>()) // tareas guardándose ahora mismo

// ── Filtros (se aplican en el navegador, sobre las tareas ya cargadas) ──
const search = ref('')
const priorityFilter = ref<TaskPriority | null>(null)

/**
 * Tareas que cumplen los filtros (búsqueda por título y prioridad).
 */
const filteredTasks = computed(() => {
    const term = search.value.trim().toLowerCase()

    return tasks.value.filter(
        (task) =>
            (!term || task.title.toLowerCase().includes(term)) &&
            (!priorityFilter.value || task.priority === priorityFilter.value),
    )
})

/**
 * Porcentaje de tareas completadas (para la barra de progreso).
 */
const progress = computed(() => {
    if (tasks.value.length === 0) return 0
    const done = tasks.value.filter((task) => task.status === 'completada').length
    return Math.round((done / tasks.value.length) * 100)
})

/**
 * Carga el proyecto y sus tareas AL MISMO TIEMPO (Promise.all = 2 peticiones en paralelo).
 */
async function fetchData(): Promise<void> {
    loading.value = true
    error.value = ''

    try {
        const [projectData, tasksPage] = await Promise.all([
            getProject(projectId.value),
            listTasks({ project_id: projectId.value, per_page: 100 }),
        ])

        project.value = projectData
        tasks.value = tasksPage.data
    } catch (e) {
        error.value = getErrorMessage(e)
    } finally {
        loading.value = false
    }
}

/**
 * Reemplaza una tarea dentro de la lista (sin tocar las demás).
 */
function replaceTask(updated: Task): void {
    tasks.value = tasks.value.map((task) => (task.id === updated.id ? updated : task))
}

/**
 * Mueve una tarea a otro estado.
 * 1) Revisa en el navegador si la transición es válida (respuesta inmediata).
 * 2) "Actualización optimista": la tarjeta cambia de columna YA, sin esperar al servidor.
 * 3) Si el servidor responde error, la tarjeta vuelve a su columna y mostramos el motivo.
 */
async function moveTask(task: Task, newStatus: TaskStatus): Promise<void> {
    if (!canTransition(task.status, newStatus)) {
        const allowed = TASK_TRANSITIONS[task.status].map((s) => TASK_STATUS_LABELS[s]).join(' o ')
        toast.error(
            `No se puede pasar de ${TASK_STATUS_LABELS[task.status]} a ${TASK_STATUS_LABELS[newStatus]}. Desde aquí solo se permite: ${allowed}.`,
        )
        return
    }

    const previous = task // copia para poder deshacer
    replaceTask({ ...task, status: newStatus, status_label: TASK_STATUS_LABELS[newStatus] })
    updatingIds.value.add(task.id)

    try {
        const saved = await changeTaskStatus(task.id, newStatus)
        replaceTask(saved) // datos reales del servidor (ej. completed_at)
        toast.success(`"${saved.title}" pasó a ${saved.status_label}.`)
    } catch (e) {
        replaceTask(previous) // deshacer: vuelve a su columna
        toast.error(getErrorMessage(e))
    } finally {
        updatingIds.value.delete(task.id)
    }
}

// ── Modal de tarea ──
const modalOpen = ref(false)
const selectedTask = ref<Task | null>(null) // null = crear

/** Abre el modal vacío para crear una tarea. */
function openCreate(): void {
    selectedTask.value = null
    modalOpen.value = true
}

/** Clic en una tarjeta → abre el modal con esa tarea. */
function openTask(task: Task): void {
    selectedTask.value = task
    modalOpen.value = true
}

/**
 * Al guardar en el modal: si la tarea ya estaba, se reemplaza; si es nueva, se agrega.
 */
function onTaskSaved(saved: Task): void {
    const exists = tasks.value.some((task) => task.id === saved.id)
    tasks.value = exists ? tasks.value.map((t) => (t.id === saved.id ? saved : t)) : [saved, ...tasks.value]
    modalOpen.value = false
}

/** Al eliminar en el modal: quitamos la tarjeta del tablero. */
function onTaskDeleted(taskId: number): void {
    tasks.value = tasks.value.filter((task) => task.id !== taskId)
    modalOpen.value = false
}

/**
 * Al comentar: sumamos 1 al contador de la tarjeta (y del modal) sin recargar.
 */
function onCommented(taskId: number): void {
    tasks.value = tasks.value.map((task) =>
        task.id === taskId ? { ...task, comments_count: (task.comments_count ?? 0) + 1 } : task,
    )
    if (selectedTask.value?.id === taskId) {
        selectedTask.value = tasks.value.find((task) => task.id === taskId) ?? null
    }
}

onMounted(fetchData)
</script>

<template>
    <div class="space-y-5">
        <RouterLink :to="{ name: 'projects' }"
            class="inline-flex items-center gap-1 text-sm font-medium text-slate-500 hover:text-brand-600">
            <ArrowLeft class="h-4 w-4" /> Volver a proyectos
        </RouterLink>

        <!-- Error al cargar -->
        <BaseAlert v-if="error" variant="error" title="No se pudo cargar el proyecto">
            <p>{{ error }}</p>
            <BaseButton variant="secondary" size="sm" class="mt-3" @click="fetchData">Reintentar</BaseButton>
        </BaseAlert>

        <!-- Cargando: esqueleto del encabezado y de las 4 columnas -->
        <template v-else-if="loading">
            <div class="h-28 animate-pulse rounded-xl bg-slate-200 dark:bg-slate-800" />
            <div class="grid gap-4 lg:grid-cols-4">
                <div v-for="n in 4" :key="n" class="h-64 animate-pulse rounded-xl bg-slate-200 dark:bg-slate-800" />
            </div>
        </template>

        <template v-else-if="project">
            <!-- Encabezado del proyecto -->
            <div
                class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-xl font-semibold text-slate-900 dark:text-white">{{ project.name }}</h2>
                    <BaseBadge :color="PROJECT_STATUS_COLORS[project.status]">{{ project.status_label }}</BaseBadge>

                    <!-- El backend solo permite crear tareas en proyectos activos -->
                    <BaseButton class="ml-auto" :disabled="project.status !== 'activo'"
                        :title="project.status !== 'activo' ? 'El proyecto está archivado' : ''" @click="openCreate">
                        <Plus class="h-4 w-4" /> Nueva tarea
                    </BaseButton>
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ project.description ?? 'Sin descripción' }}</p>

                <!-- Progreso -->
                <div class="mt-4 flex items-center gap-3">
                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        <div class="h-full rounded-full bg-emerald-500 transition-all"
                            :style="{ width: `${progress}%` }" />
                    </div>
                    <span class="text-sm text-slate-600 dark:text-slate-400">
                        {{ progress }}% completado · {{ tasks.length }} tareas
                    </span>
                </div>
            </div>

            <!-- Filtros del tablero -->
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="relative sm:w-72">
                    <BaseInput v-model="search" label="Buscar tarea" placeholder="Título…" class="[&_input]:pl-9" />
                    <Search class="pointer-events-none absolute bottom-2.5 left-3 h-4 w-4 text-slate-400" />
                </div>
                <div class="sm:w-48">
                    <BaseSelect v-model="priorityFilter" label="Prioridad" :options="TASK_PRIORITY_OPTIONS"
                        placeholder="Todas" />
                </div>
                <p class="text-xs text-slate-500 sm:ml-auto sm:pb-2">
                    Arrastra las tarjetas entre columnas para cambiar su estado.
                </p>
            </div>

            <!-- Tablero -->
            <KanbanBoard :tasks="filteredTasks" :updating-ids="updatingIds" @move="moveTask" @open="openTask" />

            <!-- Modal de tarea (crear / ver / editar / comentar / actividad) -->
            <TaskModal :open="modalOpen" :task="selectedTask" :project-id="project.id" @close="modalOpen = false"
                @saved="onTaskSaved" @deleted="onTaskDeleted" @commented="onCommented" />
        </template>
    </div>
</template>