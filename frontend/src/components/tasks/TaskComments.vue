<script setup lang="ts">
/**
 * Sección de comentarios de una tarea: formulario para comentar + lista (más reciente arriba).
 */
import { onMounted, ref } from 'vue'
import { MessageSquare } from 'lucide-vue-next'
import { createComment, listComments } from '@/services/comments'
import { getErrorMessage, getValidationErrors } from '@/services/errors'
import { formatDateTime, timeAgo } from '@/utils/dates'
import BaseAlert from '@/components/ui/BaseAlert.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseTextarea from '@/components/ui/BaseTextarea.vue'
import UserAvatar from '@/components/ui/UserAvatar.vue'
import type { Comment } from '@/types'

const props = defineProps<{ taskId: number }>()

// Avisamos al padre cuando se agrega uno (para actualizar el contador de la tarjeta)
const emit = defineEmits<{ added: [comment: Comment] }>()

const comments = ref<Comment[]>([])
const loading = ref(true)
const loadError = ref('')

const body = ref('')
const bodyError = ref('')
const sending = ref(false)

/**
 * Carga los comentarios de la tarea.
 */
async function fetchComments(): Promise<void> {
    loading.value = true
    loadError.value = ''
    try {
        comments.value = await listComments(props.taskId)
    } catch (e) {
        loadError.value = getErrorMessage(e)
    } finally {
        loading.value = false
    }
}

/**
 * Envía un comentario nuevo y lo pone de primero en la lista (sin recargar todo).
 */
async function sendComment(): Promise<void> {
    const text = body.value.trim()
    bodyError.value = ''

    // Mismas reglas que StoreCommentRequest
    if (text.length < 2) {
        bodyError.value = 'El comentario debe tener al menos 2 caracteres.'
        return
    }

    sending.value = true
    try {
        const comment = await createComment(props.taskId, text)
        comments.value.unshift(comment) // unshift = agregar al inicio
        body.value = ''
        emit('added', comment)
    } catch (e) {
        bodyError.value = getValidationErrors(e).body ?? getErrorMessage(e)
    } finally {
        sending.value = false
    }
}

onMounted(fetchComments)
</script>

<template>
    <div class="space-y-5">
        <!-- Nuevo comentario. Ctrl+Enter también lo envía -->
        <form class="space-y-2" novalidate @submit.prevent="sendComment" @keydown.ctrl.enter="sendComment">
            <BaseTextarea v-model="body" placeholder="Escribe un comentario…" :rows="3" :maxlength="2000"
                :error="bodyError" />
            <div class="flex justify-end">
                <BaseButton type="submit" size="sm" :loading="sending">Comentar</BaseButton>
            </div>
        </form>

        <BaseAlert v-if="loadError" variant="error">{{ loadError }}</BaseAlert>

        <!-- Cargando -->
        <div v-else-if="loading" class="space-y-3">
            <div v-for="n in 3" :key="n" class="h-14 animate-pulse rounded-lg bg-slate-100 dark:bg-slate-800" />
        </div>

        <!-- Vacío -->
        <div v-else-if="comments.length === 0" class="py-6 text-center text-sm text-slate-500">
            <MessageSquare class="mx-auto mb-2 h-6 w-6 text-slate-300" />
            Aún no hay comentarios. ¡Sé el primero!
        </div>

        <!-- Lista -->
        <ul v-else class="space-y-4">
            <li v-for="comment in comments" :key="comment.id" class="flex gap-3">
                <UserAvatar :name="comment.author?.name" />
                <div class="min-w-0 flex-1">
                    <p class="text-sm">
                        <span class="font-medium text-slate-900 dark:text-white">{{ comment.author?.name ?? 'Usuario'
                            }}</span>
                        <span class="ml-2 text-xs text-slate-400" :title="formatDateTime(comment.created_at)">
                            {{ timeAgo(comment.created_at) }}
                        </span>
                    </p>
                    <!-- whitespace-pre-line: respeta los saltos de línea que escribió el usuario -->
                    <p class="mt-1 whitespace-pre-line break-words text-sm text-slate-700 dark:text-slate-300">
                        {{ comment.body }}
                    </p>
                </div>
            </li>
        </ul>
    </div>
</template>