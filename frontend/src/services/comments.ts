import { api } from '@/services/api'
import type { Comment, Paginated, Single } from '@/types'

/**
 * Comentarios de una tarea, del más reciente al más antiguo.
 */
export async function listComments(taskId: number): Promise<Comment[]> {
  const { data } = await api.get<Paginated<Comment>>(`/tasks/${taskId}/comments`, {
    params: { per_page: 50 },
  })
  return data.data
}

/**
 * Agrega un comentario a la tarea (el autor es el usuario del token).
 */
export async function createComment(taskId: number, body: string): Promise<Comment> {
  const { data } = await api.post<Single<Comment>>(`/tasks/${taskId}/comments`, { body })
  return data.data
}