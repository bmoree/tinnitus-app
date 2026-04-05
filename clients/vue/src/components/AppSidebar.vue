<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { LayoutDashboard, Settings, Sparkles, ChevronLeft } from 'lucide-vue-next'
import { navItems } from '@/nav.config'
import { useConfigStore } from '@/stores/config'
import {
  TooltipProvider,
  Tooltip,
  TooltipTrigger,
  TooltipContent,
} from '@/components/ui/tooltip'

const props = defineProps<{
  collapsed: boolean
}>()

const emit = defineEmits<{
  (e: 'update:collapsed', value: boolean): void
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

function toggleCollapsed() {
  const next = !props.collapsed
  localStorage.setItem('nav_collapsed', String(next))
  emit('update:collapsed', next)
}

const configStore = useConfigStore()
const filteredNavItems = computed(() =>
  navItems.filter(item => !item.requiresPaidMode || configStore.config?.paid_mode)
)

const sidebarWidth = computed(() => (props.collapsed ? '56px' : '220px'))
</script>

<template>
  <aside
    class="hidden md:flex flex-col bg-secondary border-r border-border h-screen sticky top-0 overflow-hidden shrink-0"
    :style="{ width: sidebarWidth, transition: 'width 200ms ease' }"
  >
    <!-- Nav items -->
    <nav class="flex-1 flex flex-col gap-1 p-2 mt-2">
      <template v-for="item in filteredNavItems" :key="item.to">
        <!-- Collapsed: wrap in tooltip -->
        <TooltipProvider v-if="collapsed" :delay-duration="100">
          <Tooltip>
            <TooltipTrigger as-child>
              <RouterLink
                :to="item.to"
                :title="item.label"
                class="flex items-center justify-center min-h-[44px] rounded-md px-2 transition-colors"
                :class="isActive(item.to)
                  ? 'border-l-[3px] border-primary bg-secondary text-primary'
                  : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground'"
              >
                <component :is="iconMap[item.icon]" class="size-5 shrink-0" />
              </RouterLink>
            </TooltipTrigger>
            <TooltipContent side="right">{{ item.label }}</TooltipContent>
          </Tooltip>
        </TooltipProvider>

        <!-- Expanded: full nav item -->
        <RouterLink
          v-else
          :to="item.to"
          :title="item.label"
          class="flex items-center gap-3 min-h-[44px] rounded-md px-3 transition-colors text-sm font-medium"
          :class="isActive(item.to)
            ? 'border-l-[3px] border-primary bg-secondary text-primary'
            : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground'"
        >
          <component :is="iconMap[item.icon]" class="size-5 shrink-0" />
          <span class="truncate">{{ item.label }}</span>
        </RouterLink>
      </template>
    </nav>

    <!-- Collapse toggle -->
    <div class="p-2 border-t border-border">
      <button
        class="flex items-center justify-center w-full min-h-[44px] rounded-md text-muted-foreground hover:bg-accent hover:text-accent-foreground transition-colors"
        :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
        @click="toggleCollapsed"
      >
        <ChevronLeft
          class="size-5 transition-transform duration-200"
          :class="{ 'rotate-180': collapsed }"
        />
      </button>
    </div>
  </aside>
</template>
