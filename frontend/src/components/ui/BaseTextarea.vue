<script setup lang="ts">
/**
 * Área de texto reutilizable (textos largos: descripciones, comentarios).
 * Uso: <BaseTextarea v-model="form.description" label="Descripción" :rows="4" :error="errors.description" />
 */
import { useId } from 'vue'

const model = defineModel<string>({ default: '' })

withDefaults(
    defineProps<{
        label?: string
        placeholder?: string
        error?: string
        hint?: string
        required?: boolean
        disabled?: boolean
        rows?: number
        maxlength?: number // si se envía, muestra el contador "120 / 5000"
    }>(),
    { rows: 4 },
)

const id = useId()
</script>

<template>
    <div>
        <label v-if="label" :for="id" class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300">
            {{ label }}<span v-if="required" class="text-red-500"> *</span>
        </label>

        <textarea :id="id" v-model="model" :rows="rows" :placeholder="placeholder" :disabled="disabled"
            :maxlength="maxlength" :aria-invalid="!!error"
            class="block w-full resize-y rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:ring-4 disabled:cursor-not-allowed disabled:bg-slate-100 dark:bg-slate-900 dark:text-slate-100"
            :class="error
                    ? 'border-red-500 focus:border-red-500 focus:ring-red-500/15'
                    : 'border-slate-300 focus:border-brand-500 focus:ring-brand-500/15 dark:border-slate-700'
                " />

        <div class="mt-1.5 flex justify-between gap-4 text-xs">
            <p v-if="error" class="text-red-600">{{ error }}</p>
            <p v-else-if="hint" class="text-slate-500">{{ hint }}</p>
            <span v-else />
            <span v-if="maxlength" class="shrink-0 text-slate-400">{{ model.length }} / {{ maxlength }}</span>
        </div>
    </div>
</template>