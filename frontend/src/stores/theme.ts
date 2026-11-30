import { computed, ref, watch } from 'vue'
import { defineStore } from 'pinia'

export type Theme = 'light' | 'dark'

const THEME_KEY = 'gestion_theme'

/**
 * Store del tema (claro / oscuro).
 * - Arranca con el tema que ya puso el script de index.html (sin parpadeo).
 * - Al cambiarlo: pone o quita la clase "dark" en <html> y lo guarda en localStorage.
 */
export const useThemeStore = defineStore('theme', () => {
    const theme = ref<Theme>(document.documentElement.classList.contains('dark') ? 'dark' : 'light')

    const isDark = computed(() => theme.value === 'dark')

    /**
     * Cada vez que cambia el tema: lo aplicamos a la página y lo recordamos.
     */
    watch(theme, (value) => {
        document.documentElement.classList.toggle('dark', value === 'dark')
        localStorage.setItem(THEME_KEY, value)
    })

    /**
     * Cambia entre claro y oscuro.
     */
    function toggle(): void {
        theme.value = isDark.value ? 'light' : 'dark'
    }

    return { theme, isDark, toggle }
})