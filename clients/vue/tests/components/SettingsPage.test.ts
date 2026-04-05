import { describe, it, expect, vi } from 'vitest'
import { mountWithPlugins } from '../helpers/mount'
import SettingsPage from '@/pages/SettingsPage.vue'

// Stub child section components to isolate SettingsPage structure tests
vi.mock('@/components/settings/ProfileSection.vue', () => ({
  default: {
    name: 'ProfileSection',
    template: '<div data-testid="profile-section"><input type="text" id="profile-name" /><input type="email" id="profile-email" /></div>',
  },
}))

vi.mock('@/components/settings/PasswordSection.vue', () => ({
  default: {
    name: 'PasswordSection',
    template: '<div data-testid="password-section"><input type="password" id="current-password" /><input type="password" id="new-password" /><input type="password" id="confirm-password" /></div>',
  },
}))

vi.mock('@/components/settings/BillingSection.vue', () => ({
  default: {
    name: 'BillingSection',
    template: '<div data-testid="billing-section">Billing &amp; Subscription</div>',
  },
}))

vi.mock('@/components/settings/DangerZoneSection.vue', () => ({
  default: {
    name: 'DangerZoneSection',
    template: '<div data-testid="danger-zone-section"><button>Delete account</button></div>',
  },
}))

vi.mock('vue-router', () => ({
  useRoute: () => ({ query: {} }),
  RouterLink: { template: '<a><slot /></a>' },
}))

describe('SettingsPage', () => {
  it('renders profile section with name and email inputs', () => {
    const wrapper = mountWithPlugins(SettingsPage)
    const profileSection = wrapper.find('[data-testid="profile-section"]')
    expect(profileSection.exists()).toBe(true)
    expect(profileSection.find('input[type="text"]').exists()).toBe(true)
    expect(profileSection.find('input[type="email"]').exists()).toBe(true)
  })

  it('renders password change section', () => {
    const wrapper = mountWithPlugins(SettingsPage)
    const passwordSection = wrapper.find('[data-testid="password-section"]')
    expect(passwordSection.exists()).toBe(true)
    const passwordInputs = passwordSection.findAll('input[type="password"]')
    expect(passwordInputs.length).toBeGreaterThanOrEqual(3)
  })

  it('renders danger zone with delete account button', () => {
    const wrapper = mountWithPlugins(SettingsPage)
    const dangerSection = wrapper.find('[data-testid="danger-zone-section"]')
    expect(dangerSection.exists()).toBe(true)
    expect(dangerSection.find('button').text()).toContain('Delete account')
  })

  it('renders billing section placeholder', () => {
    const wrapper = mountWithPlugins(SettingsPage)
    const billingSection = wrapper.find('[data-testid="billing-section"]')
    expect(billingSection.exists()).toBe(true)
  })
})
