<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter, useRoute, RouterLink } from 'vue-router'
import { Purchases } from '@revenuecat/purchases-js'
import { useSubscriptionStore } from '@/stores/subscription'
import { safeRedirect } from '@/router/index'
import { useToast } from '@/components/ui/toast/use-toast'
import { Button } from '@/components/ui/button'
import { Loader2 } from 'lucide-vue-next'
import SkeletonCard from '@/components/SkeletonCard.vue'

const paywallContainer = ref<HTMLElement | null>(null)
const error = ref<string | null>(null)
const loading = ref(true)
const restoring = ref(false)
const subscriptionStore = useSubscriptionStore()
const router = useRouter()
const route = useRoute()
const { toast } = useToast()

async function restorePurchases() {
  restoring.value = true
  try {
    const customerInfo = await Purchases.getSharedInstance().restorePurchases()
    if (customerInfo && Object.keys(customerInfo.entitlements.active).length > 0) {
      await subscriptionStore.fetchSubscription()
      toast({ title: 'Purchases restored', description: 'Your subscription has been restored successfully.' })
      router.push(safeRedirect(route.query.redirect as string))
    } else {
      toast({ title: 'No purchases found', description: 'We could not find any previous purchases to restore.', variant: 'destructive' })
    }
  } catch (e) {
    console.error('[UpgradePage] restorePurchases error:', e)
    toast({ title: 'Restore failed', description: 'Unable to restore purchases. Please try again.', variant: 'destructive' })
  } finally {
    restoring.value = false
  }
}

onMounted(async () => {
  if (subscriptionStore.isSubscribed) {
    loading.value = false
    return
  }

  loading.value = false

  if (!paywallContainer.value) {
    return
  }

  try {
    const result = await Purchases.getSharedInstance().presentPaywall({
      htmlTarget: paywallContainer.value,
    })

    // result indicates purchase success — check if purchase was made
    if (result && result.customerInfo) {
      // Refresh subscription state from RC
      await subscriptionStore.fetchSubscription()

      // Redirect to dashboard or original route (per D-04)
      router.push(safeRedirect(route.query.redirect as string))
    }
  } catch (e) {
    console.error('[UpgradePage] presentPaywall error:', e)
    error.value = 'Unable to load pricing plans. Please try again later.'
  }
})
</script>

<template>
  <div class="max-w-4xl mx-auto">
    <h1 class="text-2xl font-semibold mb-2">Upgrade Your Plan</h1>
    <p class="text-muted-foreground mb-6">Choose a plan to unlock premium features.</p>

    <!-- Loading skeleton -->
    <SkeletonCard v-if="loading" :lines="2" />

    <template v-else>
      <!-- Already subscribed message -->
      <div
        v-if="subscriptionStore.isSubscribed"
        class="rounded-lg border border-border bg-muted/50 p-4 text-sm text-muted-foreground"
      >
        You're already subscribed to {{ subscriptionStore.plan }}.
        <RouterLink to="/settings" class="text-primary underline hover:text-primary/80 ml-1">
          Manage your subscription
        </RouterLink>
      </div>

      <!-- Error state -->
      <div
        v-else-if="error"
        class="rounded-lg border border-destructive/50 bg-destructive/10 p-4 text-sm text-destructive"
      >
        {{ error }}
      </div>

      <!-- Paywall container — RC renders inside this div -->
      <div
        v-else
        ref="paywallContainer"
        class="min-h-[400px]"
      />

      <!-- Restore purchases -->
      <div v-if="!subscriptionStore.isSubscribed" class="mt-4 text-center">
        <Button
          variant="ghost"
          size="sm"
          :disabled="restoring"
          @click="restorePurchases"
        >
          <Loader2 v-if="restoring" class="size-4 animate-spin mr-2" />
          Restore Purchases
        </Button>
      </div>
    </template>
  </div>
</template>
