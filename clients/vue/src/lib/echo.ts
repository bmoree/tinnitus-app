import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

// Pusher must be on window for Echo
window.Pusher = Pusher

const echo = new Echo({
  broadcaster: 'reverb',
  key: import.meta.env.VITE_REVERB_APP_KEY,
  wsHost: import.meta.env.VITE_REVERB_HOST,
  wsPort: Number(import.meta.env.VITE_REVERB_PORT) || 443,
  wssPort: Number(import.meta.env.VITE_REVERB_PORT) || 443,
  forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
  enabledTransports: ['ws', 'wss'],
  authEndpoint: `${import.meta.env.VITE_API_URL || ''}/broadcasting/auth`,
  auth: {
    headers: {
      Authorization: `Bearer ${localStorage.getItem('auth_token') || ''}`,
    },
  },
})

/**
 * Re-set the Bearer token on Echo's auth headers.
 * Call this after login so private channel auth uses the fresh token.
 */
export function updateEchoAuth(): void {
  const token = localStorage.getItem('auth_token') || ''
  echo.connector.options.auth.headers.Authorization = `Bearer ${token}`
}

export { echo }
