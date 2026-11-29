import axios from 'axios'

/** Forma de los errores que devuelve Laravel. */
interface LaravelErrorResponse {
    message?: string
    errors?: Record<string, string[]>
}

/**
 * Devuelve un mensaje listo para mostrar al usuario,
 * sin importar qué tipo de error ocurrió.
 */
export function getErrorMessage(error: unknown): string {
    if (axios.isAxiosError<LaravelErrorResponse>(error)) {
        // Sin respuesta = el servidor está apagado o no hay conexión
        if (!error.response) {
            return 'No se pudo conectar con el servidor. Verifica que la API esté encendida.'
        }
        
        // 429 = el backend bloqueó por demasiados intentos (throttle)
        if (error.response.status === 429) {
            return 'Demasiados intentos. Espera un minuto e inténtalo de nuevo.'
        }
        return error.response.data?.message ?? 'Ocurrió un error inesperado.'
    }


    return 'Ocurrió un error inesperado.'
}

/**
 * Para errores 422 (validación): devuelve el primer error de cada campo.
 * Ej: { email: 'El correo es obligatorio.'}
 */
export function getValidationErrors(error: unknown): Record<string, string> {
    if (axios.isAxiosError<LaravelErrorResponse>(error) && error.response?.status === 422) {
        const errors = error.response.data?.errors ?? {}

        return Object.fromEntries(
            Object.entries(errors).map(([field, messages]) => [field, messages[0] ?? '']),
        )
    }

    return {}
}