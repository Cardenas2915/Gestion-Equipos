import { onScopeDispose, ref, watch, type Ref } from 'vue'

/**
 * Devuelve una copia "retrasada" de un ref: solo se actualiza cuando el original
 * deja de cambiar durante `delay` milisegundos.
 *
 */
export function useDebouncedRef<T>(source: Ref<T>, delay = 400): Ref<T> {
    const debounced = ref(source.value) as Ref<T>
    let timer: ReturnType<typeof setTimeout> | undefined

    watch(source, (value) => {
        clearTimeout(timer) // cada tecla nueva cancela la espera anterior
        timer = setTimeout(() => {
            debounced.value = value
        }, delay)
    })

    // Si el componente se destruye, cancelamos el temporizador pendiente
    onScopeDispose(() => clearTimeout(timer))

    return debounced
}