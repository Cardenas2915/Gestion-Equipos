<script setup lang="ts">
/**
 * Formulario para CREAR o EDITAR una tarea.
 * - task = null  → crear (en el proyecto projectId)
 * - task = {...} → editar
 * Solo el admin ve "Asignar a" (el backend prohíbe que un member reasigne).
 */
import { computed, onMounted, reactive, ref } from 'vue'
import { createTask, updateTask } from '@/services/tasks'
import { listUsers } from '@/services/users'
import { getErrorMessage, getValidationErrors } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { TASK_PRIORITY_OPTIONS } from '@/utils/taskStyles'
import { todayISO } from '@/utils/dates'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseSelect from '@/components/ui/BaseSelect.vue'
import BaseTextarea from '@/components/ui/BaseTextarea.vue'
import type { SelectOption, Task, TaskPayload, TaskPriority } from '@/types'

const props = defineProps<{
    task: Task | null
    projectId: number // proyecto al que pertenece la tarea nueva
}>()

const emit = defineEmits<{
    saved: [task: Task]
    cancel: []
}>()

type Field = 'title' | 'description' | 'priority' | 'due_date' | 'assigned_to'
type FormErrors = Partial<Record<Field, string>>

const auth = useAuthStore()
const toast = useToastStore()

const isEdit = computed(() => props.task !== null)

// El formulario se llena UNA vez al crearse el componente
// (el modal lo crea de nuevo cada vez que se abre).
const form = reactive<{
    title: string
    description: string
    priority: TaskPriority | null
    due_date: string
    assigned_to: number | null
}>({
    title: props.task?.title ?? '',
    description: props.task?.description ?? '',
    priority: props.task?.priority ?? 'media',
    due_date: props.task?.due_date ?? '',
    assigned_to: props.task?.assignee?.id ?? null,
})

const errors = ref<FormErrors>({})
const generalError = ref('')
const saving = ref(false)

// Opciones de "Asignar a" (se cargan solo si es admin)
const userOptions = ref<SelectOption<number>[]>([])
const loadingUsers = ref(false)

/**
 * Carga la lista de usuarios para el selector "Asignar a".
 */
async function loadUsers(): Promise<void> {
    loadingUsers.value = true
    try {
        const users = await listUsers()
        userOptions.value = users.map((user) => ({ value: user.id, label: user.name }))
    } catch (e) {
        toast.error(getErrorMessage(e))
    } finally {
        loadingUsers.value = false
    }
}

/**
 * Validación del lado del cliente (las mismas reglas que Store/UpdateTaskRequest).
 */
function validate(): boolean {
    const newErrors: FormErrors = {}

    if (!form.title.trim()) newErrors.title = 'El título es obligatorio.'
    else if (form.title.trim().length > 255) newErrors.title = 'El título no puede superar los 255 caracteres.'

    if (!form.description.trim()) newErrors.description = 'La descripción es obligatoria.'
    else if (form.description.length > 5000)
        newErrors.description = 'La descripción no puede superar los 5000 caracteres.'

    if (!form.priority) newErrors.priority = 'Selecciona una prioridad.'

    // Al crear, la fecha no puede ser del pasado ('AAAA-MM-DD' se puede comparar como texto)
    if (!isEdit.value && form.due_date && form.due_date < todayISO()) {
        newErrors.due_date = 'La fecha límite no puede ser anterior a hoy.'
    }

    errors.value = newErrors
    return Object.keys(newErrors).length === 0
}

/**
 * Arma los datos a enviar. Un member NO envía assigned_to (el backend lo prohíbe).
 */
function buildPayload(): TaskPayload {
    const payload: TaskPayload = {
        title: form.title.trim(),
        description: form.description.trim(),
        priority: form.priority ?? undefined,
        due_date: form.due_date || null,
    }

    if (auth.isAdmin) payload.assigned_to = form.assigned_to
    if (!isEdit.value) payload.project_id = props.projectId

    return payload
}

/**
 * Guarda la tarea (crea o actualiza) y avisa al padre.
 */
async function handleSubmit(): Promise<void> {
    generalError.value = ''
    if (!validate()) return

    saving.value = true

    try {
        const saved = props.task
            ? await updateTask(props.task.id, buildPayload())
            : await createTask(buildPayload())

        toast.success(isEdit.value ? 'Tarea actualizada correctamente.' : 'Tarea creada correctamente.')
        emit('saved', saved)
    } catch (e) {
        errors.value = getValidationErrors(e)
        generalError.value = getErrorMessage(e)
    } finally {
        saving.value = false
    }
}

onMounted(() => {
    if (auth.isAdmin) loadUsers()
})
</script>

<template>
    <form class="space-y-4" novalidate @submit.prevent="handleSubmit">
        <BaseAlert v-if="generalError" variant="error">{{ generalError }}</BaseAlert>

        <BaseInput v-model="form.title" label="Título" placeholder="Ej: Diseñar el logo" required
            :error="errors.title" />

        <BaseTextarea v-model="form.description" label="Descripción" placeholder="¿Qué hay que hacer?" required
            :rows="4" :maxlength="5000" :error="errors.description" />

        <div class="grid gap-4 sm:grid-cols-2">
            <BaseSelect v-model="form.priority" label="Prioridad" :options="TASK_PRIORITY_OPTIONS" required
                :error="errors.priority" />
            <BaseInput v-model="form.due_date" type="date" label="Fecha límite" :error="errors.due_date" />
        </div>

        <BaseSelect v-if="auth.isAdmin" v-model="form.assigned_to" label="Asignar a" :options="userOptions"
            :placeholder="loadingUsers ? 'Cargando usuarios…' : 'Sin asignar'" :disabled="loadingUsers"
            :error="errors.assigned_to" />

        <div class="flex justify-end gap-3 pt-2">
            <BaseButton variant="secondary" :disabled="saving" @click="emit('cancel')">Cancelar</BaseButton>
            <BaseButton type="submit" :loading="saving">{{ isEdit ? 'Guardar cambios' : 'Crear tarea' }}</BaseButton>
        </div>
    </form>
</template>