<script setup lang="ts" generic="T extends string | number">
/**
 * Select reutilizable.
 * Uso: <BaseSelect v-model="filtros.status" label="Estado" :options="opciones" placeholder="Todos" />
 */
import { useId } from 'vue'
import type { SelectOption } from '@/types'

const model = defineModel<T | null>({ default: null })

defineProps<{
    options: SelectOption<T>[]
    label?: string
    placeholder?: string // opción vacía (valor null), ej: "Todos" o "Seleccione..."
    error?: string
    required?: boolean
    disabled?: boolean
}>()

const id = useId()
</script>

<template>
    <div>
        <label v-if="label" :for="id" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">
            {{ label }}<span v-if="required" class="text-red-500"> *</span>
        </label>

        <select :id="id" v-model="model" :disabled="disabled" :aria-invalid="!!error"
            class="block w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition focus:ring-4 disabled:cursor-not-allowed disabled:bg-slate-100 dark:bg-slate-900 dark:text-slate-100"
            :class="error
                    ? 'border-red-500 focus:border-red-500 focus:ring-red-500/15'
                    : 'border-slate-300 focus:border-brand-500 focus:ring-brand-500/15 dark:border-slate-700'
                ">
            <option v-if="placeholder" :value="null">{{ placeholder }}</option>
            <!-- v-for: una <option> por cada elemento de "options" -->
            <option v-for="option in options" :key="option.value" :value="option.value">
                {{ option.label }}
            </option>
        </select>

        <p v-if="error" class="mt-1.5 text-xs text-red-600">{{ error }}</p>
    </div>
</template>