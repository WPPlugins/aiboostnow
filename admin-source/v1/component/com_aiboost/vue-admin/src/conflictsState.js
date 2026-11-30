import { reactive } from 'vue'
import { conflictsScan } from './api.js'
import { noteScanStandings } from './fileAside.js'

/**
 * @type {{rows: Array<{group:string, titleKey:string, on:boolean,
 *                      keys:string[], contestedBy:boolean, writerKey:string,
 *                      file:string, copy:string, stoodDownBy:string}>,
 *         state: 'idle'|'loading'|'done'|'error', error: string, readAt: string,
 *         readOver: string}}
 */
export const conflicts = reactive({
  rows: [],
  state: 'idle',
  error: '',
  readAt: '',

  readOver: {},
})

function settingsNow() {
  const boot = (typeof window !== 'undefined' && window.aiBoostBootstrap) || null
  return { ...((boot && boot.settings) || {}) }
}

/**
 * @param {Record<string, unknown>} settings
 * @param {Array<{keys?: string[]}>} rows
 * @returns {Record<string, string>}
 */
function keysOfRows(settings, rows) {
  const out = {}
  for (const row of rows) for (const key of row.keys || []) out[key] = String(settings[key] ?? '')
  return out
}

function readingIsStale() {
  const now = keysOfRows(settingsNow(), conflicts.rows)
  const then = conflicts.readOver
  const names = new Set([...Object.keys(now), ...Object.keys(then)])
  for (const key of names) if (now[key] !== then[key]) return true
  return false
}

export async function readConflicts() {
  conflicts.state = 'loading'
  conflicts.error = ''
  const before = settingsNow()
  try {
    conflicts.rows = await conflictsScan()
    noteScanStandings(conflicts.rows)
    conflicts.readAt = new Date().toISOString()
    conflicts.readOver = keysOfRows(before, conflicts.rows)
    conflicts.state = 'done'
  } catch (e) {
    conflicts.rows = []
    conflicts.readAt = ''
    conflicts.readOver = {}
    conflicts.error = e.message
    conflicts.state = 'error'
  }
}

export async function ensureConflicts() {
  if (conflicts.state === 'idle' || conflicts.state === 'error') {
    await readConflicts()
    return
  }
  if (conflicts.state === 'done' && readingIsStale()) {
    await readConflicts()
  }
}
