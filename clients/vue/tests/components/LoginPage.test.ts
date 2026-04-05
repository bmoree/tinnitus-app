import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mountWithPlugins } from '../helpers/mount'
import LoginPage from '@/pages/auth/LoginPage.vue'

// Mock auth store dependencies
vi.mock('@/stores/auth', () => ({
  useAuthStore: () => ({
    login: vi.fn(),
    user: null,
    token: null,
    isAuthenticated: false,
  }),
}))

vi.mock('@/lib/axios', () => ({
  api: {
    post: vi.fn(),
    get: vi.fn(),
  },
}))

vi.mock('vue-router', () => ({
  useRouter: () => ({ push: vi.fn() }),
  useRoute: () => ({ query: {} }),
  RouterLink: { template: '<a><slot /></a>' },
}))

describe('LoginPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('renders email and password inputs', () => {
    const wrapper = mountWithPlugins(LoginPage)
    expect(wrapper.find('input[type="email"]').exists()).toBe(true)
    expect(wrapper.find('input[type="password"]').exists()).toBe(true)
  })

  it('renders submit button', () => {
    const wrapper = mountWithPlugins(LoginPage)
    const button = wrapper.find('button[type="submit"]')
    expect(button.exists()).toBe(true)
    expect(button.text()).toContain('Sign in')
  })

  it('renders link to register page', () => {
    const wrapper = mountWithPlugins(LoginPage)
    // RouterLink is stubbed — check the template for the register link path
    const html = wrapper.html()
    expect(html).toContain('/register')
  })

  it('renders link to forgot password page', () => {
    const wrapper = mountWithPlugins(LoginPage)
    const html = wrapper.html()
    expect(html).toContain('/forgot-password')
  })

  it('email input has required attribute', () => {
    const wrapper = mountWithPlugins(LoginPage)
    const emailInput = wrapper.find('input[type="email"]')
    expect(emailInput.attributes('required')).toBeDefined()
  })

  it('password input has required attribute', () => {
    const wrapper = mountWithPlugins(LoginPage)
    const passwordInput = wrapper.find('input[type="password"]')
    expect(passwordInput.attributes('required')).toBeDefined()
  })
})
