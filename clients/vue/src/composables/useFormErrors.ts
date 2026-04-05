import { ref } from 'vue'
import type { Ref } from 'vue'
import type { AxiosError } from 'axios'

export interface UseFormErrors {
  errors: Ref<Record<string, string[]>>
  formError: Ref<string>
  clearErrors: () => void
  handleError: (err: unknown) => void
}

export function useFormErrors(): UseFormErrors {
  const errors = ref<Record<string, string[]>>({})
  const formError = ref('')

  function clearErrors(): void {
    errors.value = {}
    formError.value = ''
  }

  function handleError(err: unknown): void {
    const axiosErr = err as AxiosError<{ errors?: Record<string, string[]>; message?: string }>

    if (axiosErr.response?.status === 422 && axiosErr.response.data?.errors) {
      errors.value = axiosErr.response.data.errors
    } else if (axiosErr.response?.status === 403 && axiosErr.response.data?.message) {
      formError.value = axiosErr.response.data.message
    } else if (axiosErr.response?.data?.message) {
      formError.value = axiosErr.response.data.message
    } else {
      formError.value = 'Something went wrong. Check your connection and try again.'
    }
  }

  return { errors, formError, clearErrors, handleError }
}
