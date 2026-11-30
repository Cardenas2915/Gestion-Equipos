<script setup lang="ts">
/**
 * Modal de tarea con 3 pestañas: Detalles (formulario), Comentarios y Actividad.
 * - task = null  → crear tarea (solo se muestra el formulario)
 * - task = {...} → ver / editar tarea, comentar, ver historial y (admin) eliminar
 */
import { computed, ref, watch } from 'vue'
import { ClipboardList, History, MessageSquare, Trash2 } from 'lucide-vue-next'
import { deleteTask } from '@/services/tasks'
import { getErrorMessage } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { formatDateTime } from '@/utils/dates'
import { TASK_STATUS_COLORS } from '@/utils/taskStyles'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import TaskActivity from '@/components/tasks/TaskActivity.vue'
import TaskComments from '@/components/tasks/TaskComments.vue'
import TaskForm from '@/components/tasks/TaskForm.vue'
import type { Task } from '@/types'

const props = defineProps<{
    open: boolean
    task: Task | null
    projectId: number
}>()

const emit = defineEmits<{
    close: []
    saved: [task: Task]
    deleted: [taskId: number]
    commented: [taskId: number]
}>()

type Tab = 'details' | 'comments' | 'activity'

const auth = useAuthStore()
const toast = useToastStore()

const activeTab = ref<Tab>('details')
const confirmingDelete = ref(false)
const deleting = ref(false)

const tabs = computed(() => [
    { id: 'details' as const, label: 'Detalles', icon: ClipboardList },
    { id: 'comments' as const, label: `Comentarios (${props.task?.comments_count ?? 0})`, icon: MessageSquare },
    { id: 'activity' as const, label: 'Actividad', icon: History },
])

/**
 * Cada vez que se abre: volvemos a la pestaña "Detalles" y cerramos la confirmación de borrado.
 */
watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) return
        activeTab.value = 'details'
        confirmingDelete.value = false
    },
)

/**
 * Elimina la tarea (solo admin) y avisa al padre.
 */
async function handleDelete(): Promise<void> {
    if (!props.task) return

    deleting.value = true
    try {
        await deleteTask(props.task.id)
        toast.success(`Tarea "${props.task.title}" eliminada.`)
        emit('deleted', props.task.id)
    } catch (e) {
        toast.error(getErrorMessage(e))
    } finally {
        deleting.value = false
        confirmingDelete.value = false
    }
}
</script>

<template>
    <BaseModal :open="open" :title="task ? task.title : 'Nueva tarea'" size="lg" @close="emit('close')">
        <!-- ── Crear: solo el formulario ── -->
        <TaskForm v-if="!task" :task="null" :project-id="projectId" @saved="emit('saved', $event)"
            @cancel="emit('close')" />

        <!-- ── Ver / editar ── -->
        <template v-else>
            <!-- Resumen -->
            <div class="mb-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-slate-500">
                <BaseBadge :color="TASK_STATUS_COLORS[task.status]">{{ task.status_label }}</BaseBadge>
                <span>Creada: {{ formatDateTime(task.created_at) }}</span>
                <span v-if="task.completed_at">Completada: {{ formatDateTime(task.completed_at) }}</span>
            </div>

            <!-- Pestañas -->
            <nav class="mb-5 flex gap-1 border-b border-slate-200 dark:border-slate-800">
                <button v-for="tab in tabs" :key="tab.id" type="button"
                    class="-mb-px inline-flex items-center gap-1.5 border-b-2 px-3 py-2 text-sm font-medium transition"
                    :class="activeTab === tab.id
                            ? 'border-brand-600 text-brand-600'
                            : 'border-transparent text-slate-500 hover:text-slate-700 dark:hover:text-slate-300'
                        " @click="activeTab = tab.id">
                    <component :is="tab.icon" class="h-4 w-4" />
                    {{ tab.label }}
                </button>
            </nav>

            <!-- Contenido de la pestaña activa (v-if: se crea al entrar, así siempre carga datos frescos) -->
            <TaskForm v-if="activeTab === 'details'" :task="task" :project-id="projectId" @saved="emit('saved', $event)"
                @cancel="emit('close')" />
            <TaskComments v-else-if="activeTab === 'comments'" :task-id="task.id" @added="emit('commented', task.id)" />
            <TaskActivity v-else :task-id="task.id" />
        </template>

        <!-- Pie: eliminar (solo admin, solo al editar) -->
        <template v-if="task && auth.isAdmin" #footer>
            <div class="flex w-full items-center justify-between gap-3">
                <template v-if="!confirmingDelete">
                    <BaseButton variant="ghost" size="sm" class="text-red-600" @click="confirmingDelete = true">
                        <Trash2 class="h-4 w-4" /> Eliminar tarea
                    </BaseButton>
                </template>
                <template v-else>
                    <p class="text-sm text-slate-600 dark:text-slate-300">¿Eliminar esta tarea?</p>
                    <div class="flex gap-2">
                        <BaseButton variant="secondary" size="sm" :disabled="deleting"
                            @click="confirmingDelete = false">
                            Cancelar
                        </BaseButton>
                        <BaseButton variant="danger" size="sm" :loading="deleting" @click="handleDelete">Sí, eliminar
                        </BaseButton>
                    </div>
                </template>
            </div>
        </template>
    </BaseModal>
</template>