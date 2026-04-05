<script setup lang="ts">
import { ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useFormErrors } from '@/composables/useFormErrors'
import { Card, CardHeader, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Loader2 } from 'lucide-vue-next'

const authStore = useAuthStore()

const currentPassword = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const loading = ref(false)
const { errors, clearErrors, handleError } = useFormErrors()
const saved = ref(false)

async function handleSubmit() {
  clearErrors()
  loading.value = true
  try {
    await authStore.changePassword({
      current_password: currentPassword.value,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
    })
    currentPassword.value = ''
    password.value = ''
    passwordConfirmation.value = ''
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
</script>

<template>
  <Card>
    <CardHeader>
      <h2 class="text-lg font-semibold">Password</h2>
    </CardHeader>
    <CardContent>
      <form class="flex flex-col gap-4" @submit.prevent="handleSubmit">
        <div>
          <label class="text-sm font-semibold mb-1 block" for="current-password">Current password</label>
          <Input
            id="current-password"
            v-model="currentPassword"
            type="password"
            autocomplete="current-password"
            placeholder="••••••••"
            :disabled="loading"
            required
          />
          <p v-if="errors.current_password?.length" role="alert" aria-live="polite" class="text-sm text-destructive mt-1">{{ errors.current_password[0] }}</p>
        </div>

        <div>
          <label class="text-sm font-semibold mb-1 block" for="new-password">New password</label>
          <Input
            id="new-password"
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
          <label class="text-sm font-semibold mb-1 block" for="confirm-password">Confirm new password</label>
          <Input
            id="confirm-password"
            v-model="passwordConfirmation"
            type="password"
            autocomplete="new-password"
            placeholder="••••••••"
            :disabled="loading"
            required
          />
          <p v-if="errors.password_confirmation?.length" role="alert" aria-live="polite" class="text-sm text-destructive mt-1">{{ errors.password_confirmation[0] }}</p>
        </div>

        <div class="flex items-center gap-4">
          <Button type="submit" :disabled="loading">
            <Loader2 v-if="loading" class="size-4 animate-spin mr-2" />
            Change password
          </Button>
          <p v-if="saved" class="text-sm text-green-600">Password changed.</p>
        </div>
      </form>
    </CardContent>
  </Card>
</template>
