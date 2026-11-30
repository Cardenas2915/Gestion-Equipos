import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

declare module 'vue-router' {
  interface RouteMeta {
    requiresAuth?: boolean // solo usuarios con sesión
      guestOnly?: boolean // solo usuarios SIN sesión (login)
      adminOnly?: boolean // solo administradores
      title?: string // título de la página (barra superior y pestaña)
  }
}

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
      // ── Pantalla completa, sin layout ──
    {
      path: '/login',
      name: 'login',
      component: () => import('@/views/LoginView.vue'),
          meta: { guestOnly: true, title: 'Iniciar sesión' },
    },

      // ── Rutas internas: se pintan DENTRO de AppLayout ──
    {
        path: '/',
        component: () => import('@/layouts/AppLayout.vue'),
        meta: { requiresAuth: true },
        children: [
            {
                path: '',
                redirect: { name: 'dashboard' }
            },
            {
                path: 'dashboard',
                name: 'dashboard',
                component: () => import('@/views/DashboardView.vue'),
                meta: { title: 'Dashboard' },
            },
            {
                path: 'projects',
                name: 'projects',
                component: () => import('@/views/ProjectsView.vue'),
                meta: { title: 'Proyectos', adminOnly: true },
            },
            {
                path: 'tasks',
                name: 'tasks',
                component: () => import('@/views/TasksView.vue'),
                meta: { title: 'Tareas' },
            },
                        {
                path: 'projects/:id(\\d+)', // :id = parámetro de la URL; (\\d+) = solo números
                name: 'project-detail',
                component: () => import('@/views/ProjectDetailView.vue'),
                meta: { title: 'Detalle del proyecto', adminOnly: true },
            },
          ],
      },

      // ── Cualquier URL que no exista → dashboard ──
      { path: '/:pathMatch(.*)*', redirect: { name: 'dashboard' } },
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

  // Página privada sin sesión → al login
  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  // Ya tiene sesión y quiere ver el login → al dashboard
  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: 'dashboard' }
  }

    // Página de admin y el usuario no lo es → al dashboard
    if (to.meta.adminOnly && !auth.isAdmin) {
        return { name: 'dashboard' }
    }
})

/**
 * Después de cada navegación: actualiza el título de la pestaña del navegador.
 */
router.afterEach((to) => {
    document.title = to.meta.title ? `${to.meta.title} · Gestión de Equipos` : 'Gestión de Equipos'
})

export default router