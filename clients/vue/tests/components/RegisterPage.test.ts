import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mountWithPlugins } from '../helpers/mount'
import RegisterPage from '@/pages/auth/RegisterPage.vue'

vi.mock('@/stores/auth', () => ({
  useAuthStore: () => ({
    register: vi.fn(),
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

describe('RegisterPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('renders name, email, password, and confirm password inputs', () => {
    const wrapper = mountWithPlugins(RegisterPage)
    expect(wrapper.find('input[type="text"]').exists()).toBe(true)
    expect(wrapper.find('input[type="email"]').exists()).toBe(true)
    const passwordInputs = wrapper.findAll('input[type="password"]')
    expect(passwordInputs.length).toBeGreaterThanOrEqual(2)
  })

  it('renders submit button', () => {
    const wrapper = mountWithPlugins(RegisterPage)
    const button = wrapper.find('button[type="submit"]')
    expect(button.exists()).toBe(true)
    expect(button.text()).toContain('Create account')
  })

  it('renders link to login page', () => {
    const wrapper = mountWithPlugins(RegisterPage)
    const html = wrapper.html()
    expect(html).toContain('/login')
  })

  it('shows all required input fields', () => {
    const wrapper = mountWithPlugins(RegisterPage)
    const inputs = wrapper.findAll('input[required]')
    // name, email, password, password_confirmation — all required
    expect(inputs.length).toBeGreaterThanOrEqual(4)
  })
})
