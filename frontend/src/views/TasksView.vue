<script setup lang="ts">
/**
 * Listado de tareas con búsqueda (debounce), filtros y paginación.
 * - Admin: ve TODAS las tareas y puede filtrar por proyecto y responsable.
 * - Member: ve solo las suyas ("Mis tareas"); el backend ya las filtra.
 * Clic en una fila → abre el modal de la tarea. "Mover a…" cambia el estado sin abrirlo.
 */
import { computed, onMounted, ref, watch } from 'vue'
import { listProjects } from '@/services/projects'
import { changeTaskStatus, listTasks } from '@/services/tasks'
import { listUsers } from '@/services/users'
import { getErrorMessage } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { useDebouncedRef } from '@/composables/useDebouncedRef'
import { dueLabel } from '@/utils/dates'
import { FileSpreadsheet, FileText, LoaderCircle, Search } from 'lucide-vue-next'
import { exportTasksToCsv, exportTasksToExcel, fetchAllTasks } from '@/utils/exportTasks'
import {
    TASK_PRIORITY_COLORS,
    TASK_PRIORITY_OPTIONS,
    TASK_STATUS_COLORS,
    TASK_STATUS_LABELS,
    TASK_STATUS_OPTIONS,
    TASK_TRANSITIONS,
} from '@/utils/taskStyles'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BasePagination from '@/components/ui/BasePagination.vue'
import BaseSelect from '@/components/ui/BaseSelect.vue'
import BaseTable from '@/components/ui/BaseTable.vue'
import UserAvatar from '@/components/ui/UserAvatar.vue'
import TaskModal from '@/components/tasks/TaskModal.vue'
import type { Paginated, SelectOption, TableColumn, Task, TaskPriority, TaskStatus } from '@/types'

const auth = useAuthStore()
const toast = useToastStore()

// ── Filtros ──
const search = ref('')
const debouncedSearch = useDebouncedRef(search, 400)
const statusFilter = ref<TaskStatus | null>(null)
const priorityFilter = ref<TaskPriority | null>(null)
const projectFilter = ref<number | null>(null) // solo admin
const assigneeFilter = ref<number | null>(null) // solo admin
const page = ref(1)

// Opciones de proyecto y responsable (solo se cargan para el admin)
const projectOptions = ref<SelectOption<number>[]>([])
const userOptions = ref<SelectOption<number>[]>([])

// ── Datos ──
const tasks = ref<Task[]>([])
const meta = ref<Paginated<Task>['meta'] | null>(null)
const loading = ref(true)
const error = ref('')
const updatingIds = ref(new Set<number>())

// ── Modal ──
const modalOpen = ref(false)
const selectedTask = ref<Task | null>(null)

const hasFilters = computed(
    () =>
        !!search.value ||
        !!statusFilter.value ||
        !!priorityFilter.value ||
        projectFilter.value !== null ||
        assigneeFilter.value !== null,
)

/**
 * Columnas de la tabla. "Responsable" solo tiene sentido para el admin
 * (el member ya sabe que todas son suyas).
 */
const columns = computed<TableColumn[]>(() => [
    { key: 'title', label: 'Tarea' },
    { key: 'status', label: 'Estado' },
    { key: 'priority', label: 'Prioridad', class: 'hidden sm:table-cell' },
    ...(auth.isAdmin ? [{ key: 'assignee', label: 'Responsable', class: 'hidden lg:table-cell' }] : []),
    { key: 'due_date', label: 'Fecha límite', class: 'hidden md:table-cell' },
    { key: 'actions', label: 'Cambiar estado', class: 'w-44' },
])

let lastRequestId = 0 // protege contra respuestas que llegan desordenadas

/**
 * Pide la página actual de tareas con los filtros aplicados.
 */
/**
 * Filtros activos en el formato que espera la API (lo usan el listado y la exportación).
 */
const activeFilters = computed(() => ({
    search: debouncedSearch.value.trim() || undefined,
    status: statusFilter.value ?? undefined,
    priority: priorityFilter.value ?? undefined,
    project_id: projectFilter.value ?? undefined,
    assigned_to: assigneeFilter.value ?? undefined,
}))

/**
 * Pide la página actual de tareas con los filtros aplicados.
 */
async function fetchTasks(): Promise<void> {
    const requestId = ++lastRequestId
    loading.value = true
    error.value = ''

    try {
        const data = await listTasks({ ...activeFilters.value, page: page.value, per_page: 10 })

        if (requestId !== lastRequestId) return

        tasks.value = data.data
        meta.value = data.meta
    } catch (e) {
        if (requestId === lastRequestId) error.value = getErrorMessage(e)
    } finally {
        if (requestId === lastRequestId) loading.value = false
    }
}

