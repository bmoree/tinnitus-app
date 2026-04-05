<script setup lang="ts">
import { ref } from 'vue'
import type { AxiosError } from 'axios'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogDescription,
  DialogFooter,
} from '@/components/ui/dialog'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Loader2 } from 'lucide-vue-next'

const props = defineProps<{
  open: boolean
}>()

const emit = defineEmits<{
  (e: 'update:open', value: boolean): void
}>()

const authStore = useAuthStore()
const router = useRouter()

const password = ref('')
const loading = ref(false)
const errors = ref<Record<string, string[]>>({})
const formError = ref('')

function clearErrors() {
  errors.value = {}
  formError.value = ''
}

function handleClose() {
  clearErrors()
  password.value = ''
  emit('update:open', false)
}

function handleError(e: unknown) {
  const err = e as AxiosError<{ errors?: Record<string, string[]>; message?: string }>
  if (err.response?.status === 422 && err.response.data.errors) {
    errors.value = err.response.data.errors
  } else if (err.response?.data?.message) {
    formError.value = err.response.data.message
  } else {
    formError.value = 'Something went wrong. Please try again.'
  }
}

async function handleConfirm() {
  clearErrors()
  loading.value = true
  try {
    await authStore.deleteAccount({ password: password.value })
    router.push('/login')
  } catch (e) {
    handleError(e)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <Dialog :open="open" @update:open="emit('update:open', $event)">
    <DialogContent>
      <DialogHeader>
        <DialogTitle>Delete account</DialogTitle>
        <DialogDescription>
          This action is permanent and cannot be undone. All your data will be deleted.
        </DialogDescription>
      </DialogHeader>

      <div v-if="open" class="flex flex-col gap-4 py-2">
        <p v-if="formError" class="text-sm text-destructive">{{ formError }}</p>

        <div>
          <label class="text-sm font-semibold mb-1 block" for="delete-password">
            Enter your password to confirm
          </label>
          <Input
            id="delete-password"
            v-model="password"
            type="password"
            autocomplete="off"
            placeholder="Enter your password to confirm"
            :disabled="loading"
            required
          />
          <p v-if="errors.password?.length" class="text-sm text-destructive mt-1">{{ errors.password[0] }}</p>
        </div>
      </div>

      <DialogFooter>
        <Button variant="outline" :disabled="loading" @click="handleClose">
          Cancel
        </Button>
        <Button variant="destructive" :disabled="loading" @click="handleConfirm">
          <Loader2 v-if="loading" class="size-4 animate-spin mr-2" />
          Delete my account
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
