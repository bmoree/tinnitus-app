<script setup lang="ts">
import { ref, watch } from 'vue'
import AppSidebar from '@/components/AppSidebar.vue'
import AppTopbar from '@/components/AppTopbar.vue'
import BottomTabs from '@/components/BottomTabs.vue'

const collapsed = ref(localStorage.getItem('nav_collapsed') === 'true')

watch(collapsed, (val) => {
  localStorage.setItem('nav_collapsed', String(val))
})
</script>

<template>
  <div class="flex h-screen overflow-hidden bg-background">
    <!-- Desktop sidebar -->
    <AppSidebar v-model:collapsed="collapsed" />

    <!-- Main content area -->
    <div class="flex flex-col flex-1 overflow-hidden">
      <!-- Topbar -->
      <AppTopbar />

      <!-- Page content -->
      <main class="flex-1 overflow-y-auto p-4 sm:p-8 pb-16 md:pb-8 bg-background">
        <slot />
      </main>
    </div>

    <!-- Mobile bottom tabs -->
    <BottomTabs />
  </div>
</template>
