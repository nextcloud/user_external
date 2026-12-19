import '@nextcloud/dialogs/style.css'
import { createApp } from 'vue'
import AdminSettings from './views/AdminSettings.vue'

const app = createApp(AdminSettings)
app.mount('#user-external-admin-settings')
