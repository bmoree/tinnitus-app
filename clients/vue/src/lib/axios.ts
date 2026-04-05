import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api/v1',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
  timeout: 15000,
})

// Request interceptor: attach Bearer token from localStorage (per D-05)
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

// Response interceptor: on 401, clear auth state and redirect to /login
// Import of auth store is deferred to avoid circular dependency
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token')
      localStorage.removeItem('auth_user')
      // Lazy import router to avoid circular dependency (auth store imports axios)
      import('@/router/index').then(({ default: router }) => {
        // Only redirect if not already on login page
        if (router.currentRoute.value.name !== 'login') {
          router.push('/login')
        }
      })
    }

    // 403 with redirect field — subscription required (from EnsureUserIsEntitled middleware)
    if (error.response?.status === 403 && error.response.data?.redirect) {
      import('@/router/index').then(({ default: router }) => {
        const redirect = error.response.data.redirect
        // Only navigate to relative paths to prevent open redirect (SC-3)
        if (typeof redirect === 'string' && redirect.startsWith('/')) {
          router.push(redirect)
        }
      })
    }

    return Promise.reject(error)
  }
)

export { api }