/**
 * Carga las opciones de los filtros de admin (proyectos y usuarios) en paralelo.
 */
async function loadAdminOptions(): Promise<void> {
    try {
        const [projectsPage, users] = await Promise.all([listProjects({ per_page: 100 }), listUsers()])
        projectOptions.value = projectsPage.data.map((p) => ({ value: p.id, label: p.name }))
        userOptions.value = users.map((u) => ({ value: u.id, label: u.name }))
    } catch (e) {
        toast.error(getErrorMessage(e))
    }
}

/** Cambia de página (lo llama BasePagination). */
function goToPage(newPage: number): void {
    page.value = newPage
    fetchTasks()
}

// Cualquier filtro cambia → volver a la página 1 y recargar
watch([debouncedSearch, statusFilter, priorityFilter, projectFilter, assigneeFilter], () => {
    page.value = 1
    fetchTasks()
})

/** Limpia todos los filtros. */
function clearFilters(): void {
    search.value = ''
    statusFilter.value = null
    priorityFilter.value = null
    projectFilter.value = null
    assigneeFilter.value = null
}

/** Reemplaza una tarea en la tabla sin recargar. */
function replaceTask(updated: Task): void {
    tasks.value = tasks.value.map((task) => (task.id === updated.id ? updated : task))
}

/**
 * "Mover a…" de una fila: cambia el estado en el backend.
 * Si hay filtro de estado y la tarea ya no lo cumple, recargamos para que salga de la lista.
 */
async function onStatusSelect(task: Task, event: Event): Promise<void> {
    const select = event.target as HTMLSelectElement
    const newStatus = select.value as TaskStatus
    select.value = ''
    if (!newStatus) return

    updatingIds.value.add(task.id)
    try {
        const saved = await changeTaskStatus(task.id, newStatus)
        toast.success(`"${saved.title}" pasó a ${saved.status_label}.`)

        if (statusFilter.value && saved.status !== statusFilter.value) await fetchTasks()
        else replaceTask(saved)
    } catch (e) {
        toast.error(getErrorMessage(e))
    } finally {
        updatingIds.value.delete(task.id)
    }
}

// ── Modal ──

/** Clic en una fila → abrir la tarea. */
function openTask(task: Task): void {
    selectedTask.value = task
    modalOpen.value = true
}

/** Al guardar en el modal: actualizamos la fila. */
function onTaskSaved(saved: Task): void {
    replaceTask(saved)
    modalOpen.value = false
}

/** Al eliminar: recargamos (puede cambiar la paginación). */
function onTaskDeleted(): void {
    modalOpen.value = false
    if (tasks.value.length === 1 && page.value > 1) page.value--
    fetchTasks()
}

/** Al comentar: +1 al contador de la tarea. */
function onCommented(taskId: number): void {
    tasks.value = tasks.value.map((task) =>
        task.id === taskId ? { ...task, comments_count: (task.comments_count ?? 0) + 1 } : task,
    )
    if (selectedTask.value?.id === taskId) {
        selectedTask.value = tasks.value.find((task) => task.id === taskId) ?? null
    }
}

// ── Exportar ──
const exporting = ref<'csv' | 'xlsx' | null>(null) // qué formato se está generando

/**
 * Exporta TODAS las tareas que cumplen los filtros 
 */
async function exportTasks(format: 'csv' | 'xlsx'): Promise<void> {
    exporting.value = format
    try {
        const all = await fetchAllTasks(activeFilters.value)

        if (all.length === 0) {
            toast.info('No hay tareas para exportar con los filtros actuales.')
            return
        }

        if (format === 'csv') exportTasksToCsv(all)
        else await exportTasksToExcel(all)

        toast.success(`Se exportaron ${all.length} tareas.`)
    } catch (e) {
        toast.error(getErrorMessage(e))
    } finally {
        exporting.value = null
    }
}


onMounted(() => {
    fetchTasks()
    if (auth.isAdmin) loadAdminOptions()
})
</script>

