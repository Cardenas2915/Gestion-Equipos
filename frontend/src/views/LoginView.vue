<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { getErrorMessage, getValidationErrors } from '@/services/errors'
import type { LoginPayload } from '@/types'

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
  <main class="flex min-h-screen items-center justify-center bg-slate-100 px-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-lg">
      <h1 class="text-2xl font-bold text-slate-800">Gestión de Equipos</h1>
      <p class="mt-1 text-sm text-slate-500">Inicia sesión para continuar</p>

      <!-- Error general -->
      <div
        v-if="generalError"
        class="mt-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
        role="alert"
      >
        {{ generalError }}
      </div>

      <!-- novalidate: desactiva la validación del navegador para usar la nuestra -->
      <form class="mt-6 space-y-5" novalidate @submit.prevent="handleSubmit">
        <!-- Correo -->
        <div>
          <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Correo</label>
          <input
            id="email"
            v-model="form.email"
            type="email"
            autocomplete="email"
            placeholder="nombre@correo.com"
            class="w-full rounded-lg border px-3 py-2 outline-none focus:ring-2 focus:ring-indigo-500"
            :class="errors.email ? 'border-red-500' : 'border-slate-300'"
          />
          <p v-if="errors.email" class="mt-1 text-sm text-red-600">{{ errors.email }}</p>
        </div>

        <!-- Contraseña -->
        <div>
          <label for="password" class="mb-1 block text-sm font-medium text-slate-700">
            Contraseña
          </label>
          <input
            id="password"
            v-model="form.password"
            type="password"
            autocomplete="current-password"
            placeholder="••••••••"
            class="w-full rounded-lg border px-3 py-2 outline-none focus:ring-2 focus:ring-indigo-500"
            :class="errors.password ? 'border-red-500' : 'border-slate-300'"
          />
          <p v-if="errors.password" class="mt-1 text-sm text-red-600">{{ errors.password }}</p>
        </div>

        <button
          type="submit"
          class="flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
          :disabled="loading"
        >
          <!-- Spinner mientras carga -->
          <span
            v-if="loading"
            class="h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"
          />
          {{ loading ? 'Ingresando…' : 'Iniciar sesión' }}
        </button>
      </form>
    </div>
  </main>
</template>