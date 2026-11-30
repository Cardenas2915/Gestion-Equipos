<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { getErrorMessage, getValidationErrors } from '@/services/errors'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import type { LoginPayload } from '@/types'
import ThemeToggle from '@/components/ui/ThemeToggle.vue'


type LoginErrors = Partial<Record<keyof LoginPayload, string>> // { email?: string, password?: string }

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

// ── Estado del formulario ──
const form = reactive<LoginPayload>({ email: '', password: '' })
const errors = ref<LoginErrors>({}) // errores por campo
const generalError = ref('') // error general (ej: credenciales incorrectas)
const loading = ref(false)

const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

/**
 * Validación del lado del cliente. Devuelve true si todo está bien.
 * Llena "errors" con un mensaje por cada campo inválido.
 */
function validate(): boolean {
    const newErrors: LoginErrors = {}

    if (!form.email.trim()) {
        newErrors.email = 'El correo es obligatorio.'
    } else if (!EMAIL_REGEX.test(form.email.trim())) {
        newErrors.email = 'Ingresa un correo válido (ej: nombre@correo.com).'
    }

    if (!form.password) {
        newErrors.password = 'La contraseña es obligatoria.'
    } else if (form.password.length < 6) {
        newErrors.password = 'La contraseña debe tener al menos 6 caracteres.'
    }

    errors.value = newErrors
    return Object.keys(newErrors).length === 0
}

/**
 * Envío del formulario: valida, llama al store y redirige.
 * Si la API falla, muestra los errores .
 */
async function handleSubmit(): Promise<void> {
    generalError.value = ''
    if (!validate()) return

    loading.value = true

    try {
        await auth.login({ email: form.email.trim(), password: form.password })

        // Vuelve a la página que quería visitar, o al dashboard
        const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/dashboard'
        await router.push(redirect)
    } catch (error) {
        errors.value = getValidationErrors(error)
        generalError.value = getErrorMessage(error)
    } finally {
        loading.value = false
    }
}
</script>

<template>
    <main class="grid min-h-screen lg:grid-cols-2">
        <!-- ── Panel de marca (solo pantallas grandes) ── -->
        <section class="relative hidden flex-col justify-between overflow-hidden bg-brand-950 p-12 text-white lg:flex">
            <div class="relative z-10 flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-600 font-bold">
                    GE
                </div>
                <span class="text-lg font-semibold">Gestión de Equipos</span>
            </div>

            <div class="relative z-10 max-w-md">
                <h2 class="text-3xl font-semibold leading-tight">
                    Organiza proyectos, asigna tareas y sigue el avance de tu equipo.
                </h2>
                <p class="mt-4 text-brand-200">
                    Tableros por estado, prioridades y registro de actividad en un solo lugar.
                </p>
            </div>

            <p class="relative z-10 text-sm text-brand-300">© 2026 Gestión de Equipos</p>

            <!-- Decoración: círculos difuminados de fondo -->
            <div class="absolute -right-32 -top-32 h-96 w-96 rounded-full bg-brand-600/30 blur-3xl" />
            <div class="absolute -bottom-32 -left-32 h-96 w-96 rounded-full bg-brand-500/20 blur-3xl" />
        </section>
        <!-- ── Formulario ── -->
        <section class="relative flex items-center justify-center px-6 py-12">
            <!-- Modo claro / oscuro (esquina superior derecha) -->
            <ThemeToggle class="absolute top-4 right-4" />
            <div class="w-full max-w-sm">
                <!-- Logo solo en móvil (en escritorio ya está en el panel) -->
                <div
                    class="mb-8 flex h-10 w-10 items-center justify-center rounded-lg bg-brand-600 font-bold text-white lg:hidden">
                    GE
                </div>

                <h1 class="text-2xl font-semibold text-slate-900 dark:text-white">Iniciar sesión</h1>
                <p class="mt-1 text-sm text-slate-500">Ingresa con tu correo y contraseña.</p>

                <BaseAlert v-if="generalError" variant="error" class="mt-6">{{ generalError }}</BaseAlert>

                <form class="mt-6 space-y-5" novalidate @submit.prevent="handleSubmit">
                    <BaseInput v-model="form.email" label="Correo" type="email" placeholder="nombre@correo.com"
                        autocomplete="email" :error="errors.email" />

                    <BaseInput v-model="form.password" label="Contraseña" type="password" placeholder="••••••••"
                        autocomplete="current-password" :error="errors.password" />

                    <BaseButton type="submit" block :loading="loading">
                        {{ loading ? 'Ingresando…' : 'Iniciar sesión' }}
                    </BaseButton>
                </form>

                <!-- Ayuda para quien evalúe la prueba -->
                <div
                    class="mt-8 rounded-lg border border-dashed border-slate-300 p-4 text-xs text-slate-500 dark:border-slate-700">
                    <p class="font-medium text-slate-600 dark:text-slate-400">Usuarios de prueba</p>
                    <p class="mt-1">Admin: admin@correo.com</p>
                    <p>Miembro: eduar@correo.com</p>
                    <p>Contraseña: password</p>
                </div>
            </div>
        </section>
    </main>
</template>