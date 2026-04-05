<script setup lang="ts">
import { ref } from 'vue'
import { useRouter, useRoute, RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useFormErrors } from '@/composables/useFormErrors'
import { safeRedirect } from '@/router/index'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Loader2 } from 'lucide-vue-next'

const authStore = useAuthStore()
const router = useRouter()
const route = useRoute()

const email = ref('')
const password = ref('')
const loading = ref(false)
const { errors, formError, clearErrors, handleError } = useFormErrors()

function handleLoginError(e: unknown) {
  // Special handling: 403 on login means unverified email
  const err = e as { response?: { status?: number; data?: { message?: string } } }
  if (err.response?.status === 403) {
    formError.value = 'Please verify your email before signing in.'
  } else {
    handleError(e)
  }
}

async function handleSubmit() {
  clearErrors()
  loading.value = true
  try {
    await authStore.login({ email: email.value, password: password.value })
    router.push(safeRedirect(route.query.redirect as string))
  } catch (e) {
    handleLoginError(e)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div>
    <h1 class="text-xl font-semibold mb-1">Sign in to your account</h1>
    <p v-if="formError" role="alert" aria-live="polite" class="text-sm text-destructive mt-2 mb-3">{{ formError }}</p>

    <form class="mt-4 flex flex-col gap-4" @submit.prevent="handleSubmit">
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

      <div>
        <label class="text-sm font-semibold mb-1 block" for="password">Password</label>
        <Input
          id="password"
          v-model="password"
          type="password"
          autocomplete="current-password"
          placeholder="••••••••"
          :disabled="loading"
          required
        />
        <p v-if="errors.password?.length" role="alert" aria-live="polite" class="text-sm text-destructive mt-1">{{ errors.password[0] }}</p>
        <RouterLink to="/forgot-password" class="text-xs text-muted-foreground hover:underline mt-1 block">
          Forgot your password?
        </RouterLink>
      </div>

      <Button type="submit" class="w-full" :disabled="loading">
        <Loader2 v-if="loading" class="size-4 animate-spin mr-2" />
        {{ loading ? '...' : 'Sign in' }}
      </Button>
    </form>

    <p class="text-sm text-center mt-4 text-muted-foreground">
      Don't have an account?
      <RouterLink to="/register" class="text-foreground font-semibold hover:underline">
        Create one
      </RouterLink>
    </p>
  </div>
</template>
