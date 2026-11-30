<script setup lang="ts">
/**
 * Paginación para listados de Laravel.
 * Uso: <BasePagination :meta="respuesta.meta" @change="irAPagina" />
 */
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'
import type { Paginated } from '@/types'

defineProps<{
    meta: Paginated<unknown>['meta'] // la parte "meta" de cualquier respuesta paginada
    disabled?: boolean
}>()

const emit = defineEmits<{ change: [page: number] }>()
</script>

<template>
    <div v-if="meta.total > 0"
        class="flex flex-col items-center justify-between gap-3 text-sm text-slate-600 sm:flex-row dark:text-slate-400">
        <p>
            Mostrando <span class="font-medium text-slate-900 dark:text-white">{{ meta.from }}</span>–<span
                class="font-medium text-slate-900 dark:text-white">{{ meta.to }}</span>
            de <span class="font-medium text-slate-900 dark:text-white">{{ meta.total }}</span>
        </p>

        <div class="flex items-center gap-2">
            <button
                class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-medium hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800"
                :disabled="disabled || meta.current_page <= 1" @click="emit('change', meta.current_page - 1)">
                <ChevronLeft class="h-4 w-4" /> Anterior
            </button>

            <span class="px-2">Página {{ meta.current_page }} de {{ meta.last_page }}</span>

            <button
                class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-medium hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800"
                :disabled="disabled || meta.current_page >= meta.last_page"
                @click="emit('change', meta.current_page + 1)">
                Siguiente
                <ChevronRight class="h-4 w-4" />
            </button>
        </div>
    </div>
</template>