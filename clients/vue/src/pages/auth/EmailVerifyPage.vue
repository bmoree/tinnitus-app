<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import type { AxiosError } from 'axios'
import { api } from '@/lib/axios'
import { Button } from '@/components/ui/button'
import { Loader2 } from 'lucide-vue-next'

const loading = ref(false)
const formError = ref('')
const successMessage = ref('')

async function resend() {
  loading.value = true
  formError.value = ''
  successMessage.value = ''
  try {
    await api.post('/auth/email/resend')
    successMessage.value = 'Verification email resent. Please check your inbox.'
  } catch (e) {
    const err = e as AxiosError<{ message?: string }>
    if (err.response?.data?.message) {
      formError.value = err.response.data.message
    } else {
      formError.value = 'Something went wrong. Check your connection and try again.'
    }
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div>
    <h1 class="text-xl font-semibold mb-1">Check your email</h1>
    <p class="text-sm text-muted-foreground mt-2 mb-4">
      We sent a verification link to your email address. Click the link to activate your account.
    </p>

    <p v-if="successMessage" class="text-sm bg-secondary rounded-md px-3 py-2 mb-3">{{ successMessage }}</p>
    <p v-if="formError" class="text-sm text-destructive mb-3">{{ formError }}</p>

    <Button variant="outline" class="w-full" :disabled="loading" @click="resend">
      <Loader2 v-if="loading" class="size-4 animate-spin mr-2" />
      {{ loading ? '...' : 'Resend verification email' }}
    </Button>

    <p class="text-sm text-center mt-4 text-muted-foreground">
      <RouterLink to="/login" class="text-foreground font-semibold hover:underline">
        Back to sign in
      </RouterLink>
    </p>
  </div>
</template>
