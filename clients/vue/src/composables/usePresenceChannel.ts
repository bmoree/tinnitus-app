import { ref, onUnmounted } from 'vue'
import { echo } from '@/lib/echo'

interface PresenceMember {
  id: string | number
  name: string
}

/**
 * Subscribe to a presence channel. Tracks members automatically.
 *
 * Usage:
 *   const { members, listen } = usePresenceChannel(`product.session.${id}`)
 */
export function usePresenceChannel(channelName: string) {
  const members = ref<PresenceMember[]>([])
  const channel = echo.join(channelName)

  channel
    .here((users: PresenceMember[]) => {
      members.value = users
    })
    .joining((user: PresenceMember) => {
      members.value.push(user)
    })
    .leaving((user: PresenceMember) => {
      members.value = members.value.filter((m) => m.id !== user.id)
    })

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

  return { channel, members, listen, leave }
}
