<template>
    <NcDialog :name="dialogTitle"
              size="normal"
              :open="open"
              @update:open="$emit('update:open', $event)">
        <template #default>
            <div class="mdexport-form">
                <div class="mdexport-row">
                    <label>{{ t('mdexport', 'Theme') }}</label>
                    <NcSelect v-model="selectedTheme"
                              :options="themeOptions"
                              :reduce="(opt: { value: string; label: string }) => opt.value"
                              label="label"
                              :placeholder="t('mdexport', 'Select theme…')" />
                </div>

                <div class="mdexport-row">
                    <label>{{ t('mdexport', 'Save to folder') }}</label>
                    <NcTextField v-model="outputPath"
                                 :placeholder="t('mdexport', '/Exports')" />
                </div>

                <p v-if="format === 'docx'" class="mdexport-hint">
                    {{ t('mdexport', 'PDF offers better style support than DOCX.') }}
                </p>

                <p v-if="error" class="mdexport-error">{{ error }}</p>
                <p v-if="successPath" class="mdexport-success">
                    {{ t('mdexport', 'Saved to {path}', { path: successPath }) }}
                    <span v-if="overwritten"> — {{ t('mdexport', 'existing file overwritten') }}</span>
                </p>
            </div>
        </template>

        <template #actions>
            <NcButton type="primary"
                      :disabled="exporting || !selectedTheme"
                      @click="doExport">
                {{ exporting ? t('mdexport', 'Exporting…') : t('mdexport', 'Export') }}
            </NcButton>
        </template>
    </NcDialog>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { NcDialog, NcButton, NcSelect, NcTextField } from '@nextcloud/vue'
import { translate as t } from '@nextcloud/l10n'
import { generateUrl, generateRemoteUrl } from '@nextcloud/router'
import { getCurrentUser } from '@nextcloud/auth'
import { emit } from '@nextcloud/event-bus'
import { File as NcFile } from '@nextcloud/files'
import axios from '@nextcloud/axios'

const props = defineProps<{
    open: boolean
    fileId: number
    folder: string
    format: 'pdf' | 'docx'
}>()

defineEmits<{ (e: 'update:open', value: boolean): void }>()

const dialogTitle = computed(() =>
    props.format === 'pdf'
        ? t('mdexport', 'Export as PDF')
        : t('mdexport', 'Export as DOCX'),
)

const themeOptions = ref<{ value: string; label: string }[]>([])
const selectedTheme = ref('minimal') // fallback default zodat knop altijd clickbaar is
const outputPath = ref(props.folder)
const exporting = ref(false)
const error = ref('')
const successPath = ref('')
const overwritten = ref(false)

onMounted(async () => {
    try {
        const resp = await axios.get(generateUrl('/apps/mdexport/api/v1/themes'))
        themeOptions.value = resp.data.map((t: { id: string; label: string }) => ({
            value: t.id,
            label: t.label,
        }))
        if (themeOptions.value.length > 0) {
            selectedTheme.value = themeOptions.value[0].value
        }
    } catch {
        error.value = t('mdexport', 'Could not load themes.')
    }
})

// Notify the Files app of the created/updated file so it appears without page reload.
// This is the official NC 33 mechanism via @nextcloud/event-bus.
function notifyFilesApp(outputPath: string, updated: boolean) {
    try {
        const user = getCurrentUser()?.uid
        if (!user) return

        const davBase = generateRemoteUrl('dav') + '/files/' + user
        const source = davBase + outputPath
        const root = '/files/' + user

        const mime = outputPath.endsWith('.pdf') ? 'application/pdf'
            : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'

        const node = new NcFile({ source, root, mime })

        emit(updated ? 'files:node:updated' : 'files:node:created', node)
    } catch (e) {
        // Non-critical: file was saved, notification is best-effort
    }
}

async function doExport() {
    error.value = ''
    successPath.value = ''
    exporting.value = true

    try {
        // Resolve file ID from path via PROPFIND — use fileId from NC Files API
        // The path prop is the user-relative path; we need the numeric file ID.
        // We pass path directly; the backend resolves it via IRootFolder.
        const resp = await axios.post(generateUrl('/apps/mdexport/api/v1/export'), {
            fileId: props.fileId,
            format: props.format,
            themeId: selectedTheme.value,
            outputPath: outputPath.value,
        })
        successPath.value = resp.data.outputPath
        overwritten.value = resp.data.overwritten === true
        notifyFilesApp(resp.data.outputPath, resp.data.overwritten === true)
    } catch (e: unknown) {
        const response = (e as { response?: { data?: { error?: string }; statusText?: string } })?.response
        const msg = response?.data?.error || response?.statusText || String(e)
        error.value = t('mdexport', 'Export failed: {msg}', { msg })
    } finally {
        exporting.value = false
    }
}
</script>

<style scoped>
.mdexport-form { display: flex; flex-direction: column; gap: 1rem; padding: 0.5rem 0; }
.mdexport-row { display: flex; flex-direction: column; gap: 0.3rem; }
.mdexport-hint { font-size: 0.85em; color: var(--color-text-maxcontrast); margin: 0; }
.mdexport-error { color: var(--color-error); margin: 0; }
.mdexport-success { color: var(--color-success); margin: 0; }
</style>
