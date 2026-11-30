<script setup lang="ts">
/**
 * Dibuja los avisos (toasts) del store en la esquina inferior derecha.
 * Se coloca UNA sola vez en el layout.
 */
import type { Component } from 'vue'
import { CircleAlert, CircleCheck, Info, X } from 'lucide-vue-next'
import { useToastStore, type ToastType } from '@/stores/toast'

const toast = useToastStore()

const icons: Record<ToastType, Component> = {
    success: CircleCheck,
    error: CircleAlert,
    info: Info,
}

const iconColors: Record<ToastType, string> = {
    success: 'text-emerald-500',
    error: 'text-red-500',
    info: 'text-brand-500',
}
</script>

<template>
    <Teleport to="body">
        <div class="pointer-events-none fixed inset-x-4 bottom-4 z-[60] flex flex-col items-end gap-2 sm:inset-x-auto sm:right-6"
            aria-live="polite">
            <!-- TransitionGroup: anima cada aviso al entrar y al salir -->
            <TransitionGroup enter-active-class="transition duration-200 ease-out"
                enter-from-class="translate-y-2 opacity-0" leave-active-class="transition duration-150 ease-in"
                leave-to-class="opacity-0">
                <div v-for="item in toast.toasts" :key="item.id"
                    class="pointer-events-auto flex w-full items-start gap-3 rounded-lg border border-slate-200 bg-white px-4 py-3 shadow-lg sm:w-80 dark:border-slate-700 dark:bg-slate-800"
                    role="status">
                    <component :is="icons[item.type]" class="mt-0.5 h-5 w-5 shrink-0" :class="iconColors[item.type]" />
                    <p class="flex-1 text-sm text-slate-700 dark:text-slate-200">{{ item.message }}</p>
                    <button class="text-slate-400 hover:text-slate-600" aria-label="Cerrar aviso"
                        @click="toast.remove(item.id)">
                        <X class="h-4 w-4" />
                    </button>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>