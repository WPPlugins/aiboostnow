import { reactive } from 'vue'
import { debugInfo, debugEvents, debugSaveFlags, debugClearLog, isSuperUserRefusal } from './api.js'

/**
 * @type {{environment: object, plugins: Array<object>, settings: object,
 *         retention: object, logUnusable: string, logTable: string,
 *         state: 'idle'|'loading'|'done'|'error'|'refused', error: string, readAt: string}}
 */
export const info = reactive({
  environment: {},
  plugins: [],
  settings: {
    error_log_enabled: '1',
  },
  retention: {},
  logUnusable: '',
  logTable: '',
  state: 'idle',
  error: '',
  readAt: '',
})

/**
 * @type {{rows: Array<object>, total: number, sources: string[], summary: object,
 *         limit: number, offset: number,
 *         state: 'idle'|'loading'|'done'|'error'|'refused', error: string, readAt: string}}
 */
export const events = reactive({
  rows: [],
  total: 0,
  sources: [],
  summary: { total: 0, errors24h: 0, lastAt: '' },
  limit: 50,
  offset: 0,
  state: 'idle',
  error: '',
  readAt: '',
})

export const filters = reactive({
  severity: ['error', 'resolved'],
  origin: 'all',
  source: '',
  q: '',
})

export const ui = reactive({
  expanded: {},
})

export function isFrontendSource(source) {
  return typeof source === 'string' && source.indexOf('frontend:') === 0
}

export async function loadInfo() {
  info.state = 'loading'
  info.error = ''
  try {
    const payload = await debugInfo()
    info.environment = payload.environment
    info.plugins = payload.plugins
    info.settings = payload.settings
    info.retention = payload.retention
    info.logUnusable = payload.logUnusable
    info.logTable = payload.logTable
    info.readAt = new Date().toISOString()
    info.state = 'done'
  } catch (e) {
    info.environment = {}
    info.plugins = []
    info.readAt = ''
    info.state = isSuperUserRefusal(e) ? 'refused' : 'error'
    info.error = (e && e.message) || ''
  }
}

export async function loadInfoOnce() {
  if (info.state === 'loading' || info.readAt !== '') return
  await loadInfo()
}

let ticket = 0

export async function loadEvents() {
  if (filters.severity.length === 0) {
    events.rows = []
    events.total = 0
    events.readAt = new Date().toISOString()
    events.state = 'done'
    events.error = ''
    return
  }

  const mine = ++ticket
  events.state = 'loading'
  events.error = ''
  try {
    const payload = await debugEvents({
      severity: filters.severity,
      source: filters.source,
      q: filters.q,
      origin: filters.origin,
      limit: events.limit,
      offset: events.offset,
    })

    if (mine !== ticket) return

    events.rows = payload.rows
    events.total = payload.total
    events.sources = payload.sources
    events.summary = payload.summary
    events.readAt = new Date().toISOString()
    events.state = 'done'
  } catch (e) {
    if (mine !== ticket) return
    events.rows = []
    events.total = 0
    events.readAt = ''
    events.state = isSuperUserRefusal(e) ? 'refused' : 'error'
    events.error = (e && e.message) || ''
  }
}

export async function loadEventsOnce() {
  if (events.state === 'loading' || events.readAt !== '') return
  await loadEvents()
}

export async function refilter() {
  events.offset = 0
  await loadEvents()
}

/**
 * @param {Record<string,string>} values the keys the screen is writing, and what it wants stored
 * @returns {Promise<{written:string[], owned:string[], values:Record<string,string>}>}
 *          the autosave's answer shape: `values` is what the SITE holds now, per written key
 */
export async function saveFlags(values) {
  const answer = await debugSaveFlags(values)

  const stored = {}
  for (const key of answer.written) {
    stored[key] = Object.prototype.hasOwnProperty.call(answer.values, key)
      ? answer.values[key]
      : values[key]
  }

  Object.assign(info.settings, stored)

  return { written: answer.written, owned: answer.owned, values: stored }
}

export async function clearLog() {
  ticket += 1
  const summary = await debugClearLog()
  events.rows = []
  events.total = 0
  events.offset = 0
  events.summary = summary
  events.readAt = new Date().toISOString()
  events.state = 'done'
}
