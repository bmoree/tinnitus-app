import { Capacitor } from '@capacitor/core'
import { PushNotifications } from '@capacitor/push-notifications'
import { isNative } from '@/lib/capacitor'
import { api } from '@/lib/axios'
import type { Router } from 'vue-router'

let pushInitialized = false
let registrationHandle: Awaited<ReturnType<typeof PushNotifications.addListener>> | null = null
let actionHandle: Awaited<ReturnType<typeof PushNotifications.addListener>> | null = null

/**
 * Initialize FCM push notifications on native platforms.
 * Call AFTER login, not on app launch — Firebase must be configured first.
 *
 * MOB-09: Registers FCM token via POST /api/v1/devices
 * SPA-14: FCM push notification bridge in Vue SPA
 * MOB-11: Push notification tap deep-links to the generation result
 *
 * Requires google-services.json (Android) or GoogleService-Info.plist (iOS).
 * If Firebase is not configured, push silently skips without crashing.
 */
export async function initPushNotifications(router: Router): Promise<void> {
  if (!isNative() || pushInitialized) {
    return
  }
  pushInitialized = true

  // Check if PushNotifications plugin is available (may not be if Firebase isn't set up)
  if (!Capacitor.isPluginAvailable('PushNotifications')) {
    console.warn('Push notifications plugin not available')
    return
  }

  try {
    const permResult = await PushNotifications.requestPermissions()
    if (permResult.receive !== 'granted') {
      return
    }

    await PushNotifications.register()
  } catch (err) {
    console.warn('Push notifications unavailable (Firebase not configured):', err)
    return
  }

  // On registration success — send token to backend (MOB-09)
  registrationHandle = await PushNotifications.addListener('registration', async (token) => {
    try {
      await api.post('/devices', {
        token: token.value,
        platform: Capacitor.getPlatform(), // 'ios' or 'android'
      })
    } catch {
      // Silently fail — will retry on next app launch
    }
  })

  // On push notification tap — navigate to dashboard on tap (SC-4).
  // Template default: /generations/:id does not exist in this template.
  // Products should create a generation detail route and update this target.
  actionHandle = await PushNotifications.addListener('pushNotificationActionPerformed', (_notification) => {
    router.push('/dashboard')
  })
}

/**
 * Remove all push notification listeners and reset initialization state.
 * Call on logout or account deletion to prevent stale listeners.
 */
export async function cleanupPushNotifications(): Promise<void> {
  if (registrationHandle) {
    await registrationHandle.remove()
    registrationHandle = null
  }
  if (actionHandle) {
    await actionHandle.remove()
    actionHandle = null
  }
  pushInitialized = false
}
