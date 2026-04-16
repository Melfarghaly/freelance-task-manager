/**
 * Laravel Echo + Pusher configuration
 *
 * Usage:
 *   import { getEcho, destroyEcho } from '@/lib/echo'
 *
 *   // Subscribe to the current user's private notification channel
 *   const echo = getEcho(token)
 *   echo.private(`App.Models.User.${userId}`)
 *       .notification((notification) => { ... })
 *
 *   // Clean up on logout
 *   destroyEcho()
 */

import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

let echoInstance = null

export function getEcho(authToken) {
  if (echoInstance) return echoInstance

  // Pusher credentials injected at build time via .env
  const appKey     = import.meta.env.VITE_PUSHER_APP_KEY     || ''
  const appCluster = import.meta.env.VITE_PUSHER_APP_CLUSTER || 'mt1'
  const authEndpoint = (import.meta.env.VITE_API_URL || '/api') + '/broadcasting/auth'

  echoInstance = new Echo({
    broadcaster: 'pusher',
    key:         appKey,
    cluster:     appCluster,
    forceTLS:    true,
    // Attach the Bearer token for private-channel auth
    authorizer: (channel) => ({
      authorize: (socketId, callback) => {
        fetch(authEndpoint, {
          method:  'POST',
          headers: {
            'Content-Type':  'application/json',
            'Accept':        'application/json',
            'Authorization': `Bearer ${authToken}`,
          },
          body: JSON.stringify({ socket_id: socketId, channel_name: channel.name }),
        })
          .then((res) => res.json())
          .then((data) => callback(false, data))
          .catch((err) => callback(true, err))
      },
    }),
  })

  return echoInstance
}

export function destroyEcho() {
  if (echoInstance) {
    echoInstance.disconnect()
    echoInstance = null
  }
}
