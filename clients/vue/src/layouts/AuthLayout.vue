<script setup lang="ts">
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-background">
    <div class="w-full max-w-[400px] px-4">
      <p class="text-2xl font-semibold text-center mb-6">{{ import.meta.env.VITE_APP_NAME || 'SaaS Starter' }}</p>
      <div class="rounded-lg border bg-card text-card-foreground shadow-sm p-8">
        <slot />
      </div>
    </div>
  </div>
</template>
