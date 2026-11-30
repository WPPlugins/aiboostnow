import { reactive } from 'vue'
import { configApply, configExport, configPreview, importRecord, importRecords } from './api.js'
import { forgetTranslations } from './composables/useTranslations.js'

export const MODE_REPLACE = 'replace'
export const MODE_FILL = 'fill'

export const transfer = reactive({
  fileName: '',
  fileText: '',
  mode: MODE_REPLACE,
  report: null,
  readAt: '',
  state: 'idle',
  error: '',
  written: 0,
  rulesWritten: 0,
  recorded: true,
  exporting: false,
  exportError: '',
  records: [],
  recordsError: '',
  record: null,
  recordId: 0,
  recordFile: '',
})

export function clearTransfer() {
  transfer.mode = MODE_REPLACE
  transfer.fileName = ''
  transfer.fileText = ''
  transfer.report = null
  transfer.readAt = ''
  transfer.state = 'idle'
  transfer.error = ''
  transfer.written = 0
  transfer.rulesWritten = 0
  transfer.recorded = true
}

function download(file, filename) {
  const blob = new Blob([JSON.stringify(file, null, 2)], { type: 'application/json' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = filename
  document.body.appendChild(link)
  link.click()
  link.remove()
  URL.revokeObjectURL(url)
}

export async function loadRecords() {
  transfer.recordsError = ''
  try {
    transfer.records = await importRecords()
  } catch (e) {
    transfer.records = []
    transfer.recordsError = e && e.message ? e.message : String(e)
  }
}

export async function openRecord(id) {
  transfer.recordsError = ''
  try {
    const { record, filename } = await importRecord(id)
    transfer.record = record
    transfer.recordId = id
    transfer.recordFile = filename
  } catch (e) {
    closeRecord()
    transfer.recordsError = e && e.message ? e.message : String(e)
  }
}

export function closeRecord() {
  transfer.record = null
  transfer.recordId = 0
  transfer.recordFile = ''
}

export function downloadRecord() {
  if (transfer.record) download(transfer.record, transfer.recordFile || 'aiboost-import.json')
}

export async function exportConfig() {
  transfer.exporting = true
  transfer.exportError = ''
  try {
    const { file, filename } = await configExport()
    download(file, filename)
  } catch (e) {
    transfer.exportError = e && e.message ? e.message : String(e)
  } finally {
    transfer.exporting = false
  }
}

export async function previewConfig(name, text) {
  transfer.fileName = name
  transfer.fileText = text
  transfer.report = null
  transfer.written = 0
  transfer.rulesWritten = 0
  transfer.error = ''
  transfer.state = 'reading'
  try {
    transfer.report = await configPreview(text, transfer.mode)
    transfer.readAt = new Date().toISOString()
    transfer.state = 'ready'
  } catch (e) {
    transfer.report = null
    transfer.error = e && e.message ? e.message : String(e)
    transfer.state = 'error'
  }
}

export async function restateConfig(mode) {
  transfer.mode = mode === MODE_FILL ? MODE_FILL : MODE_REPLACE
  if (transfer.fileText) {
    await previewConfig(transfer.fileName, transfer.fileText)
  }
}

export async function applyConfig() {
  transfer.state = 'applying'
  transfer.error = ''
  try {
    const payload = await configApply(transfer.fileText, transfer.mode)
    transfer.written = (payload.written || []).length
    transfer.rulesWritten = Number(payload.rulesWritten) || 0
    transfer.recorded = payload.recorded !== false
    transfer.report = writtenReport(payload, payload.written || [])
    transfer.readAt = new Date().toISOString()
    transfer.state = 'applied'
    if ((payload.sectionsHandedBack || []).includes('multilang')) forgetTranslations()
  } catch (e) {
    transfer.error = e && e.message ? e.message : String(e)
    transfer.state = 'error'
  }
}

function writtenReport(payload, written) {
  const wrote = new Set(written)
  const added = (payload.new || []).filter((key) => wrote.has(key))
  const changed = (payload.changed || []).filter((row) => wrote.has(row.key))
  const unwritten = [...(payload.new || []), ...(payload.changed || []).map((row) => row.key)].filter((key) => !wrote.has(key))
  const refused = [...(payload.refused || []), ...unwritten]
  const adjusted = (payload.adjusted || []).filter((row) => wrote.has(row.key))
  return {
    ...payload,
    new: added,
    changed,
    refused,
    adjusted,
    counts: { ...payload.counts, new: added.length, changed: changed.length, refused: refused.length, adjusted: adjusted.length },
  }
}
