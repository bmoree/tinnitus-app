import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { api } from '@/lib/axios'
import type { User, LoginCredentials, RegisterData, ForgotPasswordData, ResetPasswordData, UpdateProfileData, ChangePasswordData, DeleteAccountData } from '@/types/auth'
import { useSubscriptionStore } from '@/stores/subscription'
import { resetRevenueCat } from '@/plugins/revenuecat'
import { updateEchoAuth } from '@/lib/echo'

export const useAuthStore = defineStore('auth', () => {
  // State
  const user = ref<User | null>(null)
  const token = ref<string | null>(localStorage.getItem('auth_token'))

  // Getters
  const isAuthenticated = computed(() => !!token.value && !!user.value)

  // Actions
  async function login(credentials: LoginCredentials) {
    const { data } = await api.post<{ token: string }>('/auth/login', credentials)
    token.value = data.token
    localStorage.setItem('auth_token', data.token)
    updateEchoAuth()
    await fetchUser()
  }

  async function register(data: RegisterData) {
    await api.post('/auth/register', data)
    // No token returned — user must verify email first (AUTH-02)
  }

  async function logout() {
    try {
      await api.post('/auth/logout')
    } catch {
      // Logout even if API call fails (token may already be invalid)
    }
    token.value = null
    user.value = null
    localStorage.removeItem('auth_token')
    localStorage.removeItem('auth_user')
    const subscriptionStore = useSubscriptionStore()
    subscriptionStore.reset()
    resetRevenueCat()
  }

  async function fetchUser() {
    if (!token.value) return
    try {
      const { data } = await api.get<{ user: User }>('/user')
      user.value = data.user
      localStorage.setItem('auth_user', JSON.stringify(data.user))
    } catch {
      // If fetchUser fails, clear state (token is invalid)
      token.value = null
      user.value = null
      localStorage.removeItem('auth_token')
      localStorage.removeItem('auth_user')
    }
  }

  async function forgotPassword(data: ForgotPasswordData) {
    await api.post('/auth/forgot-password', data)
  }

  async function resetPassword(data: ResetPasswordData) {
    await api.post('/auth/reset-password', data)
  }

  async function updateProfile(data: UpdateProfileData) {
    await api.patch('/user/profile', data)
    await fetchUser()
  }

  async function changePassword(data: ChangePasswordData) {
    await api.patch('/user/password', data)
  }

  async function deleteAccount(data: DeleteAccountData) {
    await api.delete('/user', { data })
    token.value = null
    user.value = null
    localStorage.removeItem('auth_token')
    localStorage.removeItem('auth_user')
    const subscriptionStore = useSubscriptionStore()
    subscriptionStore.reset()
    resetRevenueCat()
  }

  async function resendPendingEmailVerification() {
    await api.post('/user/email/resend-verification')
    await fetchUser()
  }

  async function cancelPendingEmail() {
    await api.delete('/user/email/pending')
    await fetchUser()
  }

  // Hydrate user from localStorage on init (fast restore before API check)
  function hydrate() {
    const stored = localStorage.getItem('auth_user')
    if (stored && token.value) {
      try {
        user.value = JSON.parse(stored)
      } catch {
        localStorage.removeItem('auth_user')
      }
    }
  }

  return {
    user,
    token,
    isAuthenticated,
    login,
    register,
    logout,
    fetchUser,
    forgotPassword,
    resetPassword,
    updateProfile,
    changePassword,
    deleteAccount,
    resendPendingEmailVerification,
    cancelPendingEmail,
    hydrate,
  }
})
