import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '@/lib/axios'

export interface AppConfig {
  paid_mode: boolean
  support_email: string
  tos_url: string
  privacy_url: string
  tos_version: string
}

export const useConfigStore = defineStore('config', () => {
  const config = ref<AppConfig | null>(null)
  const loading = ref(false)

  async function fetchConfig() {
    if (config.value) {
      return // cached
    }
    loading.value = true
    try {
      const { data } = await api.get<AppConfig>('/config')
      config.value = data
    } catch (e) {
      console.error('[ConfigStore] Failed to fetch config:', e)
    } finally {
      loading.value = false
    }
  }

  return { config, loading, fetchConfig }
})
