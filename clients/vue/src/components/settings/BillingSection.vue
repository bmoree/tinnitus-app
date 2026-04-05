<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { useSubscriptionStore } from '@/stores/subscription'
import { Card, CardHeader, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'

const subscriptionStore = useSubscriptionStore()

const formattedExpiry = computed(() =>
  subscriptionStore.expiresAt
    ? new Date(subscriptionStore.expiresAt).toLocaleDateString()
    : null,
)
</script>

<template>
  <!-- Subscribed state -->
  <Card v-if="subscriptionStore.isSubscribed">
    <CardHeader>
      <div class="flex items-center justify-between">
        <h2 class="text-lg font-semibold">Billing &amp; Subscription</h2>
        <Badge variant="default">Active</Badge>
      </div>
    </CardHeader>
    <CardContent>
      <div class="space-y-3">
        <div class="flex justify-between text-sm">
          <span class="text-muted-foreground">Current Plan</span>
          <span class="font-medium">{{ subscriptionStore.plan }}</span>
        </div>
        <div v-if="formattedExpiry" class="flex justify-between text-sm">
          <span class="text-muted-foreground">Next Renewal</span>
          <span>{{ formattedExpiry }}</span>
        </div>
        <div v-if="subscriptionStore.periodType" class="flex justify-between text-sm">
          <span class="text-muted-foreground">Billing Period</span>
          <span class="capitalize">{{ subscriptionStore.periodType }}</span>
        </div>
      </div>
      <div class="mt-4">
        <a
          v-if="subscriptionStore.managementUrl"
          :href="subscriptionStore.managementUrl"
          target="_blank"
          rel="noopener noreferrer"
        >
          <Button>Manage Billing</Button>
        </a>
      </div>
    </CardContent>
  </Card>

  <!-- Unsubscribed state -->
  <Card v-else>
    <CardHeader>
      <h2 class="text-lg font-semibold">Billing &amp; Subscription</h2>
    </CardHeader>
    <CardContent>
      <p class="text-sm text-muted-foreground mb-4">
        You don't have an active subscription.
      </p>
      <RouterLink to="/upgrade">
        <Button>Subscribe Now</Button>
      </RouterLink>
    </CardContent>
  </Card>
</template>
