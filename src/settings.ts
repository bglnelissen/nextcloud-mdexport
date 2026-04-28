// Entry point for the personal settings page
import { createApp } from 'vue'
import PersonalSettings from './PersonalSettings.vue'

const el = document.getElementById('mdexport-personal-settings')
if (el) {
    createApp(PersonalSettings).mount(el)
}
