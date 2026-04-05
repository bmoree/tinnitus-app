<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { LayoutDashboard, Settings, Sparkles } from 'lucide-vue-next'
import { navItems } from '@/nav.config'
import { useConfigStore } from '@/stores/config'

const route = useRoute()
const configStore = useConfigStore()
const filteredNavItems = computed(() =>
  navItems.filter(item => !item.requiresPaidMode || configStore.config?.paid_mode)
)

const iconMap: Record<string, unknown> = {
  LayoutDashboard,
  Settings,
  Sparkles,
}

function isActive(to: string): boolean {
  return route.path === to
}
</script>

<template>
  <nav class="fixed bottom-0 inset-x-0 z-40 bg-background border-t border-border md:hidden safe-area-bottom">
    <div class="flex items-center justify-around h-14">
      <RouterLink
        v-for="item in filteredNavItems"
        :key="item.to"
        :to="item.to"
        class="flex flex-col items-center justify-center flex-1 h-full text-xs gap-0.5 transition-colors"
        :class="isActive(item.to)
          ? 'text-primary'
          : 'text-muted-foreground'"
      >
        <component :is="iconMap[item.icon]" class="size-5" />
        <span>{{ item.label }}</span>
      </RouterLink>
    </div>
  </nav>
</template>

<style scoped>
.safe-area-bottom {
  padding-bottom: env(safe-area-inset-bottom);
}
</style>
