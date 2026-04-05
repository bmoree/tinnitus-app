<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { LayoutDashboard, Settings, Sparkles } from 'lucide-vue-next'
import { navItems } from '@/nav.config'
import { useConfigStore } from '@/stores/config'
import {
  Sheet,
  SheetContent,
  SheetHeader,
  SheetTitle,
} from '@/components/ui/sheet'

const props = defineProps<{
  open: boolean
}>()

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void
}>()

const route = useRoute()

const iconMap: Record<string, unknown> = {
  LayoutDashboard,
  Settings,
  Sparkles,
}

function isActive(to: string): boolean {
  return route.path === to
}

const configStore = useConfigStore()
const filteredNavItems = computed(() =>
  navItems.filter(item => !item.requiresPaidMode || configStore.config?.paid_mode)
)

function handleNavClick() {
  emit('update:open', false)
}
</script>

<template>
  <Sheet :open="props.open" @update:open="emit('update:open', $event)">
    <SheetContent side="left" class="w-[280px] p-0">
      <SheetHeader class="px-4 py-4 border-b border-border">
        <SheetTitle class="text-left text-sm font-semibold">{{ import.meta.env.VITE_APP_NAME || 'SaaS Starter' }}</SheetTitle>
      </SheetHeader>

      <nav class="flex flex-col gap-1 p-2 mt-2">
        <RouterLink
          v-for="item in filteredNavItems"
          :key="item.to"
          :to="item.to"
          :title="item.label"
          class="flex items-center gap-3 min-h-[44px] rounded-md px-3 transition-colors text-sm font-medium"
          :class="isActive(item.to)
            ? 'border-l-[3px] border-primary bg-secondary text-primary'
            : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground'"
          @click="handleNavClick"
        >
          <component :is="iconMap[item.icon]" class="size-5 shrink-0" />
          <span>{{ item.label }}</span>
        </RouterLink>
      </nav>
    </SheetContent>
  </Sheet>
</template>
