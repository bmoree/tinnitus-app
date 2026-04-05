import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'

// Mock all external dependencies before importing the store
vi.mock('@/lib/axios', () => ({
  api: {
    post: vi.fn(),
    get: vi.fn(),
    patch: vi.fn(),
    delete: vi.fn(),
  },
}))

vi.mock('@/stores/subscription', () => ({
  useSubscriptionStore: () => ({
    reset: vi.fn(),
  }),
}))

vi.mock('@/plugins/revenuecat', () => ({
  resetRevenueCat: vi.fn(),
}))

import { useAuthStore } from '@/stores/auth'
import { api } from '@/lib/axios'

describe('auth store', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    localStorage.clear()
    vi.clearAllMocks()
  })

  afterEach(() => {
    localStorage.clear()
  })

  it('initializes with null user and empty token when localStorage is empty', () => {
    const store = useAuthStore()
    expect(store.user).toBeNull()
    expect(store.token).toBeNull()
  })

  it('sets user and token on login', async () => {
    const mockToken = 'test-token-abc123'
    const mockUser = { id: 1, name: 'Test User', email: 'test@example.com' }

    vi.mocked(api.post).mockResolvedValueOnce({ data: { token: mockToken } })
    vi.mocked(api.get).mockResolvedValueOnce({ data: { user: mockUser } })

    const store = useAuthStore()
    await store.login({ email: 'test@example.com', password: 'password' })

    expect(store.token).toBe(mockToken)
    expect(store.user).toEqual(mockUser)
  })

  it('clears user and token on logout', async () => {
    const store = useAuthStore()
    // Set up initial state
    store.token = 'some-token'
    store.user = { id: 1, name: 'User', email: 'user@example.com' } as any

    vi.mocked(api.post).mockResolvedValueOnce({})

    await store.logout()

    expect(store.token).toBeNull()
    expect(store.user).toBeNull()
  })

  it('isAuthenticated is true when user and token exist', () => {
    const store = useAuthStore()
    store.token = 'some-token'
    store.user = { id: 1, name: 'User', email: 'user@example.com' } as any

    expect(store.isAuthenticated).toBe(true)
  })

  it('isAuthenticated is false when token is missing', () => {
    const store = useAuthStore()
    store.token = null
    store.user = { id: 1, name: 'User', email: 'user@example.com' } as any

    expect(store.isAuthenticated).toBe(false)
  })

  it('persists token to localStorage on login', async () => {
    const mockToken = 'persisted-token'
    vi.mocked(api.post).mockResolvedValueOnce({ data: { token: mockToken } })
    vi.mocked(api.get).mockResolvedValueOnce({ data: { user: { id: 1, name: 'User', email: 'user@example.com' } } })

    const store = useAuthStore()
    await store.login({ email: 'user@example.com', password: 'password' })

    expect(localStorage.getItem('auth_token')).toBe(mockToken)
  })

  it('removes token from localStorage on logout', async () => {
    // Pre-set localStorage
    localStorage.setItem('auth_token', 'stored-token')

    const store = useAuthStore()
    store.token = 'stored-token'
    store.user = { id: 1, name: 'User', email: 'user@example.com' } as any

    vi.mocked(api.post).mockResolvedValueOnce({})
    await store.logout()

    expect(localStorage.getItem('auth_token')).toBeNull()
  })
})
