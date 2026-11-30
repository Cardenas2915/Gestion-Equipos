import { ref } from 'vue'
import { defineStore } from 'pinia'

export type ToastType = 'success' | 'error' | 'info'

export interface Toast {
    id: number
    type: ToastType
    message: string
}

/**
 * Store global de notificaciones ("toasts").
 * Cualquier componente puede mostrar un aviso: toast.success('Proyecto creado.')
 * y se dibuja en la esquina de la pantalla, sin importar en qué página estemos.
 */
export const useToastStore = defineStore('toast', () => {
    const toasts = ref<Toast[]>([])
    let nextId = 1

    /**
     * Quita un aviso de la lista (se llama sola al pasar el tiempo, o al cerrarlo).
     */
    function remove(id: number): void {
        toasts.value = toasts.value.filter((toast) => toast.id !== id)
    }

    /**
     * Muestra un aviso y lo quita automáticamente después de `duration` ms.
     */
    function show(message: string, type: ToastType = 'info', duration = 4000): void {
        const id = nextId++
        toasts.value.push({ id, type, message })
        setTimeout(() => remove(id), duration)
    }

    // Atajos para los casos más comunes
    const success = (message: string) => show(message, 'success')
    const error = (message: string) => show(message, 'error', 6000)
    const info = (message: string) => show(message, 'info')

    return { toasts, show, success, error, info, remove }
})