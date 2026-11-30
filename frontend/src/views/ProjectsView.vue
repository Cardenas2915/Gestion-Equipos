<script setup lang="ts">
/**
 * Listado de proyectos (solo admin): búsqueda con debounce, filtro por estado,
 * paginación, y crear / editar / eliminar.
 */
import { onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { Pencil, Plus, Search, Trash2 } from 'lucide-vue-next'
import { deleteProject, listProjects } from '@/services/projects'
import { getErrorMessage } from '@/services/errors'
import { useToastStore } from '@/stores/toast'
import { useDebouncedRef } from '@/composables/useDebouncedRef'
import { formatDate } from '@/utils/dates'
import { PROJECT_STATUS_COLORS, PROJECT_STATUS_OPTIONS } from '@/utils/taskStyles'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import BasePagination from '@/components/ui/BasePagination.vue'
import BaseSelect from '@/components/ui/BaseSelect.vue'
import BaseTable from '@/components/ui/BaseTable.vue'
import ProjectFormModal from '@/components/projects/ProjectFormModal.vue'
import type { Paginated, Project, ProjectStatus, TableColumn } from '@/types'

const router = useRouter()
const toast = useToastStore()

// ── Filtros ──
const search = ref('')
const debouncedSearch = useDebouncedRef(search, 400) // espera 400 ms sin teclear
const statusFilter = ref<ProjectStatus | null>(null)
const page = ref(1)

// ── Datos ──
const projects = ref<Project[]>([])
const meta = ref<Paginated<Project>['meta'] | null>(null)
const loading = ref(true)
const error = ref('')

// ── Modales ──
const formOpen = ref(false)
const editingProject = ref<Project | null>(null) // null = crear
const projectToDelete = ref<Project | null>(null)
const deleting = ref(false)

const columns: TableColumn[] = [
    { key: 'name', label: 'Proyecto' },
    { key: 'status', label: 'Estado' },
    { key: 'owner', label: 'Responsable', class: 'hidden md:table-cell' },
    { key: 'tasks_count', label: 'Tareas', class: 'hidden sm:table-cell text-center' },
    { key: 'created_at', label: 'Creado', class: 'hidden lg:table-cell' },
    { key: 'actions', label: '', class: 'w-24 text-right' },
]

// Número de la petición más reciente: si llegan respuestas viejas tarde, se ignoran
let lastRequestId = 0

/**
 * Pide la página actual de proyectos con los filtros aplicados.
 */
async function fetchProjects(): Promise<void> {
    const requestId = ++lastRequestId
    loading.value = true
    error.value = ''

    try {
        const data = await listProjects({
            search: debouncedSearch.value.trim() || undefined, // undefined = no se envía
            status: statusFilter.value ?? undefined,
            page: page.value,
            per_page: 10,
        })

        if (requestId !== lastRequestId) return // llegó una respuesta más nueva

        projects.value = data.data
        meta.value = data.meta
    } catch (e) {
        if (requestId === lastRequestId) error.value = getErrorMessage(e)
    } finally {
        if (requestId === lastRequestId) loading.value = false
    }
}

/**
 * Cambia de página (lo llama BasePagination).
 */
function goToPage(newPage: number): void {
    page.value = newPage
    fetchProjects()
}

// Si cambia la búsqueda (ya con debounce) o el estado → volver a la página 1 y recargar
watch([debouncedSearch, statusFilter], () => {
    page.value = 1
    fetchProjects()
})

/**
 * Limpia todos los filtros.
 */
function clearFilters(): void {
    search.value = ''
    statusFilter.value = null
}

// ── Crear / editar ──

/** Abre el modal vacío para crear. */
function openCreate(): void {
    editingProject.value = null
    formOpen.value = true
}

/** Abre el modal con los datos del proyecto para editar. */
function openEdit(project: Project): void {
    editingProject.value = project
    formOpen.value = true
}

/** Al guardar: cerramos el modal y recargamos la lista. */
function onSaved(): void {
    formOpen.value = false
    fetchProjects()
}

// ── Eliminar ──

/**
 * Elimina el proyecto seleccionado. Si era el último de la página, retrocede una página.
 */
async function confirmDelete(): Promise<void> {
    if (!projectToDelete.value) return

    deleting.value = true

    try {
        await deleteProject(projectToDelete.value.id)
        toast.success(`Proyecto "${projectToDelete.value.name}" eliminado.`)
        projectToDelete.value = null

        if (projects.value.length === 1 && page.value > 1) page.value--
        await fetchProjects()
    } catch (e) {
        toast.error(getErrorMessage(e))
    } finally {
        deleting.value = false
    }
}

/** Clic en una fila → detalle del proyecto (tablero de tareas). */
function openProject(project: Project): void {
    router.push({ name: 'project-detail', params: { id: project.id } })
}

onMounted(fetchProjects)
</script>

<template>
    <div class="space-y-5">
        <!-- Encabezado -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-900 dark:text-white">Proyectos</h2>
                <p class="text-sm text-slate-500">Crea, organiza y archiva los proyectos del equipo.</p>
            </div>
            <BaseButton @click="openCreate">
                <Plus class="h-4 w-4" /> Nuevo proyecto
            </BaseButton>
        </div>

        <!-- Filtros -->
        <div
            class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-[1fr_200px_auto] sm:items-end dark:border-slate-800 dark:bg-slate-900">
            <div class="relative">
                <BaseInput v-model="search" label="Buscar" placeholder="Nombre del proyecto…" class="[&_input]:pl-9" />
                <Search class="pointer-events-none absolute bottom-2.5 left-3 h-4 w-4 text-slate-400" />
            </div>
            <BaseSelect v-model="statusFilter" label="Estado" :options="PROJECT_STATUS_OPTIONS" placeholder="Todos" />
            <BaseButton variant="ghost" :disabled="!search && !statusFilter" @click="clearFilters">
                Limpiar
            </BaseButton>
        </div>

        <BaseAlert v-if="error" variant="error" title="No se pudieron cargar los proyectos">
            <p>{{ error }}</p>
            <BaseButton variant="secondary" size="sm" class="mt-3" @click="fetchProjects">Reintentar</BaseButton>
        </BaseAlert>

        <!-- Tabla -->
        <BaseTable :columns="columns" :rows="projects" :loading="loading"
            :empty-text="search || statusFilter ? 'Ningún proyecto coincide con los filtros.' : 'Aún no hay proyectos.'"
            @row-click="openProject">
            <template #cell-name="{ row }">
                <p class="font-medium text-slate-900 dark:text-white">{{ row.name }}</p>
                <p class="line-clamp-1 max-w-md text-xs text-slate-500">{{ row.description ?? 'Sin descripción' }}</p>
            </template>

            <template #cell-status="{ row }">
                <BaseBadge :color="PROJECT_STATUS_COLORS[row.status]">{{ row.status_label }}</BaseBadge>
            </template>

            <template #cell-owner="{ row }">{{ row.owner?.name ?? '—' }}</template>

            <template #cell-created_at="{ row }">{{ formatDate(row.created_at) }}</template>

            <!-- Acciones: @click.stop evita que el clic también abra el detalle (clic en la fila) -->
            <template #cell-actions="{ row }">
                <div class="flex justify-end gap-1">
                    <button
                        class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100 hover:text-brand-600 dark:hover:bg-slate-800"
                        title="Editar" @click.stop="openEdit(row)">
                        <Pencil class="h-4 w-4" />
                    </button>
                    <button
                        class="rounded-md p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950"
                        title="Eliminar" @click.stop="projectToDelete = row">
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>
            </template>
        </BaseTable>

        <BasePagination v-if="meta" :meta="meta" :disabled="loading" @change="goToPage" />

        <!-- Modal crear / editar -->
        <ProjectFormModal :open="formOpen" :project="editingProject" @close="formOpen = false" @saved="onSaved" />

        <!-- Modal confirmar eliminación -->
        <BaseModal :open="projectToDelete !== null" title="Eliminar proyecto" size="sm" @close="projectToDelete = null">
            <p class="text-sm text-slate-600 dark:text-slate-300">
                ¿Seguro que quieres eliminar <strong>{{ projectToDelete?.name }}</strong>? También se
                eliminarán sus <strong>{{ projectToDelete?.tasks_count ?? 0 }} tareas</strong>. Esta acción no
                se puede deshacer.
            </p>

            <template #footer>
                <BaseButton variant="secondary" :disabled="deleting" @click="projectToDelete = null">
                    Cancelar
                </BaseButton>
                <BaseButton variant="danger" :loading="deleting" @click="confirmDelete">Eliminar</BaseButton>
            </template>
        </BaseModal>
    </div>
</template>