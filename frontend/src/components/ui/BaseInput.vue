<script setup lang="ts">
/**
 * Campo de texto reutilizable con label y mensaje de error.
 * Uso: <BaseInput v-model="form.email" label="Correo" type="email" :error="errors.email" />
 */
import { useId } from 'vue'

// defineModel: conecta el v-model del padre con este input (en ambas direcciones)
const model = defineModel<string>({ default: '' })

withDefaults(
  defineProps<{
    label?: string
    type?: string
    placeholder?: string
    error?: string // mensaje de error (si existe, el campo se pinta en rojo)
    hint?: string // texto de ayuda gris bajo el campo
    required?: boolean // solo muestra el asterisco *
    autocomplete?: string
    disabled?: boolean
  }>(),
  { type: 'text' },
)

const id = useId()
</script>

<template>
  <div>
    <label
      v-if="label"
      :for="id"
      class="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-300"
    >
      {{ label }}<span v-if="required" class="text-red-500"> *</span>
    </label>

    <input
      :id="id"
      v-model="model"
      :type="type"
      :placeholder="placeholder"
      :autocomplete="autocomplete"
      :disabled="disabled"
      :aria-invalid="!!error"
      :aria-describedby="error ? `${id}-error` : undefined"
      class="block w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:ring-4 disabled:cursor-not-allowed disabled:bg-slate-100 dark:bg-slate-900 dark:text-slate-100"
      :class="
        error
          ? 'border-red-500 focus:border-red-500 focus:ring-red-500/15'
          : 'border-slate-300 focus:border-brand-500 focus:ring-brand-500/15 dark:border-slate-700'
      "
    />

    <p v-if="error" :id="`${id}-error`" class="mt-1.5 text-xs text-red-600">{{ error }}</p>
    <p v-else-if="hint" class="mt-1.5 text-xs text-slate-500">{{ hint }}</p>
  </div>
</template>