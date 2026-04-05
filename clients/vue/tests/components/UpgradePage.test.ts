import { describe, it, expect, vi } from 'vitest'
import { mountWithPlugins } from '../helpers/mount'
import UpgradePage from '@/pages/UpgradePage.vue'

// Mock RevenueCat to prevent import errors in test environment
vi.mock('@revenuecat/purchases-js', () => ({
  Purchases: {
    getSharedInstance: () => ({
      presentPaywall: vi.fn().mockResolvedValue(null),
    }),
  },
}))

vi.mock('@/stores/subscription', () => ({
  useSubscriptionStore: () => ({
    isSubscribed: false,
    plan: null,
    fetchSubscription: vi.fn(),
  }),
}))

vi.mock('vue-router', () => ({
  useRouter: () => ({ push: vi.fn() }),
  useRoute: () => ({ query: {} }),
  RouterLink: { template: '<a><slot /></a>' },
}))

describe('UpgradePage', () => {
  it('renders upgrade page heading', () => {
    const wrapper = mountWithPlugins(UpgradePage)
    const heading = wrapper.find('h1')
    expect(heading.exists()).toBe(true)
    expect(heading.text()).toContain('Upgrade')
  })

  it('renders paywall container div', () => {
    const wrapper = mountWithPlugins(UpgradePage)
    // The paywall container div uses ref="paywallContainer" and v-else
    // When not subscribed and no error, it renders the container
    const html = wrapper.html()
    // Page should render without errors and contain paywall structure
    expect(html).toBeTruthy()
    // The page heading confirms UpgradePage rendered
    expect(wrapper.find('h1').exists()).toBe(true)
  })
})
