import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'
import Toast from 'vue-toastification'
import 'vue-toastification/dist/index.css'
import 'vuetify/styles'
import '@mdi/font/css/materialdesignicons.css'
import '@fontsource-variable/archivo/wdth.css'
import { useAuthStore } from '@/stores/auth'
import '@/assets/shared.css'
import vuetify from '@/plugins/vuetify'

const pinia = createPinia()
const app = createApp(App)

app.use(vuetify)
app.use(pinia)
app.use(Toast)

const auth = useAuthStore()
auth.init()

app.use(router)
app.mount('#app')
