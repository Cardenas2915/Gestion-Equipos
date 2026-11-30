import { api } from '@/services/api'
import type { User } from '@/types'

/**
 * Todos los usuarios ordenados por nombre (solo admin). Para el selector "Asignar a".
 */
export async function listUsers(): Promise<User[]> {
  const { data } = await api.get<{ data: User[] }>('/users')
  return data.data
}