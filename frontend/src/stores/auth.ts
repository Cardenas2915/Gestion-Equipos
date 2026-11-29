import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { api, TOKEN_KEY } from '@/services/api'
import type { LoginPayload, LoginResponse, User } from '@/types'

/**
 * Store global de autenticación.
 * Guarda el token y el usuario conectado, y expone login/logout.
 */
export const useAuthStore = defineStore('auth', () => {
  // ── Estado ──
  // El token se lee de localStorage para que la sesión sobreviva al recargar (F5)
  const token = ref<string | null>(localStorage.getItem(TOKEN_KEY))
  const user = ref<User | null>(null)

  // ── Datos calculados ──
  const isAuthenticated = computed(() => token.value !== null)
  const isAdmin = computed(() => user.value?.role === 'admin')

  /**
   * Guarda (o borra, si es null) el token en el store y en localStorage.
   */
  function setToken(value: string | null): void {
    token.value = value

    if (value) {
      localStorage.setItem(TOKEN_KEY, value)
    } else {
      localStorage.removeItem(TOKEN_KEY)
    }
  }

  /**
   * Inicia sesión:guarda token + usuario.
   */
  async function login(credentials: LoginPayload): Promise<void> {
    const { data } = await api.post<LoginResponse>('/auth/login', credentials)
    setToken(data.access_token)
    user.value = data.user
  }

  /**
   * Trae los datos del usuario dueño del token.
   * Se usa al recargar la página: el token sigue en localStorage pero el usuario no.
   */
  async function fetchUser(): Promise<void> {
    const { data } = await api.get<User>('/auth/me')
    user.value = data
  }

  /**
   * Borra la sesión local (sin llamar a la API).
   */
  function clearSession(): void {
    setToken(null)
    user.value = null
  }

  /**
   * Cierra sesión: invalida el token en Laravel y limpia la sesión local.
   * Aunque la API falle, la sesión local se limpia igual (finally).
   */
  async function logout(): Promise<void> {
    try {
      await api.post('/auth/logout')
    } finally {
      clearSession()
    }
  }

  return { token, user, isAuthenticated, isAdmin, login, fetchUser, clearSession, logout }
})