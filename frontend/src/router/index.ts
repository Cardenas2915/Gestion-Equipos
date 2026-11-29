
import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

// Le decimos a TypeScript qué etiquetas (meta) pueden tener las rutas
declare module 'vue-router' {
  interface RouteMeta {
    requiresAuth?: boolean // solo usuarios con sesión
    guestOnly?: boolean // solo usuarios SIN sesión (ej: login)
  }
}

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      redirect: '/dashboard',
    },
    {
      path: '/login',
      name: 'login',
      component: () => import('@/views/LoginView.vue'),
      meta: { guestOnly: true },
    },
    {
      path: '/dashboard',
      name: 'dashboard',
      component: () => import('@/views/DashboardView.vue'),
      meta: { requiresAuth: true },
    },
  ],
})

/**
 * Guardia global: se ejecuta antes de entrar a CADA ruta.
 * Devuelve una ruta para redirigir, o nada para dejar pasar.
 */
router.beforeEach(async (to) => {
  const auth = useAuthStore()

  // Hay token pero no usuario (ej: se recargó la página) → lo pedimos a la API
  if (auth.isAuthenticated && !auth.user) {
    try {
      await auth.fetchUser()
    } catch {
      auth.clearSession() // token inválido o vencido
    }
  }

  // Página privada sin sesión → al login, recordando a dónde quería ir
  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  // Ya tiene sesión y quiere ver el login → al dashboard
  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: 'dashboard' }
  }
})

export default router