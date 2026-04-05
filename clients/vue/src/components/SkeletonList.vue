<script setup lang="ts">
import SkeletonCard from '@/components/SkeletonCard.vue'

withDefaults(defineProps<{
  count?: number
}>(), {
  count: 3,
})
</script>

<template>
  <div class="space-y-4">
    <SkeletonCard v-for="i in count" :key="i" />
  </div>
</template>
