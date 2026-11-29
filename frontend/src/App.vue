<script setup lang="ts">
// PRUEBA TEMPORAL: verifica que Vue puede hablar con Laravel.
import { ref } from 'vue'
import { api, TOKEN_KEY } from '@/services/api'
import { getErrorMessage } from '@/services/errors'

const resultado = ref('')     // texto que mostramos en pantalla
const cargando = ref(false)   // para deshabilitar el botón mientras espera

/**
 * Hace login con Eduar, guarda el token y luego pide /auth/me
 * (esa segunda petición prueba que el interceptor pega el token solo).
 */
async function probarConexion() {
  cargando.value = true
  resultado.value = ''

  try {
    const { data } = await api.post('/auth/login', {
      email: 'eduar@correo.com',
      password: 'password',
    })
    localStorage.setItem(TOKEN_KEY, data.access_token)

    const me = await api.get('/auth/me')
    resultado.value = `✅ Conectado como ${me.data.name} (${me.data.role})`
  } catch (error) {
    resultado.value = `❌ ${getErrorMessage(error)}`
  } finally {
    cargando.value = false
  }
}
</script>

<template>
  <main class="min-h-screen flex flex-col items-center justify-center gap-4 bg-slate-100">
    <h1 class="text-3xl font-bold text-indigo-600">Prueba de conexión</h1>

    <button
      class="rounded-lg bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700 disabled:opacity-50"
      :disabled="cargando"
      @click="probarConexion"
    >
      {{ cargando ? 'Conectando…' : 'Probar conexión con la API' }}
    </button>

    <p class="text-lg">{{ resultado }}</p>
  </main>
</template>