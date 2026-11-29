import axios, { type AxiosError } from 'axios'

/** Nombre con el que guardamos el token en el navegador (localStorage). */
export const TOKEN_KEY = 'gestion_token'

/**
 * Cliente HTTP único de la app.
 * Todas las peticiones a Laravel pasan por aquí: api.get('/tasks'), api.post('/auth/login', {...})
 */
export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  headers: {
    Accept: 'application/json', // Laravel responde siempre en JSON (también los errores)
  },
})

/**
 * Interceptor de PETICIÓN: se ejecuta antes de enviar cada petición.
 * Si hay un token guardado, lo agrega en el header Authorization.
 */
api.interceptors.request.use((config) => {
  const token = localStorage.getItem(TOKEN_KEY)

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

/**
 * Interceptor de RESPUESTA: se ejecuta al recibir cada respuesta.
 * Si la API responde 401 (token vencido o inválido), cerramos la sesión
 * y mandamos al usuario al login. En el propio login no lo hacemos,
 * porque ahí un 401 solo significa "contraseña incorrecta".
 */
api.interceptors.response.use(
  (response) => response,
  (error: AxiosError) => {
    const isLoginRequest = error.config?.url?.includes('/auth/login')

    if (error.response?.status === 401 && !isLoginRequest) {
      localStorage.removeItem(TOKEN_KEY)

      if (window.location.pathname !== '/login') {
        window.location.href = '/login'
      }
    }

    return Promise.reject(error)
  },
)