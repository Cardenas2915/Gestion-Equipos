<script setup lang="ts">
/**
 * Layout de las páginas internas: panel izquierdo + barra superior + contenido.
 */
import { ref, watch } from 'vue'
import { RouterView, useRoute } from 'vue-router'
import AppSidebar from '@/components/layout/AppSidebar.vue'
import AppTopbar from '@/components/layout/AppTopbar.vue'
import ToastContainer from '@/components/ui/ToastContainer.vue'

const sidebarOpen = ref(false) // solo se usa en móvil
const route = useRoute()

// Al cambiar de página, cerramos el menú móvil
watch(
  () => route.fullPath,
  () => {
    sidebarOpen.value = false
  },
)
</script>

<template>
  <div class="min-h-screen">
    <AppSidebar :open="sidebarOpen" @close="sidebarOpen = false" />

    <!-- Contenido: en escritorio deja el espacio del panel (w-64 = pl-64) -->
    <div class="lg:pl-64">
      <AppTopbar @toggle-sidebar="sidebarOpen = !sidebarOpen" />

      <main class="mx-auto max-w-7xl p-4 sm:p-6 lg:p-8">
        <RouterView />
      </main>
    </div>
        <!-- Avisos globales (toasts) -->
    <ToastContainer />
  </div>
</template>