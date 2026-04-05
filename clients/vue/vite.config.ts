import { fileURLToPath, URL } from 'node:url'
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

const domain = process.env.APP_DOMAIN || 'saas.test'
const port = Number(process.env.FORWARD_HTTPS_PORT || 443)
const portSuffix = port === 443 ? '' : `:${port}`

// Use relative asset paths for Capacitor's file:// protocol; '/' for web
const base = process.env.CAPACITOR === 'true' ? '' : '/'

export default defineConfig({
  base,
  plugins: [vue()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url))
    }
  },
  server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    allowedHosts: [`vue.${domain}`],
    hmr: {
      host: `vue.${domain}`,
      protocol: 'wss',
      port: port,
    },
    proxy: {
      '/api': {
        target: 'http://nginx:80',
        changeOrigin: true
      },
      '/broadcasting': {
        target: 'http://nginx:80',
        changeOrigin: true
      }
    }
  }
})
