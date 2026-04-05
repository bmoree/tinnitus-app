import { Capacitor } from '@capacitor/core'
import { App } from '@capacitor/app'
import { StatusBar, Style } from '@capacitor/status-bar'
import { Keyboard, KeyboardResize } from '@capacitor/keyboard'
import { Network } from '@capacitor/network'
import type { Router } from 'vue-router'

/**
 * Returns true if the app is running on the given native platform.
 */
export function isPlatform(platform: 'ios' | 'android' | 'web'): boolean {
  return Capacitor.getPlatform() === platform
}

/**
 * Returns true if the app is running inside a native Capacitor container.
 */
export function isNative(): boolean {
  return Capacitor.isNativePlatform()
}

/**
 * Register a callback for network connectivity changes on native platforms.
 * No-op on web — only registers when isNative() returns true.
 *
 * MOB-08: Triggers WS polling fallback when connectivity is lost on mobile.
 */
export function onNetworkChange(callback: (connected: boolean) => void): void {
  if (!isNative()) {
    return
  }

  Network.addListener('networkStatusChange', (status) => {
    callback(status.connected)
  })
}

/**
 * Initialize Capacitor native bridges.
 * Safe to call on web — all operations are guarded with isNative() checks.
 *
 * MOB-06: Configures StatusBar style per platform.
 * MOB-07: Registers Android hardware back button handler.
 */
export async function initCapacitor(router: Router): Promise<void> {
  if (!isNative()) {
    return
  }

  // MOB-06: Configure status bar style
  try {
    await StatusBar.setStyle({ style: Style.Light })
    if (isPlatform('android')) {
      await StatusBar.setBackgroundColor({ color: '#ffffff' })
    }
  } catch {
    // StatusBar plugin may not be available in all environments
  }

  // D-24: Keyboard handling — resize body so forms scroll above keyboard
  try {
    await Keyboard.setResizeMode({ mode: KeyboardResize.Body })
    await Keyboard.setScroll({ isDisabled: false })
  } catch {
    // Keyboard plugin may not be available in all environments
  }

  // MOB-07: Android hardware back button — navigate back or exit app
  App.addListener('backButton', ({ canGoBack }) => {
    if (canGoBack) {
      router.back()
    } else {
      App.exitApp()
    }
  })

  // MOB-09/SPA-14: Initialize push notifications lazily.
  // Waits for app to resume (or runs immediately) and checks auth state.
  // Separated from auth flow — push is a platform concern, not an auth side effect.
  const tryInitPush = async () => {
    const token = localStorage.getItem('auth_token')
    if (token) {
      const { initPushNotifications } = await import('@/lib/push')
      await initPushNotifications(router)
    }
  }

  // Try on launch (user may already be logged in)
  tryInitPush()

  // Also try when app resumes from background (token may have been set)
  App.addListener('appStateChange', ({ isActive }) => {
    if (isActive) {
      tryInitPush()
    }
  })
}
