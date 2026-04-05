<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'
import { isNative, onNetworkChange } from '@/lib/capacitor'

const isOffline = ref(!navigator.onLine)

function handleOnline() {
  isOffline.value = false
}

function handleOffline() {
  isOffline.value = true
}

onMounted(() => {
  // Native: use Capacitor Network plugin
  onNetworkChange((connected) => {
    isOffline.value = !connected
  })

  // Web fallback: browser online/offline events
  if (!isNative()) {
    window.addEventListener('online', handleOnline)
    window.addEventListener('offline', handleOffline)
  }
})

onUnmounted(() => {
  if (!isNative()) {
    window.removeEventListener('online', handleOnline)
    window.removeEventListener('offline', handleOffline)
  }
})
</script>

<template>
  <Transition name="slide-down">
    <div
      v-if="isOffline"
      class="fixed top-0 inset-x-0 z-50 bg-amber-500 text-amber-950 text-center text-sm font-medium py-2 px-4"
    >
      You are offline. Some features may be unavailable.
    </div>
  </Transition>
</template>

<style scoped>
.slide-down-enter-active,
.slide-down-leave-active {
  transition: transform 0.3s ease;
}
.slide-down-enter-from,
.slide-down-leave-to {
  transform: translateY(-100%);
}
</style>
