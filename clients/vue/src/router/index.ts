import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useSubscriptionStore } from '@/stores/subscription'
import { configureRevenueCat, isRevenueCatConfigured } from '@/plugins/revenuecat'
import { isNative } from '@/lib/capacitor'
import { useConfigStore } from '@/stores/config'

/**
 * Validates a redirect path is safe (relative, no protocol-relative).
 * Prevents open redirect attacks via query params.
 */
function safeRedirect(path: string | undefined | null, fallback: string = '/dashboard'): string {
  if (!path || typeof path !== 'string') {
    return fallback
  }
  // Must start with / but not // (protocol-relative URL)
  if (path.startsWith('/') && !path.startsWith('//')) {
    return path
  }
  return fallback
}

const routes: RouteRecordRaw[] = [
  // Onboarding (first-launch flow — before auth)
  {
    path: '/onboarding',
    name: 'onboarding',
    component: () => import('@/pages/OnboardingPage.vue'),
    meta: { layout: 'auth', requiresGuest: true },
  },
  // Auth pages (guest only — redirect to dashboard if already logged in)
  {
    path: '/login',
    name: 'login',
    component: () => import('@/pages/auth/LoginPage.vue'),
    meta: { requiresGuest: true, layout: 'auth' },
  },
  {
    path: '/register',
    name: 'register',
    component: () => import('@/pages/auth/RegisterPage.vue'),
    meta: { requiresGuest: true, layout: 'auth' },
  },
  {
    path: '/forgot-password',
    name: 'forgot-password',
    component: () => import('@/pages/auth/ForgotPasswordPage.vue'),
    meta: { requiresGuest: true, layout: 'auth' },
  },
  {
    path: '/reset-password',
    name: 'reset-password',
    component: () => import('@/pages/auth/ResetPasswordPage.vue'),
    meta: { requiresGuest: true, layout: 'auth' },
  },
  {
    path: '/email/verify',
    name: 'email-verify',
    component: () => import('@/pages/auth/EmailVerifyPage.vue'),
    meta: { layout: 'auth' },
  },
  // App pages (requires auth)
  {
    path: '/dashboard',
    name: 'dashboard',
    component: () => import('@/pages/DashboardPage.vue'),
    meta: { requiresAuth: true, layout: 'app' },
  },
  {
    path: '/settings',
    name: 'settings',
    component: () => import('@/pages/SettingsPage.vue'),
    meta: { requiresAuth: true, layout: 'app' },
  },
  {
    path: '/upgrade',
    name: 'upgrade',
    component: () => import('@/pages/UpgradePage.vue'),
    meta: { requiresAuth: true, layout: 'app', requiresPaidMode: true },
  },
  // Redirect root to dashboard
  {
    path: '/',
    redirect: '/dashboard',
  },
  // Catch-all: 404 page
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: () => import('@/pages/NotFoundPage.vue'),
    meta: { layout: 'auth' },
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

let splashDismissed = false

// Auth guard (per SPA-11, D-08)
router.beforeEach(async (to, _from) => {
  // Fetch app config once on first navigation (public endpoint — no auth required)
  const configStore = useConfigStore()
  if (!configStore.config) {
    await configStore.fetchConfig()
  }

  const authStore = useAuthStore()

  // Hydrate from localStorage on first navigation
  if (!authStore.user && authStore.token) {
    authStore.hydrate()
    // Verify token is still valid by fetching user from API
    await authStore.fetchUser()
  }

  // D-25: Dismiss splash screen after auth hydration completes
  if (!splashDismissed && isNative()) {
    splashDismissed = true
    try {
      const { SplashScreen } = await import('@capacitor/splash-screen')
      await SplashScreen.hide()
    } catch {
      // SplashScreen plugin may not be available
    }
  }

  // D-11: Onboarding guard — first launch redirects to onboarding
  const hasCompletedOnboarding = localStorage.getItem('hasCompletedOnboarding')
  if (!hasCompletedOnboarding && to.name !== 'onboarding' && (to.name === 'login' || to.name === 'register')) {
    return { name: 'onboarding' }
  }

  const isAuthenticated = authStore.isAuthenticated

  // Protected route — redirect to login if not authenticated
  if (to.meta.requiresAuth && !isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  // Guest route — redirect to dashboard if already authenticated
  if (to.meta.requiresGuest && isAuthenticated) {
    return { name: 'dashboard' }
  }

  // Paid mode guard: redirect paid-mode-only routes to dashboard when paid mode is off (D-05, D-06)
  if (to.meta.requiresPaidMode && !configStore.config?.paid_mode) {
    return { name: 'dashboard' }
  }

  // Configure RevenueCat SDK once we have an authenticated user (per D-09)
  // Skip when paid mode is off — no subscription enforcement needed (D-13)
  if (authStore.isAuthenticated && authStore.user && !isRevenueCatConfigured() && configStore.config?.paid_mode) {
    configureRevenueCat(String(authStore.user.id))
    const subscriptionStore = useSubscriptionStore()
    await subscriptionStore.fetchSubscription()
  }

  // Subscription guard: redirect unsubscribed users to /upgrade (per D-05, D-06)
  if (to.meta.requiresSubscription) {
    const subscriptionStore = useSubscriptionStore()
    if (!subscriptionStore.isSubscribed) {
      return { path: '/upgrade', query: { redirect: to.fullPath } }
    }
  }
})

export { safeRedirect }
export default router
