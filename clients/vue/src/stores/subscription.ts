import { defineStore } from 'pinia'
import { ref } from 'vue'
import { Purchases } from '@revenuecat/purchases-js'

export const useSubscriptionStore = defineStore('subscription', () => {
  // State
  const isSubscribed = ref<boolean>(false)
  const plan = ref<string | null>(null)
  const entitlements = ref<string[]>([])
  const managementUrl = ref<string | null>(null)
  const expiresAt = ref<string | null>(null)
  const periodType = ref<string | null>(null)
  const loading = ref<boolean>(false)

  // Actions
  async function fetchSubscription() {
    loading.value = true
    try {
      const customerInfo = await Purchases.getSharedInstance().getCustomerInfo()

      const activeEntitlementKeys = Object.keys(customerInfo.entitlements.active)
      entitlements.value = activeEntitlementKeys
      isSubscribed.value = activeEntitlementKeys.length > 0
      managementUrl.value = customerInfo.managementURL ?? null

      // Extract details from the first active subscription
      const activeSubscriptions = Object.values(customerInfo.entitlements.active)
      if (activeSubscriptions.length > 0) {
        const firstSubscription = activeSubscriptions[0]
        plan.value = firstSubscription.productIdentifier ?? null
        expiresAt.value = firstSubscription.expiresDate?.toISOString() ?? null
        periodType.value = firstSubscription.periodType ?? null
      } else {
        plan.value = null
        expiresAt.value = null
        periodType.value = null
      }
    } catch (error) {
      console.error('[SubscriptionStore] Failed to fetch subscription:', error)
      // Leave state as default (unsubscribed) on error
    } finally {
      loading.value = false
    }
  }

  function reset() {
    isSubscribed.value = false
    plan.value = null
    entitlements.value = []
    managementUrl.value = null
    expiresAt.value = null
    periodType.value = null
    loading.value = false
  }

  return {
    isSubscribed,
    plan,
    entitlements,
    managementUrl,
    expiresAt,
    periodType,
    loading,
    fetchSubscription,
    reset,
  }
})
