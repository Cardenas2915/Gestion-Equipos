<script setup lang="ts">
// Dashboard PROVISIONAL: prueba BaseTable con datos reales. En el paso 6 se rediseña.
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { api } from '@/services/api'
import { getErrorMessage } from '@/services/errors'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseTable from '@/components/ui/BaseTable.vue'
import type { Paginated, TableColumn, Task } from '@/types'

const auth = useAuthStore()
const router = useRouter()

const tasks = ref<Task[]>([])
const loading = ref(true)
const error = ref('')

// Columnas de la tabla: "key" es el campo de Task que se muestra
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

/**
 * Cierra la sesión y vuelve al login.
 */
async function handleLogout(): Promise<void> {
  await auth.logout()
  await router.push({ name: 'login' })
}

// Al aparecer la página, cargamos las tareas
onMounted(loadTasks)
</script>

<template>
  <main class="mx-auto max-w-5xl space-y-6 p-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-semibold">Hola, {{ auth.user?.name }}</h1>
        <p class="text-sm text-slate-500">{{ auth.user?.role_label }}</p>
      </div>
      <BaseButton variant="secondary" @click="handleLogout">Cerrar sesión</BaseButton>
    </div>

    <BaseAlert v-if="error" variant="error">{{ error }}</BaseAlert>

    <BaseTable :columns="columns" :rows="tasks" :loading="loading" empty-text="No tienes tareas.">
      <!-- Celda personalizada: fecha en rojo si la tarea está vencida -->
      <template #cell-due_date="{ row }">
        <span :class="row.is_overdue ? 'font-medium text-red-600' : ''">
          {{ row.due_date ?? 'Sin fecha' }}
        </span>
      </template>
    </BaseTable>
  </main>
</template>