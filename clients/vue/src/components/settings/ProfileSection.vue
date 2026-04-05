<script setup lang="ts">
import { ref, watch } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useFormErrors } from '@/composables/useFormErrors'
import { Card, CardHeader, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Loader2 } from 'lucide-vue-next'

const authStore = useAuthStore()

const name = ref(authStore.user?.name ?? '')
const email = ref(authStore.user?.email ?? '')
const loading = ref(false)
const resendLoading = ref(false)
const { errors, clearErrors, handleError } = useFormErrors()
const saved = ref(false)

// Keep fields in sync if user object changes (e.g. after fetchUser)
watch(
  () => authStore.user,
  (newUser) => {
    if (newUser) {
      name.value = newUser.name
      email.value = newUser.email
    }
  },
)

async function handleSubmit() {
  clearErrors()
  loading.value = true
  try {
    await authStore.updateProfile({ name: name.value, email: email.value })
    saved.value = true
    setTimeout(() => {
      saved.value = false
    }, 3000)
  } catch (e) {
    handleError(e)
  } finally {
    loading.value = false
  }
}

async function handleResend() {
  resendLoading.value = true
  try {
    await authStore.resendPendingEmailVerification()
  } finally {
    resendLoading.value = false
  }
}

async function handleCancelPending() {
  try {
    await authStore.cancelPendingEmail()
  } catch {
    // Silently fail — user can retry
  }
}
</script>

<template>
  <Card>
    <CardHeader>
      <h2 class="text-lg font-semibold">Profile</h2>
    </CardHeader>
    <CardContent>
      <form class="flex flex-col gap-4" @submit.prevent="handleSubmit">
        <div>
          <label class="text-sm font-semibold mb-1 block" for="profile-name">Name</label>
          <Input
            id="profile-name"
            v-model="name"
            type="text"
            autocomplete="name"
            placeholder="Your name"
            :disabled="loading"
            required
          />
          <p v-if="errors.name?.length" role="alert" aria-live="polite" class="text-sm text-destructive mt-1">{{ errors.name[0] }}</p>
        </div>

        <div>
          <label class="text-sm font-semibold mb-1 block" for="profile-email">Email</label>
          <Input
            id="profile-email"
            v-model="email"
            type="email"
            autocomplete="email"
            placeholder="you@example.com"
            :disabled="loading"
            required
          />
          <div v-if="authStore.user?.has_pending_email" class="flex items-center gap-2 text-sm text-muted-foreground mt-1">
            <span>→ pending: {{ authStore.user.pending_email }}</span>
            <button
              type="button"
              class="text-xs underline hover:text-foreground"
              :disabled="resendLoading"
              @click="handleResend"
            >
              {{ resendLoading ? 'Sending...' : 'Resend' }}
            </button>
            <button
              type="button"
              class="text-xs text-destructive hover:text-destructive/80"
              @click="handleCancelPending"
            >
              ×
            </button>
          </div>
          <p v-if="errors.email?.length" role="alert" aria-live="polite" class="text-sm text-destructive mt-1">{{ errors.email[0] }}</p>
        </div>

        <div class="flex items-center gap-4">
          <Button type="submit" :disabled="loading">
            <Loader2 v-if="loading" class="size-4 animate-spin mr-2" />
            Save changes
          </Button>
          <p v-if="saved" class="text-sm text-green-600">Profile updated.</p>
        </div>
      </form>
    </CardContent>
  </Card>
</template>
