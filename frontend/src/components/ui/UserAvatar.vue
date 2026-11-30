<script setup lang="ts">
/**
 * Círculo con las iniciales de una persona.
 * Uso: <UserAvatar :name="comment.author?.name" />
 */
import { computed } from 'vue'

const props = withDefaults(defineProps<{ name?: string | null; size?: 'sm' | 'md' }>(), {
    name: '',
    size: 'md',
})

/**
 * Iniciales del nombre. "Usuario Eduar" → "UE". Sin nombre → "?".
 */
const initials = computed(
    () =>
        (props.name ?? '')
            .trim()
            .split(/\s+/)
            .slice(0, 2)
            .map((word) => word[0]?.toUpperCase() ?? '')
            .join('') || '?',
)
</script>

<template>
    <span
        class="flex shrink-0 items-center justify-center rounded-full bg-brand-100 font-semibold text-brand-700 dark:bg-brand-900 dark:text-brand-200"
        :class="size === 'sm' ? 'h-6 w-6 text-[10px]' : 'h-8 w-8 text-xs'" :title="name ?? ''">
        {{ initials }}
    </span>
</template>