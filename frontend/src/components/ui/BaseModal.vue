<script setup lang="ts">
/**
 * Ventana modal reutilizable.
 * Uso:
 *   <BaseModal :open="abierto" title="Nuevo proyecto" @close="abierto = false">
 *     ...contenido...
 *     <template #footer> ...botones... </template>
 *   </BaseModal>
 * Se cierra con la X, con la tecla Escape o haciendo clic en el fondo oscuro.
 */
import { onBeforeUnmount, watch } from 'vue'
import { X } from 'lucide-vue-next'

type Size = 'sm' | 'md' | 'lg'

const props = withDefaults(defineProps<{ open: boolean; title: string; size?: Size }>(), {
    size: 'md',
})
const emit = defineEmits<{ close: [] }>()

const sizeClasses: Record<Size, string> = {
    sm: 'max-w-md',
    md: 'max-w-lg',
    lg: 'max-w-3xl',
}

/**
 * Cierra el modal al presionar Escape.
 */
function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') emit('close')
}

/**
 * Mientras el modal está abierto: escucha Escape y bloquea el scroll de la página de fondo.
 */
watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            document.addEventListener('keydown', onKeydown)
            document.body.style.overflow = 'hidden'
        } else {
            document.removeEventListener('keydown', onKeydown)
            document.body.style.overflow = ''
        }
    },
    { immediate: true },
)

// Si el componente desaparece con el modal abierto, limpiamos igual
onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown)
    document.body.style.overflow = ''
})
</script>

<template>
    <!-- Teleport: dibuja el modal al final del <body>, por encima de todo el layout -->
    <Teleport to="body">
        <Transition enter-active-class="transition duration-150 ease-out" enter-from-class="opacity-0"
            leave-active-class="transition duration-100 ease-in" leave-to-class="opacity-0">
            <div v-if="open" class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center">
                <!-- Fondo oscuro: clic = cerrar -->
                <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="emit('close')" />

                <!-- Caja del modal -->
                <div role="dialog" aria-modal="true"
                    class="relative flex max-h-[90vh] w-full flex-col rounded-xl bg-white shadow-xl dark:bg-slate-900"
                    :class="sizeClasses[size]">
                    <header
                        class="flex items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                        <h2 class="text-base font-semibold text-slate-900 dark:text-white">{{ title }}</h2>
                        <button
                            class="rounded-md p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-800"
                            aria-label="Cerrar" @click="emit('close')">
                            <X class="h-5 w-5" />
                        </button>
                    </header>

                    <!-- Contenido (con scroll si es muy largo) -->
                    <div class="overflow-y-auto px-6 py-5">
                        <slot />
                    </div>

                    <!-- Pie con botones (solo si el padre lo envía) -->
                    <footer v-if="$slots.footer"
                        class="flex justify-end gap-3 rounded-b-xl border-t border-slate-200 bg-slate-50 px-6 py-4 dark:border-slate-800 dark:bg-slate-900">
                        <slot name="footer" />
                    </footer>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>