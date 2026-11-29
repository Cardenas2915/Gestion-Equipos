<script setup lang="ts" generic="T extends { id: number }">
/**
 * Tabla reutilizable.
 * Uso básico:
 *   <BaseTable :columns="columnas" :rows="tareas" :loading="cargando" />
 * Personalizar una columna (scoped slot):
 *   <template #cell-status="{ row }"> <span>{{ row.status_label }}</span> </template>
 */
import type { TableColumn } from '@/types'

withDefaults(
  defineProps<{
    columns: TableColumn[]
    rows: T[]
    loading?: boolean
    emptyText?: string
    skeletonRows?: number
  }>(),
  { loading: false, emptyText: 'No hay resultados.', skeletonRows: 5 },
)

// defineEmits: eventos que este componente le "avisa" al padre
const emit = defineEmits<{ rowClick: [row: T] }>()

/**
 * Devuelve el valor de una celda a partir del nombre de la columna (ej: row['title']).
 */
function cellValue(row: T, key: string): unknown {
  return (row as unknown as Record<string, unknown>)[key]
}
</script>

<template>
  <div
    class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900"
  >
    <!-- overflow-x-auto: en pantallas pequeñas la tabla se desplaza en vez de romperse -->
    <div class="overflow-x-auto">
      <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
        <thead class="bg-slate-50 dark:bg-slate-800/50">
          <tr>
            <th
              v-for="col in columns"
              :key="col.key"
              scope="col"
              class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400"
              :class="col.class"
            >
              {{ col.label }}
            </th>
          </tr>
        </thead>

        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
          <!-- 1) Cargando: filas "skeleton" -->
          <template v-if="loading">
            <tr v-for="n in skeletonRows" :key="`skeleton-${n}`">
              <td v-for="col in columns" :key="col.key" class="px-4 py-3" :class="col.class">
                <div class="h-4 animate-pulse rounded bg-slate-200 dark:bg-slate-700" />
              </td>
            </tr>
          </template>

          <!-- 2) Sin resultados -->
          <tr v-else-if="rows.length === 0">
            <td :colspan="columns.length" class="px-4 py-12 text-center text-slate-500">
              {{ emptyText }}
            </td>
          </tr>

          <!-- 3) Filas con datos -->
          <template v-else>
            <tr
              v-for="row in rows"
              :key="row.id"
              class="cursor-pointer transition hover:bg-slate-50 dark:hover:bg-slate-800/50"
              @click="emit('rowClick', row)"
            >
              <td
                v-for="col in columns"
                :key="col.key"
                class="px-4 py-3 text-slate-700 dark:text-slate-300"
                :class="col.class"
              >
                <!-- Slot "cell-<columna>": el padre puede personalizar la celda; si no, se muestra el valor -->
                <slot :name="`cell-${col.key}`" :row="row" :value="cellValue(row, col.key)">
                  {{ cellValue(row, col.key) ?? '—' }}
                </slot>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
  </div>
</template>