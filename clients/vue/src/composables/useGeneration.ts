import { ref, onUnmounted, type Ref } from 'vue'
import { echo } from '@/lib/echo'
import { useChannel } from '@/composables/useChannel'
import { api } from '@/lib/axios'
import { useToast } from '@/components/ui/toast/use-toast'
import { isNative, onNetworkChange } from '@/lib/capacitor'

interface GenerationEvent {
  id: string
  type: string
  status: string
  result_url?: string
  completed_at?: string
  error?: string
  failed_at?: string
}

interface GenerationState {
  id: string
  status: Ref<string>
  resultUrl: Ref<string | null>
  error: Ref<string | null>
  isComplete: Ref<boolean>
  isFailed: Ref<boolean>
  isProcessing: Ref<boolean>
}

/**
 * Track a generation job in real-time via WebSocket.
 * Falls back to HTTP polling when the WS connection drops.
 *
 * WS-07: Listens to Reverb and updates status without polling
 * WS-08: Falls back to HTTP poll on WS disconnect (checked every 5s)
 * WS-09: Toast fires automatically on GenerationCompleted and GenerationFailed
 *
 * Usage:
 *   const gen = useGeneration(userId, generationId)
 *   // gen.status, gen.resultUrl, gen.error are reactive refs
 */
export function useGeneration(userId: string, generationId: string): GenerationState {
  const status = ref('pending')
  const resultUrl = ref<string | null>(null)
  const error = ref<string | null>(null)
  const isComplete = ref(false)
  const isFailed = ref(false)
  const isProcessing = ref(false)

  const { toast } = useToast()
  const { listen } = useChannel(`user.${userId}`)

  let pollTimer: ReturnType<typeof setInterval> | null = null
  let reconnectTimer: ReturnType<typeof setInterval> | null = null

  // --- WebSocket event handlers ---

  listen<GenerationEvent>('.generation.started', (data) => {
    if (data.id !== generationId) { return }
    status.value = data.status
    isProcessing.value = true
  })

  listen<GenerationEvent>('.generation.completed', (data) => {
    if (data.id !== generationId) { return }
    status.value = data.status
    resultUrl.value = data.result_url ?? null
    isComplete.value = true
    isProcessing.value = false
    stopPolling()

    // WS-09: Toast on completion
    toast({
      title: 'Generation complete',
      description: `Your ${data.type} generation is ready.`,
    })
  })

  listen<GenerationEvent>('.generation.failed', (data) => {
    if (data.id !== generationId) { return }
    status.value = data.status
    error.value = data.error ?? 'Generation failed'
    isFailed.value = true
    isProcessing.value = false
    stopPolling()

    toast({
      title: 'Generation failed',
      description: data.error ?? 'Something went wrong.',
      variant: 'destructive',
    })
  })

  // --- Polling fallback (WS-08) ---

  async function pollStatus(): Promise<void> {
    try {
      const { data } = await api.get(`/generations/${generationId}`)
      const gen = data.data ?? data
      status.value = gen.status
      resultUrl.value = gen.result_url ?? null
      error.value = gen.error ?? null

      if (gen.status === 'completed') {
        isComplete.value = true
        isProcessing.value = false
        stopPolling()
        toast({
          title: 'Generation complete',
          description: `Your ${gen.type} generation is ready.`,
        })
      } else if (gen.status === 'failed') {
        isFailed.value = true
        isProcessing.value = false
        stopPolling()
      } else if (gen.status === 'processing') {
        isProcessing.value = true
      }
    } catch {
      // Silently ignore poll errors — retry next interval
    }
  }

  function startPolling(): void {
    if (pollTimer) { return }
    // Single immediate poll, then every 5 seconds
    pollStatus()
    pollTimer = setInterval(pollStatus, 5000)
  }

  function stopPolling(): void {
    if (pollTimer) {
      clearInterval(pollTimer)
      pollTimer = null
    }
    if (reconnectTimer) {
      clearInterval(reconnectTimer)
      reconnectTimer = null
    }
  }

  // Monitor Echo/Pusher connection state — start polling if WS drops (WS-08)
  function checkConnection(): void {
    const state = echo.connector?.pusher?.connection?.state
    if (state === 'disconnected' || state === 'unavailable' || state === 'failed') {
      if (!pollTimer && !isComplete.value && !isFailed.value) {
        startPolling()
      }
    }
  }

  reconnectTimer = setInterval(checkConnection, 5000)

  // MOB-08: On native platforms, also trigger polling when network is lost
  if (isNative()) {
    onNetworkChange((connected) => {
      if (!connected && !pollTimer && !isComplete.value && !isFailed.value) {
        startPolling()
      }
    })
  }

  onUnmounted(() => {
    stopPolling()
  })

  return {
    id: generationId,
    status,
    resultUrl,
    error,
    isComplete,
    isFailed,
    isProcessing,
  }
}
