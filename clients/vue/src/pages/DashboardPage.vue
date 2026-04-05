<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { Card, CardHeader, CardContent } from '@/components/ui/card'
import SkeletonCard from '@/components/SkeletonCard.vue'

const loading = ref(true)

onMounted(() => {
  loading.value = false
})
</script>

<template>
  <div>
    <SkeletonCard v-if="loading" :lines="3" />
    <Card v-else class="max-w-lg">
      <CardHeader>
        <h1 class="text-xl font-semibold">Welcome</h1>
      </CardHeader>
      <CardContent>
        <p class="text-sm text-muted-foreground">Your dashboard is ready. Add your product content here.</p>
      </CardContent>
    </Card>
  </div>
</template>
