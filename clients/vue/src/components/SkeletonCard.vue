<script setup lang="ts">
withDefaults(defineProps<{
  lines?: number
}>(), {
  lines: 3,
})

const widths = ['w-full', 'w-2/3', 'w-1/2']
</script>

<template>
  <div class="rounded-lg border border-border p-4 space-y-3">
    <!-- Title skeleton -->
    <div class="h-4 w-1/3 bg-muted rounded animate-pulse" />
    <!-- Line skeletons -->
    <div
      v-for="i in lines"
      :key="i"
      class="h-3 bg-muted rounded animate-pulse"
      :class="widths[(i - 1) % widths.length]"
    />
  </div>
</template>
