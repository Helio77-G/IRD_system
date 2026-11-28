import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

window.Pusher = Pusher

let echoInstance = null

/**
 * Lazily instantiate Laravel Echo connected to Laravel Reverb WebSocket Server.
 */
export function getEchoClient() {
  if (echoInstance) {
    return echoInstance
  }

  const staffToken = localStorage.getItem('ird_staff_token')
  const qrSessionToken = localStorage.getItem('ird_qr_session_token')
  const apiOrigin = (import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api/v1')
    .replace(/\/api\/v1\/?$/, '')

  echoInstance = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST || 'localhost',
    wsPort: Number(import.meta.env.VITE_REVERB_PORT || 8080),
    wssPort: Number(import.meta.env.VITE_REVERB_PORT || 8080),
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME || 'http') === 'https',
    enabledTransports: ['ws', 'wss'],
    authEndpoint: `${apiOrigin}/broadcasting/auth`,
    auth: {
      headers: {
        ...(staffToken ? { Authorization: `Bearer ${staffToken}` } : {}),
        ...(qrSessionToken ? { 'X-QR-Session-Token': qrSessionToken } : {}),
      },
    },
  })

  return echoInstance
}

export function disconnectEchoClient() {
  if (echoInstance) {
    echoInstance.disconnect()
    echoInstance = null
  }
}
