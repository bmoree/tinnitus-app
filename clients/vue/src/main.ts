import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'
import { initCapacitor } from '@/lib/capacitor'
import './assets/index.css'

const app = createApp(App)
app.use(createPinia())
app.use(router)
app.mount('#app')

initCapacitor(router)
