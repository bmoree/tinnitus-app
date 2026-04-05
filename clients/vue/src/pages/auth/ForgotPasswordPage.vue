<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useFormErrors } from '@/composables/useFormErrors'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Loader2 } from 'lucide-vue-next'

const authStore = useAuthStore()

const email = ref('')
const loading = ref(false)
const { errors, formError, clearErrors, handleError } = useFormErrors()
const successMessage = ref('')

function clearAll() {
  clearErrors()
  successMessage.value = ''
}

async function handleSubmit() {
  clearAll()
  loading.value = true
  try {
    await authStore.forgotPassword({ email: email.value })
    successMessage.value = "If an account exists for that email, we sent a reset link."
  } catch (e) {
    handleError(e)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div>
    <h1 class="text-xl font-semibold mb-1">Reset your password</h1>
    <p class="text-sm text-muted-foreground mt-1 mb-4">Enter your email and we'll send you a reset link.</p>

    <p v-if="successMessage" class="text-sm text-foreground bg-secondary rounded-md px-3 py-2 mb-4">
      {{ successMessage }}
    </p>
    <p v-if="formError" role="alert" aria-live="polite" class="text-sm text-destructive mb-3">{{ formError }}</p>

    <form v-if="!successMessage" class="flex flex-col gap-4" @submit.prevent="handleSubmit">
      <div>
        <label class="text-sm font-semibold mb-1 block" for="email">Email</label>
        <Input
          id="email"
          v-model="email"
          type="email"
          autocomplete="email"
          placeholder="you@example.com"
          :disabled="loading"
          required
        />
        <p v-if="errors.email?.length" role="alert" aria-live="polite" class="text-sm text-destructive mt-1">{{ errors.email[0] }}</p>
      </div>

      <Button type="submit" class="w-full" :disabled="loading">
        <Loader2 v-if="loading" class="size-4 animate-spin mr-2" />
        {{ loading ? '...' : 'Send reset link' }}
      </Button>
    </form>

    <p class="text-sm text-center mt-4 text-muted-foreground">
      <RouterLink to="/login" class="text-foreground font-semibold hover:underline">
        Back to sign in
      </RouterLink>
    </p>
  </div>
</template>
