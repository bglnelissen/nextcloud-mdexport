<template>
    <div class="mdexport-settings">
        <h3>{{ t('mdexport', 'Custom CSS themes') }}</h3>

        <!-- Existing custom themes -->
        <div v-if="customThemes.length > 0" class="mdexport-theme-list">
            <div v-for="theme in customThemes" :key="theme.id" class="mdexport-theme-row">
                <span>{{ theme.label }}</span>
                <NcButton type="tertiary-no-background"
                          :aria-label="t('mdexport', 'Delete theme {name}', { name: theme.label })"
                          @click="deleteTheme(theme)">
                    <template #icon>
                        <NcIconSvgWrapper :svg="deleteIcon" />
                    </template>
                </NcButton>
            </div>
        </div>
        <p v-else class="mdexport-empty">{{ t('mdexport', 'No custom themes yet.') }}</p>

        <!-- Upload new theme -->
        <h4>{{ t('mdexport', 'Upload theme') }}</h4>
        <div class="mdexport-upload">
            <NcTextField v-model="newThemeName"
                         :label="t('mdexport', 'Theme name')"
                         :placeholder="t('mdexport', 'My theme')" />
            <div class="mdexport-file-row">
                <label class="mdexport-file-label">
                    {{ selectedFile ? selectedFile.name : t('mdexport', 'Choose .css file…') }}
                    <input type="file" accept=".css" @change="onFileChange" />
                </label>
            </div>
            <NcButton type="primary"
                      :disabled="!newThemeName || !selectedFile || uploading"
                      @click="uploadTheme">
                {{ uploading ? t('mdexport', 'Uploading…') : t('mdexport', 'Upload') }}
            </NcButton>
        </div>

        <p v-if="message" :class="messageClass">{{ message }}</p>
    </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { NcButton, NcTextField, NcIconSvgWrapper } from '@nextcloud/vue'
import { translate as t } from '@nextcloud/l10n'
import { generateUrl } from '@nextcloud/router'
import axios from '@nextcloud/axios'

const DELETE_ICON = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
  <path fill="currentColor" d="M19,4H15.5L14.5,3H9.5L8.5,4H5V6H19M6,19A2,2 0 0,0 8,21H16A2,2 0 0,0 18,19V7H6V19Z"/>
</svg>`

const deleteIcon = DELETE_ICON

interface Theme { id: string; label: string; custom: boolean }

const customThemes = ref<Theme[]>([])
const newThemeName = ref('')
const selectedFile = ref<File | null>(null)
const uploading = ref(false)
const message = ref('')
const isError = ref(false)

const messageClass = computed(() => isError.value ? 'mdexport-error' : 'mdexport-success')

onMounted(() => loadThemes())

async function loadThemes() {
    try {
        const resp = await axios.get(generateUrl('/apps/mdexport/api/v1/themes'))
        customThemes.value = resp.data.filter((t: Theme) => t.custom)
    } catch {
        showMessage(t('mdexport', 'Could not load themes.'), true)
    }
}

function onFileChange(event: Event) {
    const input = event.target as HTMLInputElement
    selectedFile.value = input.files?.[0] ?? null
}

async function uploadTheme() {
    if (!newThemeName.value || !selectedFile.value) return
    uploading.value = true
    message.value = ''

    try {
        const css = await selectedFile.value.text()
        await axios.post(generateUrl('/apps/mdexport/api/v1/themes'), {
            name: newThemeName.value,
            css,
        })
        showMessage(t('mdexport', 'Theme uploaded.'), false)
        newThemeName.value = ''
        selectedFile.value = null
        await loadThemes()
    } catch {
        showMessage(t('mdexport', 'Upload failed.'), true)
    } finally {
        uploading.value = false
    }
}

async function deleteTheme(theme: Theme) {
    const name = theme.id.replace('custom:', '')
    try {
        await axios.delete(generateUrl('/apps/mdexport/api/v1/themes/' + encodeURIComponent(name)))
        showMessage(t('mdexport', 'Theme deleted.'), false)
        await loadThemes()
    } catch {
        showMessage(t('mdexport', 'Delete failed.'), true)
    }
}

function showMessage(msg: string, error: boolean) {
    message.value = msg
    isError.value = error
}
</script>

<style scoped>
.mdexport-settings { max-width: 500px; }
.mdexport-theme-list { margin-bottom: 1rem; }
.mdexport-theme-row { display: flex; align-items: center; justify-content: space-between; padding: 0.3rem 0; border-bottom: 1px solid var(--color-border); }
.mdexport-upload { display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1rem; }
.mdexport-file-label { cursor: pointer; padding: 0.4rem 0.8rem; border: 1px solid var(--color-border); border-radius: var(--border-radius); display: inline-block; }
.mdexport-file-label input[type="file"] { display: none; }
.mdexport-file-row { margin: 0.3rem 0; }
.mdexport-empty { color: var(--color-text-maxcontrast); }
.mdexport-error { color: var(--color-error); }
.mdexport-success { color: var(--color-success); }
</style>
