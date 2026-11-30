<script setup lang="ts">
/**
 * Modal con el formulario para CREAR o EDITAR un proyecto.
 * - project = null  → modo creación
 * - project = {...} → modo edición (el formulario se llena con sus datos)
 */
import { computed, reactive, ref, watch } from 'vue'
import { createProject, updateProject } from '@/services/projects'
import { getErrorMessage, getValidationErrors } from '@/services/errors'
import { useToastStore } from '@/stores/toast'
import { PROJECT_STATUS_OPTIONS } from '@/utils/taskStyles'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import BaseSelect from '@/components/ui/BaseSelect.vue'
import BaseTextarea from '@/components/ui/BaseTextarea.vue'
import type { Project, ProjectPayload, ProjectStatus } from '@/types'

const props = defineProps<{
    open: boolean
    project: Project | null
}>()

const emit = defineEmits<{
    close: []
    saved: [project: Project]
}>()

type FormErrors = Partial<Record<'name' | 'description' | 'status', string>>

const toast = useToastStore()

const form = reactive<{ name: string; description: string; status: ProjectStatus | null }>({
    name: '',
    description: '',
    status: 'activo',
})
const errors = ref<FormErrors>({})
const generalError = ref('')
const saving = ref(false)

const isEdit = computed(() => props.project !== null)

/**
 * Cada vez que se ABRE el modal, llenamos el formulario:
 * con los datos del proyecto (editar) o vacío (crear).
 */
watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) return

        form.name = props.project?.name ?? ''
        form.description = props.project?.description ?? ''
        form.status = props.project?.status ?? 'activo'
        errors.value = {}
        generalError.value = ''
    },
)

/**
 * Validación del lado del cliente (las mismas reglas que StoreProjectRequest).
 */
function validate(): boolean {
    const newErrors: FormErrors = {}

    if (!form.name.trim()) {
        newErrors.name = 'El nombre del proyecto es obligatorio.'
    } else if (form.name.trim().length > 255) {
        newErrors.name = 'El nombre no puede superar los 255 caracteres.'
    }

    if (form.description.length > 5000) {
        newErrors.description = 'La descripción no puede superar los 5000 caracteres.'
    }

    if (!form.status) {
        newErrors.status = 'Selecciona un estado.'
    }

    errors.value = newErrors
    return Object.keys(newErrors).length === 0
}

/**
 * Guarda el proyecto (crea o actualiza según el modo) y avisa al padre.
 */
async function handleSubmit(): Promise<void> {
    generalError.value = ''
    if (!validate()) return

    saving.value = true

    const payload: ProjectPayload = {
        name: form.name.trim(),
        description: form.description.trim() || null,
        status: form.status ?? undefined,
    }

    try {
        const saved = props.project
            ? await updateProject(props.project.id, payload)
            : await createProject(payload)

        toast.success(isEdit.value ? 'Proyecto actualizado correctamente.' : 'Proyecto creado correctamente.')
        emit('saved', saved)
    } catch (error) {
        errors.value = getValidationErrors(error)
        generalError.value = getErrorMessage(error)
    } finally {
        saving.value = false
    }
}
</script>

<template>
    <BaseModal :open="open" :title="isEdit ? 'Editar proyecto' : 'Nuevo proyecto'" @close="emit('close')">
        <BaseAlert v-if="generalError" variant="error" class="mb-4">{{ generalError }}</BaseAlert>

        <!-- id="project-form": el botón Guardar está en el pie del modal (fuera del form) y lo enlaza con form="project-form" -->
        <form id="project-form" class="space-y-4" novalidate @submit.prevent="handleSubmit">
            <BaseInput v-model="form.name" label="Nombre" placeholder="Ej: Rediseño del sitio web" required
                :error="errors.name" />

            <BaseTextarea v-model="form.description" label="Descripción" placeholder="¿De qué trata el proyecto?"
                :rows="4" :maxlength="5000" :error="errors.description" />

            <BaseSelect v-model="form.status" label="Estado" :options="PROJECT_STATUS_OPTIONS" required
                :error="errors.status" />
        </form>

        <template #footer>
            <BaseButton variant="secondary" :disabled="saving" @click="emit('close')">Cancelar</BaseButton>
            <BaseButton type="submit" form="project-form" :loading="saving">
                {{ isEdit ? 'Guardar cambios' : 'Crear proyecto' }}
            </BaseButton>
        </template>
    </BaseModal>
</template>