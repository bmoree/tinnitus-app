<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useConfigStore } from '@/stores/config'
import { useFormErrors } from '@/composables/useFormErrors'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Loader2 } from 'lucide-vue-next'

const authStore = useAuthStore()
const configStore = useConfigStore()
const router = useRouter()

const name = ref('')
const email = ref('')
const password = ref('')
const password_confirmation = ref('')
const tosAccepted = ref(false)
const loading = ref(false)
const { errors, formError, clearErrors, handleError } = useFormErrors()

onMounted(() => {
  configStore.fetchConfig()
})

async function handleSubmit() {
  clearErrors()
  loading.value = true
  try {
    await authStore.register({
      name: name.value,
      email: email.value,
      password: password.value,
      password_confirmation: password_confirmation.value,
      tos_accepted: tosAccepted.value,
      tos_version: configStore.config?.tos_version ?? '1.0',
    })
    router.push('/email/verify')
  } catch (e) {
    handleError(e)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div>
    <h1 class="text-xl font-semibold mb-1">Create your account</h1>
    <p v-if="formError" role="alert" aria-live="polite" class="text-sm text-destructive mt-2 mb-3">{{ formError }}</p>

    <form class="mt-4 flex flex-col gap-4" @submit.prevent="handleSubmit">
      <div>
        <label class="text-sm font-semibold mb-1 block" for="name">Name</label>
        <Input
          id="name"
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

      <div class="flex items-start gap-2">
        <input
          id="tos_accepted"
          v-model="tosAccepted"
          type="checkbox"
          :disabled="loading"
          class="mt-1 size-4 rounded border-border text-primary focus:ring-primary"
        />
        <label for="tos_accepted" class="text-sm leading-tight">
          I agree to the
          <a
            :href="configStore.config?.tos_url ?? '#'"
            target="_blank"
            rel="noopener noreferrer"
            class="text-primary hover:underline"
          >Terms of Service</a>
          and
          <a
            :href="configStore.config?.privacy_url ?? '#'"
            target="_blank"
            rel="noopener noreferrer"
            class="text-primary hover:underline"
          >Privacy Policy</a>
        </label>
      </div>
      <p v-if="errors.tos_accepted?.length" role="alert" aria-live="polite" class="text-sm text-destructive -mt-3">{{ errors.tos_accepted[0] }}</p>

      <Button type="submit" class="w-full" :disabled="loading">
        <Loader2 v-if="loading" class="size-4 animate-spin mr-2" />
        {{ loading ? '...' : 'Create account' }}
      </Button>
    </form>

    <p class="text-sm text-center mt-4 text-muted-foreground">
      Already have an account?
      <RouterLink to="/login" class="text-foreground font-semibold hover:underline">
        Sign in
      </RouterLink>
    </p>
  </div>
</template>
