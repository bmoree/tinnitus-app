import { ref, computed } from 'vue'
import type { ToastProps } from './Toast.vue'

const TOAST_LIMIT = 1
const TOAST_REMOVE_DELAY = 1000000

type ToasterToast = ToastProps & {
  id: string
  title?: string
  description?: string
  action?: unknown
}

let count = 0

function genId() {
  count = (count + 1) % Number.MAX_SAFE_INTEGER
  return count.toString()
}

const toasts = ref<ToasterToast[]>([])

function useToast() {
  function toast(props: Omit<ToasterToast, 'id'>) {
    const id = genId()
    const newToast = { ...props, id }

    toasts.value = [newToast, ...toasts.value].slice(0, TOAST_LIMIT)

    return {
      id,
      dismiss: () => dismiss(id),
      update: (props: Omit<ToasterToast, 'id'>) => update(id, props),
    }
  }

  function dismiss(toastId?: string) {
    toasts.value = toasts.value.map((t) =>
      !toastId || t.id === toastId ? { ...t, open: false } : t,
    )

    setTimeout(() => {
      toasts.value = toasts.value.filter((t) => t.open !== false)
    }, TOAST_REMOVE_DELAY)
  }

  function update(toastId: string, props: Omit<ToasterToast, 'id'>) {
    toasts.value = toasts.value.map((t) =>
      t.id === toastId ? { ...t, ...props } : t,
    )
  }

  return {
    toasts: computed(() => toasts.value),
    toast,
    dismiss,
  }
}

export { useToast }
