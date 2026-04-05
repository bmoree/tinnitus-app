import { Purchases } from '@revenuecat/purchases-js'

const RC_API_KEY = import.meta.env.VITE_REVENUECAT_WEB_API_KEY as string

let configured = false

export function configureRevenueCat(appUserId: string): void {
  if (configured) {
    return
  }
  if (!RC_API_KEY) {
    console.warn('[RevenueCat] VITE_REVENUECAT_WEB_API_KEY is not set')
    return
  }
  Purchases.configure(RC_API_KEY, appUserId)
  configured = true
}

export function isRevenueCatConfigured(): boolean {
  return configured
}

export function resetRevenueCat(): void {
  configured = false
}
