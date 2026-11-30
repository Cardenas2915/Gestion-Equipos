<script setup lang="ts">
// PROVISIONAL: detalle del proyecto (tablero Kanban). Se construye en el próximo paso.
import { useRoute } from 'vue-router'

const route = useRoute()
</script>

<template>
    <div
        class="rounded-xl border border-dashed border-slate-300 bg-white p-12 text-center text-slate-500 dark:border-slate-700 dark:bg-slate-900">
        Aquí irá el tablero del proyecto #{{ route.params.id }}.
    </div>
</template>