<template>
    <div class="space-y-5">
        <!-- Encabezado -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900 dark:text-white">
                    {{ auth.isAdmin ? 'Todas las tareas' : 'Mis tareas' }}
                </h2>
                <p class="text-sm text-slate-500">
                    {{
                        auth.isAdmin
                            ? 'Tareas de todos los proyectos. Haz clic en una para ver el detalle.'
                            : 'Tareas asignadas a ti. Haz clic en una para ver el detalle o comentar.'
                    }}
                </p>
            </div>

            <!-- Exportar (respeta los filtros aplicados) -->
            <div class="flex gap-2">
                <BaseButton variant="secondary" size="sm" :loading="exporting === 'csv'" :disabled="exporting !== null"
                    @click="exportTasks('csv')">
                    <FileText class="h-4 w-4" /> CSV
                </BaseButton>
                <BaseButton variant="secondary" size="sm" :loading="exporting === 'xlsx'" :disabled="exporting !== null"
                    @click="exportTasks('xlsx')">
                    <FileSpreadsheet class="h-4 w-4" /> Excel
                </BaseButton>
            </div>
        </div>

        <!-- Filtros -->
        <div
            class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-6 lg:items-end dark:border-slate-800 dark:bg-slate-900">
            <div class="relative sm:col-span-2">
                <BaseInput v-model="search" label="Buscar" placeholder="Título o descripción…" class="[&_input]:pl-9" />
                <Search class="pointer-events-none absolute bottom-2.5 left-3 h-4 w-4 text-slate-400" />
            </div>
            <BaseSelect v-model="statusFilter" label="Estado" :options="TASK_STATUS_OPTIONS" placeholder="Todos" />
            <BaseSelect v-model="priorityFilter" label="Prioridad" :options="TASK_PRIORITY_OPTIONS"
                placeholder="Todas" />

            <!-- Solo admin -->
            <template v-if="auth.isAdmin">
                <BaseSelect v-model="projectFilter" label="Proyecto" :options="projectOptions" placeholder="Todos" />
                <BaseSelect v-model="assigneeFilter" label="Responsable" :options="userOptions" placeholder="Todos" />
            </template>

            <BaseButton variant="ghost" :disabled="!hasFilters" @click="clearFilters">Limpiar</BaseButton>
        </div>

        <BaseAlert v-if="error" variant="error" title="No se pudieron cargar las tareas">
            <p>{{ error }}</p>
            <BaseButton variant="secondary" size="sm" class="mt-3" @click="fetchTasks">Reintentar</BaseButton>
        </BaseAlert>

        <!-- Tabla -->
        <BaseTable :columns="columns" :rows="tasks" :loading="loading"
            :empty-text="hasFilters ? 'Ninguna tarea coincide con los filtros.' : 'No hay tareas todavía.'"
            @row-click="openTask">
            <template #cell-title="{ row }">
                <p class="font-medium text-slate-900 dark:text-white">{{ row.title }}</p>
                <p class="text-xs text-slate-500">{{ row.project?.name ?? 'Sin proyecto' }}</p>
            </template>

            <template #cell-status="{ row }">
                <BaseBadge :color="TASK_STATUS_COLORS[row.status]">{{ row.status_label }}</BaseBadge>
            </template>

            <template #cell-priority="{ row }">
                <BaseBadge :color="TASK_PRIORITY_COLORS[row.priority]">{{ row.priority_label }}</BaseBadge>
            </template>

            <template #cell-assignee="{ row }">
                <div v-if="row.assignee" class="flex items-center gap-2">
                    <UserAvatar :name="row.assignee.name" size="sm" />
                    <span class="truncate">{{ row.assignee.name }}</span>
                </div>
                <span v-else class="italic text-slate-400">Sin asignar</span>
            </template>

            <template #cell-due_date="{ row }">
                <span :class="row.is_overdue ? 'font-medium text-red-600' : ''">
                    {{ row.status === 'completada' ? '—' : dueLabel(row.due_date) }}
                </span>
            </template>

            <!-- Cambiar estado sin abrir el modal (@click.stop: no dispara el clic de la fila) -->
            <template #cell-actions="{ row }">
                <div class="flex items-center gap-2" @click.stop>
                    <select
                        class="w-full rounded-md border border-slate-200 bg-slate-50 px-2 py-1 text-xs text-slate-600 outline-none focus:border-brand-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
                        :disabled="updatingIds.has(row.id)" aria-label="Cambiar estado"
                        @change="onStatusSelect(row, $event)">
                        <option value="">Mover a…</option>
                        <option v-for="status in TASK_TRANSITIONS[row.status]" :key="status" :value="status">
                            {{ TASK_STATUS_LABELS[status] }}
                        </option>
                    </select>
                    <LoaderCircle v-if="updatingIds.has(row.id)" class="h-4 w-4 shrink-0 animate-spin text-brand-500" />
                </div>
            </template>
        </BaseTable>

        <BasePagination v-if="meta" :meta="meta" :disabled="loading" @change="goToPage" />

        <!-- Mismo modal del tablero (aquí solo para ver / editar, no para crear) -->
        <TaskModal :open="modalOpen" :task="selectedTask" :project-id="selectedTask?.project?.id ?? 0"
            @close="modalOpen = false" @saved="onTaskSaved" @deleted="onTaskDeleted" @commented="onCommented" />
    </div>
</template>