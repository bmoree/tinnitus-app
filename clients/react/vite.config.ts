import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

const domain = process.env.APP_DOMAIN || 'saas.test'
const port = process.env.FORWARD_HTTPS_PORT || '443'
const portSuffix = port === '443' ? '' : `:${port}`

export default defineConfig({
  plugins: [react()],
  server: {
    host: '0.0.0.0',
    port: 5174,
    allowedHosts: [`react.${domain}`],
    proxy: {
      '/api': {
        target: `https://api.${domain}${portSuffix}`,
        changeOrigin: true,
        secure: false
      }
    }
  }
})
