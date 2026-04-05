<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AuthLayout from '@/layouts/AuthLayout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import OfflineBanner from '@/components/OfflineBanner.vue'

const route = useRoute()
const layout = computed(() => {
  if (route.meta.layout === 'auth') return AuthLayout
  if (route.meta.layout === 'app') return AppLayout
  return AppLayout
})
</script>

<template>
  <OfflineBanner />
  <component :is="layout">
    <router-view />
  </component>
</template>
