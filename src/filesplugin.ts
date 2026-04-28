// Adds "Export as PDF" and "Export as DOCX" to the .md file context menu.
import { registerFileAction } from '@nextcloud/files'
import type { ActionContext, ActionContextSingle } from '@nextcloud/files'
import { translate as t } from '@nextcloud/l10n'
import { createApp } from 'vue'
import ExportDialog from './ExportDialog.vue'

const PDF_ICON = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
  <path fill="currentColor" d="M14,2H6A2,2 0 0,0 4,4V20A2,2 0 0,0 6,22H18A2,2 0 0,0 20,20V8L14,2M18,20H6V4H13V9H18V20Z"/>
</svg>`

// Returns the parent folder path of a file (e.g. /Notes/doc.md → /Notes)
function sourceFolder(path: string): string {
    const parts = path.split('/')
    parts.pop()
    return parts.join('/') || '/'
}

function openDialog(fileId: number, folder: string, format: 'pdf' | 'docx') {
    const container = document.createElement('div')
    document.body.appendChild(container)

    const app = createApp(ExportDialog, {
        open: true,
        fileId,
        folder,
        format,
        'onUpdate:open': (value: boolean) => {
            if (!value) {
                app.unmount()
                container.remove()
            }
        },
    })
    app.mount(container)
}

registerFileAction({
    id: 'mdexport-pdf',
    displayName: (_context: ActionContext) => t('mdexport', 'Export as PDF'),
    iconSvgInline: (_context: ActionContext) => PDF_ICON,

    enabled(context: ActionContext) {
        if (context.nodes.length !== 1) return false
        return context.nodes[0].basename.toLowerCase().endsWith('.md')
    },

    async exec(context: ActionContextSingle) {
        openDialog(context.nodes[0].fileid as number, sourceFolder(context.nodes[0].path), 'pdf')
        return null
    },
})

registerFileAction({
    id: 'mdexport-docx',
    displayName: (_context: ActionContext) => t('mdexport', 'Export as DOCX'),
    iconSvgInline: (_context: ActionContext) => PDF_ICON,

    enabled(context: ActionContext) {
        if (context.nodes.length !== 1) return false
        return context.nodes[0].basename.toLowerCase().endsWith('.md')
    },

    async exec(context: ActionContextSingle) {
        openDialog(context.nodes[0].fileid as number, sourceFolder(context.nodes[0].path), 'docx')
        return null
    },
})
