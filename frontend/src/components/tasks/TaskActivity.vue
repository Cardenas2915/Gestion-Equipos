<script setup lang="ts">
/**
 * Historial de actividad de una tarea en forma de línea de tiempo:
 * "Administrador cambió el estado de Pendiente → En progreso · hace 5 min".
 */
import { onMounted, ref } from 'vue'
import { ArrowRight, History } from 'lucide-vue-next'
import { listTaskActivity } from '@/services/tasks'
import { getErrorMessage } from '@/services/errors'
import { formatDateTime, timeAgo } from '@/utils/dates'
import { TASK_STATUS_COLORS } from '@/utils/taskStyles'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import type { ActivityLog } from '@/types'

const props = defineProps<{ taskId: number }>()

const logs = ref<ActivityLog[]>([])
const loading = ref(true)
const error = ref('')

/**
 * Carga el historial de la tarea.
 */
async function fetchActivity(): Promise<void> {
    loading.value = true
    error.value = ''
    try {
        logs.value = await listTaskActivity(props.taskId)
    } catch (e) {
        error.value = getErrorMessage(e)
    } finally {
        loading.value = false
    }
}

onMounted(fetchActivity)
</script>

<template>
    <div>
        <BaseAlert v-if="error" variant="error">{{ error }}</BaseAlert>

        <div v-else-if="loading" class="space-y-3">
            <div v-for="n in 3" :key="n" class="h-12 animate-pulse rounded-lg bg-slate-100 dark:bg-slate-800" />
        </div>

        <div v-else-if="logs.length === 0" class="py-6 text-center text-sm text-slate-500">
            <History class="mx-auto mb-2 h-6 w-6 text-slate-300" />
            Esta tarea aún no ha cambiado de estado.
        </div>

        <!-- Línea de tiempo: una raya vertical a la izquierda y un punto por cada cambio -->
        <ol v-else class="relative space-y-5 border-l border-slate-200 pl-6 dark:border-slate-700">
            <li v-for="log in logs" :key="log.id" class="relative">
                <span
                    class="absolute top-1.5 -left-[29px] h-2.5 w-2.5 rounded-full bg-brand-500 ring-4 ring-white dark:ring-slate-900" />
                <p class="text-sm text-slate-700 dark:text-slate-300">
                    <span class="font-medium text-slate-900 dark:text-white">{{ log.user?.name ?? 'Sistema' }}</span>
                    cambió el estado
                </p>
                <div class="mt-1.5 flex flex-wrap items-center gap-2">
                    <BaseBadge v-if="log.old_status" :color="TASK_STATUS_COLORS[log.old_status]">
                        {{ log.old_status_label }}
                    </BaseBadge>
                    <ArrowRight v-if="log.old_status" class="h-3.5 w-3.5 text-slate-400" />
                    <BaseBadge :color="TASK_STATUS_COLORS[log.new_status]">{{ log.new_status_label }}</BaseBadge>
                </div>
                <p class="mt-1 text-xs text-slate-400" :title="formatDateTime(log.created_at)">
                    {{ timeAgo(log.created_at) }}
                </p>
            </li>
        </ol>

        <div class="mt-5 flex justify-end">
            <BaseButton variant="ghost" size="sm" :disabled="loading" @click="fetchActivity">Actualizar</BaseButton>
        </div>
    </div>
</template>