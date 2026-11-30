<script setup lang="ts">
/**
 * Botón para cambiar entre modo claro y oscuro (sol / luna).
 * Uso: <ThemeToggle />
 */
import { Moon, Sun } from 'lucide-vue-next'
import { useThemeStore } from '@/stores/theme'

const theme = useThemeStore()
</script>

<template>
    <button type="button"
        class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-200"
        :aria-label="theme.isDark ? 'Activar modo claro' : 'Activar modo oscuro'"
        :title="theme.isDark ? 'Modo claro' : 'Modo oscuro'" @click="theme.toggle">
        <Sun v-if="theme.isDark" class="h-5 w-5" />
        <Moon v-else class="h-5 w-5" />
    </button>
</template>