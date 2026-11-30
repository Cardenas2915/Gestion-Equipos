<script setup lang="ts">
/**
 * Panel izquierdo de navegación.
 * Escritorio: fijo. Móvil: se abre/cierra con la prop "open".
 */
import { computed, type Component } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { FolderKanban, LayoutDashboard, ListChecks, LogOut, X } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'

defineProps<{ open: boolean }>()
const emit = defineEmits<{ close: [] }>()

const auth = useAuthStore()
const router = useRouter()

/** Un ítem del menú. */
interface NavItem {
    label: string
    to: string
    icon: Component
    adminOnly?: boolean
}

// Todas las vistas de la app. Para agregar una nueva, se añade aquí.
const items: NavItem[] = [
    { label: 'Dashboard', to: '/dashboard', icon: LayoutDashboard },
    { label: 'Proyectos', to: '/projects', icon: FolderKanban, adminOnly: true },
    { label: 'Tareas', to: '/tasks', icon: ListChecks },
]

/**
 * Ítems que puede ver el usuario actual (oculta los de admin a los members).
 */
const visibleItems = computed(() => items.filter((item) => !item.adminOnly || auth.isAdmin))

/**
 * Cierra la sesión y vuelve al login.
 */
async function handleLogout(): Promise<void> {
    await auth.logout()
    await router.push({ name: 'login' })
}
</script>

<template>
    <!-- Fondo oscuro detrás del panel (solo móvil y solo si está abierto) -->
    <div v-if="open" class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-sm lg:hidden" @click="emit('close')" />

    <!-- Panel: en móvil se desliza desde la izquierda; en escritorio siempre visible -->
    <aside
        class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-slate-900 text-slate-300 transition-transform duration-200 lg:translate-x-0"
        :class="open ? 'translate-x-0' : '-translate-x-full'">
        <!-- Logo -->
        <div class="flex h-16 items-center justify-between border-b border-white/10 px-5">
            <RouterLink to="/dashboard" class="flex items-center gap-3">
                <div
                    class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-600 text-sm font-bold text-white">
                    GE
                </div>
                <span class="font-semibold text-white">Gestión de Equipos</span>
            </RouterLink>

            <button class="rounded-md p-1 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden"
                aria-label="Cerrar menú" @click="emit('close')">
                <X class="h-5 w-5" />
            </button>
        </div>

        <!-- Menú -->
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
            <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Menú</p>

            <RouterLink v-for="item in visibleItems" :key="item.to" :to="item.to"
                class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition hover:bg-white/5 hover:text-white"
                active-class="!bg-brand-600 !text-white">
                <component :is="item.icon" class="h-5 w-5 shrink-0" />
                {{ item.label }}
            </RouterLink>
        </nav>

        <!-- Cerrar sesión -->
        <div class="border-t border-white/10 p-3">
            <button
                class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition hover:bg-white/5 hover:text-white"
                @click="handleLogout">
                <LogOut class="h-5 w-5" />
                Cerrar sesión
            </button>
        </div>
    </aside>
</template>