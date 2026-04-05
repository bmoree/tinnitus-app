/// <reference types="vite/client" />
declare module '*.vue' {
  import type { DefineComponent } from 'vue'
  const component: DefineComponent<Record<string, unknown>, Record<string, unknown>, unknown>
  export default component
}

// Pusher requires a global Window.Pusher for Laravel Echo
interface Window {
  Pusher: typeof import('pusher-js')
}
