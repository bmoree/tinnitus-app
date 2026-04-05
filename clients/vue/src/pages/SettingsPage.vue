<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useRoute } from 'vue-router'
import { useConfigStore } from '@/stores/config'
import ProfileSection from '@/components/settings/ProfileSection.vue'
import PasswordSection from '@/components/settings/PasswordSection.vue'
import DangerZoneSection from '@/components/settings/DangerZoneSection.vue'
import BillingSection from '@/components/settings/BillingSection.vue'
import HelpSection from '@/components/settings/HelpSection.vue'
import SkeletonList from '@/components/SkeletonList.vue'

const route = useRoute()
const configStore = useConfigStore()
const paidMode = computed(() => configStore.config?.paid_mode ?? false)
const emailVerified = ref(false)
const loading = ref(true)

onMounted(() => {
  configStore.fetchConfig()

  if (route.query.email_verified === 'true') {
    emailVerified.value = true
    setTimeout(() => {
      emailVerified.value = false
    }, 5000)
  }
  loading.value = false
})
</script>

<template>
  <div class="max-w-2xl mx-auto space-y-6">
    <h1 class="text-2xl font-semibold">Account Settings</h1>

    <div
      v-if="emailVerified"
      class="rounded-md border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-700 dark:text-green-400"
    >
      Your email address has been verified and updated successfully.
    </div>

    <SkeletonList v-if="loading" :count="4" />
    <template v-else>
      <ProfileSection />
      <PasswordSection />
      <BillingSection v-if="paidMode" />
      <HelpSection />
      <DangerZoneSection />
    </template>
  </div>
</template>
