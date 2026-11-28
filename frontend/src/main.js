import { createApp } from 'vue'
import { createPinia } from 'pinia'
import piniaPluginPersistedstate from 'pinia-plugin-persistedstate'
import 'vue-sonner/style.css'
import App from './App.vue'
import router from './router'
import { useLocaleStore } from './stores/localeStore'
import './assets/styles/main.css'

const pinia = createPinia()
pinia.use(piniaPluginPersistedstate)

const app = createApp(App)
app.use(pinia)
app.use(router)

// Sync persisted language onto <html lang="..."> immediately on boot
const localeStore = useLocaleStore(pinia)
document.documentElement.lang = localeStore.locale || 'en'

app.mount('#app')
