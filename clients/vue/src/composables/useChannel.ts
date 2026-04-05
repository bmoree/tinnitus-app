import { onUnmounted } from 'vue'
import { echo } from '@/lib/echo'

/**
 * Subscribe to a private Echo channel. Auto-leaves on unmount.
 *
 * Usage:
 *   const { listen } = useChannel(`user.${userId}`)
 *   listen('.generation.completed', (data) => { ... })
 */
export function useChannel(channelName: string) {
  const channel = echo.private(channelName)

  function listen<T = unknown>(event: string, callback: (data: T) => void) {
    channel.listen(event, callback)
    return { stop: () => channel.stopListening(event) }
  }

  function leave() {
    echo.leave(channelName)
  }

  onUnmounted(() => {
    leave()
  })

  return { channel, listen, leave }
}
