<script setup lang="ts">
/**
 * Barra superior: botón de menú (móvil), título de la página y usuario conectado.
 */
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { Menu } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import ThemeToggle from '@/components/ui/ThemeToggle.vue'

const emit = defineEmits<{ toggleSidebar: [] }>()

const route = useRoute()
const auth = useAuthStore()

// Título de la página actual (definido en meta.title de cada ruta)
const title = computed(() => route.meta.title ?? '')

/**
 * Iniciales del usuario para el avatar. "Usuario Eduar" → "UE".
 */
const initials = computed(() =>
    (auth.user?.name ?? '')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((word) => word[0]?.toUpperCase() ?? '')
        .join(''),
)
</script>

<template>
    <header
        class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6 dark:border-slate-800 dark:bg-slate-900/90">
        <!-- Botón hamburguesa (solo móvil) -->
        <button class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden dark:hover:bg-slate-800"
            aria-label="Abrir menú" @click="emit('toggleSidebar')">
            <Menu class="h-5 w-5" />
        </button>

        <h1 class="text-lg font-semibold text-slate-900 dark:text-white">{{ title }}</h1>

        <!-- Usuario conectado -->
        <div class="ml-auto flex items-center gap-3">
                        <!-- Modo claro / oscuro -->
            <ThemeToggle />
            <div class="hidden text-right sm:block">
                <p class="text-sm font-medium text-slate-900 dark:text-white">{{ auth.user?.name }}</p>
                <p class="text-xs text-slate-500">{{ auth.user?.role_label }}</p>
            </div>
            <div
                class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold text-brand-700 dark:bg-brand-900 dark:text-brand-200">
                {{ initials }}
            </div>
        </div>
    </header>
</template>