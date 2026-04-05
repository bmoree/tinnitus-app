<script setup lang="ts">
import { ref } from 'vue'
import { useRouter, useRoute, RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useFormErrors } from '@/composables/useFormErrors'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Loader2 } from 'lucide-vue-next'

const authStore = useAuthStore()
const router = useRouter()
const route = useRoute()

const token = route.query.token as string
const email = route.query.email as string

const password = ref('')
const password_confirmation = ref('')
const loading = ref(false)
const { errors, formError, clearErrors, handleError } = useFormErrors()

async function handleSubmit() {
  clearErrors()
  loading.value = true
  try {
    await authStore.resetPassword({
      token,
      email,
      password: password.value,
      password_confirmation: password_confirmation.value,
    })
    router.push('/login')
  } catch (e) {
    handleError(e)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div>
    <h1 class="text-xl font-semibold mb-1">Set new password</h1>

    <!-- Invalid/missing token state -->
    <template v-if="!token || !email">
      <p class="text-sm text-destructive mt-2">
        This password reset link is invalid or has expired. Request a new one.
      </p>
      <RouterLink to="/forgot-password" class="text-sm font-semibold hover:underline mt-3 block">
        Request a new reset link
      </RouterLink>
    </template>

    <!-- Valid token state -->
    <template v-else>
      <p v-if="formError" role="alert" aria-live="polite" class="text-sm text-destructive mt-2 mb-3">{{ formError }}</p>

      <!-- Read-only email display -->
      <div class="mt-4 mb-2">
        <p class="text-sm font-semibold mb-1">Email</p>
        <p class="text-sm text-muted-foreground">{{ email }}</p>
      </div>

      <form class="flex flex-col gap-4 mt-2" @submit.prevent="handleSubmit">
        <div>
          <label class="text-sm font-semibold mb-1 block" for="password">New password</label>
          <Input
            id="password"
            v-model="password"
            type="password"
            autocomplete="new-password"
            placeholder="••••••••"
            :disabled="loading"
            required
          />
          <p v-if="errors.password?.length" role="alert" aria-live="polite" class="text-sm text-destructive mt-1">{{ errors.password[0] }}</p>
        </div>

        <div>
          <label class="text-sm font-semibold mb-1 block" for="password_confirmation">Confirm password</label>
          <Input
            id="password_confirmation"
            v-model="password_confirmation"
            type="password"
            autocomplete="new-password"
            placeholder="••••••••"
            :disabled="loading"
            required
          />
          <p v-if="errors.password_confirmation?.length" role="alert" aria-live="polite" class="text-sm text-destructive mt-1">{{ errors.password_confirmation[0] }}</p>
        </div>

        <Button type="submit" class="w-full" :disabled="loading">
          <Loader2 v-if="loading" class="size-4 animate-spin mr-2" />
          {{ loading ? '...' : 'Set new password' }}
        </Button>
      </form>
    </template>
  </div>
</template>
