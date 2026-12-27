import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'
import '@/styles/main.scss'

// システムカラースキーム検出・適用
function applyColorScheme() {
  const stored = localStorage.getItem('colorScheme') ?? 'system'
  if (stored === 'dark' || (stored === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
    document.documentElement.classList.add('dark')
  } else {
    document.documentElement.classList.remove('dark')
  }
}

applyColorScheme()
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', applyColorScheme)

const app = createApp(App)
app.use(createPinia())
app.use(router)
app.mount('#app')