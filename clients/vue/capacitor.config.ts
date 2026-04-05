import type { CapacitorConfig } from '@capacitor/cli'

// CHANGE THIS: Update appId to your product's reverse domain (e.g., com.mycompany.myapp)
// CHANGE THIS: Update appName to your product name
// CHANGE THIS: Update the deep link scheme in androidScheme to match your product (e.g., myapp)
const config: CapacitorConfig = {
  appId: 'com.saas.starter',
  appName: 'SaaS Starter',
  webDir: 'dist',
  server: {
    // Mobile dev: Caddy serves a combined endpoint on port 8443
    // Android emulator reaches host at 10.0.2.2; iOS simulator uses localhost
    // Set CAPACITOR_SERVER_URL env var to override (e.g. production URL)
    ...(process.env.CAPACITOR_SERVER_URL
      ? { url: process.env.CAPACITOR_SERVER_URL }
      : {}),
    cleartext: true,
    androidScheme: 'https',
  },
  plugins: {
    StatusBar: {
      style: 'Default',
    },
    SplashScreen: {
      launchAutoHide: false,
    },
  },
}

export default config
