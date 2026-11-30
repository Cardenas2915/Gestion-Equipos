<script setup lang="ts">
// Dashboard: por ahora muestra las tareas recientes. En el próximo paso: contadores y "próximas a vencer".
import { onMounted, ref } from 'vue'
import { api } from '@/services/api'
import { getErrorMessage } from '@/services/errors'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseTable from '@/components/ui/BaseTable.vue'
import type { Paginated, TableColumn, Task } from '@/types'

const tasks = ref<Task[]>([])
const loading = ref(true)
const error = ref('')

const columns: TableColumn[] = [
  { key: 'title', label: 'Tarea' },
  { key: 'status_label', label: 'Estado' },
  { key: 'priority_label', label: 'Prioridad', class: 'hidden sm:table-cell' },
  { key: 'due_date', label: 'Vence', class: 'hidden md:table-cell' },
]

/**
 * Pide las últimas 5 tareas a la API (el member solo recibe las suyas).
 */
async function loadTasks(): Promise<void> {
  loading.value = true
  error.value = ''

  try {
    const { data } = await api.get<Paginated<Task>>('/tasks', { params: { per_page: 5 } })
    tasks.value = data.data
  } catch (e) {
    error.value = getErrorMessage(e)
  } finally {
    loading.value = false
  }
}

onMounted(loadTasks)
</script>

<template>
  <div class="space-y-6">
    <section>
      <h2 class="mb-3 text-base font-semibold text-slate-900 dark:text-white">Tareas recientes</h2>

      <BaseAlert v-if="error" variant="error" class="mb-4">{{ error }}</BaseAlert>

      <BaseTable :columns="columns" :rows="tasks" :loading="loading" empty-text="No tienes tareas.">
        <template #cell-due_date="{ row }">
          <span :class="row.is_overdue ? 'font-medium text-red-600' : ''">
            {{ row.due_date ?? 'Sin fecha' }}
          </span>
        </template>
      </BaseTable>
    </section>
  </div>
</template>