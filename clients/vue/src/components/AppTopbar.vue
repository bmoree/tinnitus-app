<script setup lang="ts">
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'
import { LogOut } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'

const authStore = useAuthStore()
const router = useRouter()

async function signOut() {
  await authStore.logout()
  router.push('/login')
}
</script>

<template>
  <header class="h-14 bg-secondary border-b border-border flex items-center px-4 gap-4 shrink-0">
    <!-- App name -->
    <span class="text-sm font-semibold">{{ import.meta.env.VITE_APP_NAME || 'SaaS Starter' }}</span>

    <div class="flex-1" />

    <!-- User menu -->
    <div class="flex items-center gap-2">
      <span class="text-sm text-muted-foreground hidden sm:block">
        {{ authStore.user?.name }}
      </span>
      <Button variant="ghost" size="sm" class="gap-2" @click="signOut">
        <LogOut class="size-4" />
        <span class="hidden sm:inline">Sign out</span>
      </Button>
    </div>
  </header>
</template>
