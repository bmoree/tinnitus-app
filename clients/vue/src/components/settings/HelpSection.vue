<script setup lang="ts">
import { computed } from 'vue'
import { Capacitor } from '@capacitor/core'
import { useConfigStore } from '@/stores/config'
import { useAuthStore } from '@/stores/auth'
import { Card, CardHeader, CardContent } from '@/components/ui/card'
import { Mail, ExternalLink } from 'lucide-vue-next'

const configStore = useConfigStore()
const authStore = useAuthStore()

const mailtoLink = computed(() => {
  const email = configStore.config?.support_email ?? 'support@example.com'
  const platform = Capacitor.getPlatform()
  const userId = authStore.user?.id ?? 'unknown'
  const appVersion = import.meta.env.VITE_APP_VERSION ?? '1.0.0'
  const body = encodeURIComponent(
    `\n\n---\nApp: ${import.meta.env.VITE_APP_NAME ?? 'SaaS Starter'} v${appVersion}\nPlatform: ${platform}\nUser ID: ${userId}`,
  )
  const subject = encodeURIComponent('Support Request')
  return `mailto:${email}?subject=${subject}&body=${body}`
})
</script>

<template>
  <Card>
    <CardHeader>
      <h2 class="text-lg font-semibold">Help &amp; Support</h2>
    </CardHeader>
    <CardContent class="space-y-3">
      <p class="text-sm text-muted-foreground">
        Need help? Reach out to our support team.
      </p>
      <a
        :href="mailtoLink"
        class="inline-flex items-center gap-2 text-sm text-primary hover:underline"
      >
        <Mail class="size-4" />
        Contact Support
        <ExternalLink class="size-3" />
      </a>
    </CardContent>
  </Card>
</template>
