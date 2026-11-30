import { reactive } from 'vue'
import { healthRun } from './api.js'
import { noteHealthStandings } from './fileAside.js'

/**
 * @type {{rows: Array<object>, state: 'idle'|'running'|'done'|'error', error: string}}
 */
export const health = reactive({
  rows: [],
  state: 'idle',
  error: '',
  readAt: '',

  /*
   * @type {boolean|null}
   */
  masterOff: null,

  /**
   * @type {boolean|null}
   */
  hideComments: null,
})

const boot = (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}

/**
 * @type {{run: {rows: Array<object>, ranAt: string}|null}}
 */
export const lastHealthRun = reactive({ run: boot.healthLastRun || null })

export function invalidateHealth() {
  lastHealthRun.run = null
  health.rows = []
  health.masterOff = null
  health.hideComments = null
  health.readAt = ''
  health.error = ''
  health.state = 'idle'
}

/**
 * @param {{masterOff: boolean|null, bootSilenced: boolean}} reading
 * @returns {'master'|null}
 */
export function outputSilencedReason({ masterOff, bootSilenced }) {
  if (masterOff !== null) return masterOff === true ? 'master' : null
  return bootSilenced === true ? 'master' : null
}

/**
 * @returns {number|null}
 */
export function badgeCount() {
  if (health.state !== 'done') return null
  return health.rows.filter(isActionable).length
}

export function isActionable(row) {
  return row.verdict === 'fail' || row.verdict === 'warn'
}

export async function runHealth() {
  health.state = 'running'
  health.error = ''
  try {
    const payload = await healthRun()
    health.rows = payload.rows || []
    noteHealthStandings(health.rows)
    health.masterOff = !!payload.masterOff
    health.hideComments = !!payload.hideComments
    health.readAt = payload.ranAt || new Date().toISOString()
    lastHealthRun.run = { rows: health.rows, ranAt: health.readAt }
    health.state = 'done'
  } catch (e) {
    health.rows = []
    health.masterOff = null
    health.hideComments = null
    health.readAt = ''
    health.state = 'error'
    health.error = (e && e.message) || ''
  }
}
