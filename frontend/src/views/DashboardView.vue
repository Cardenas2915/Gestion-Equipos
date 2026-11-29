<script setup lang="ts">
// Dashboard PROVISIONAL: solo muestra el usuario y permite cerrar sesión.
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

/**
 * Cierra la sesión y vuelve al login.
 */
async function handleLogout(): Promise<void> {
  await auth.logout()
  await router.push({ name: 'login' })
}
</script>

<template>
  <main class="flex min-h-screen flex-col items-center justify-center gap-4 bg-slate-100">
    <h1 class="text-2xl font-bold text-slate-800">Hola, {{ auth.user?.name }} 👋</h1>
    <p class="text-slate-500">Rol: {{ auth.user?.role_label }}</p>
    <button
      class="rounded-lg bg-slate-800 px-4 py-2 text-white hover:bg-slate-900"
      @click="handleLogout"
    >
      Cerrar sesión
    </button>
  </main>
</template>