import { reactive } from 'vue'
import { OUTPUT_GROUPS } from './switchedOffGroups.js'

/** The copy's name is FileSetAside::copyName()'s: v1/lib/src/Core/Served/FileSetAside.php */
const COPY = /^(.+)\.set-aside-\d{4}-\d{2}-\d{2}-\d{6}(\.[^.]+)$/

const FILE_HELD = 'COM_AIBOOST_FILE_HELD'

const STOOD_DOWN = { sitemap: 'COM_AIBOOST_SITEMAP_STOOD_DOWN_AIOSEO' }

/** @type {Record<string,string>} FileSetAside's reasons; `screen` and `unreadable` keep the sentence every task has */
const REFUSALS = {
  off: 'COM_AIBOOST_FILE_REFUSED_OFF',
  nofile: 'COM_AIBOOST_FILE_REFUSED_NOFILE',
  nocopy: 'COM_AIBOOST_FILE_REFUSED_NOCOPY',
  taken: 'COM_AIBOOST_FILE_REFUSED_TAKEN',
  rename: 'COM_AIBOOST_FILE_REFUSED_RENAME',
  root: 'COM_AIBOOST_FILE_REFUSED_UNREADABLE',
}

/**
 * @type {Record<string, {file:string, held:boolean, copy:string}>} what the site's root holds at
 *   each address, as the last reading or click left it. A scan, a Health run and a click each
 *   write it, so every screen draws the newest of the three.
 */
export const fileStandings = reactive({})

/**
 * @param {string} copy a set-aside copy's name
 * @returns {string} the address it was set aside from, '' when the name is no copy
 */
export function addressOfCopy(copy) {
  const found = COPY.exec(String(copy || ''))
  return found ? found[1] + found[2] : ''
}

/**
 * @param {{file?:string, copy?:string}} row a `conflicts.scan` row
 * @returns {{file:string, held:boolean, copy:string}|null}
 */
export function standingFromRow(row) {
  const copy = String(row.copy || '')
  const file = String(row.file || '') || addressOfCopy(copy)
  return file === '' ? null : { file, held: String(row.file || '') !== '', copy }
}

/**
 * @param {string} file the address
 * @param {boolean} held a file in the root holds it
 * @param {string} copy the newest copy set aside, '' for none
 */
export function noteStanding(file, held, copy) {
  fileStandings[file] = { file, held: held === true, copy: String(copy || '') }
}

/** @param {Array<object>} rows the rows `conflicts.scan` answered */
export function noteScanStandings(rows) {
  for (const row of rows || []) {
    const standing = standingFromRow(row)
    if (standing) noteStanding(standing.file, standing.held, standing.copy)
  }
}

/**
 * @param {{messageKey?:string, params?:Record<string,string>}} row a Health row
 * @returns {string} the address a file in the root holds, '' when the row says something else
 */
export function heldFileOf(row) {
  return row && row.messageKey === FILE_HELD ? String((row.params || {}).file || '') : ''
}

/** @param {Array<object>} rows the rows a Health run answered; Health knows no copy, so a known one stays */
export function noteHealthStandings(rows) {
  for (const row of rows || []) {
    const file = heldFileOf(row)
    if (file) noteStanding(file, true, (fileStandings[file] || {}).copy)
  }
}

/**
 * @param {{file:string, held:boolean, copy:string}} standing what the screen showed
 * @param {string} reason why the task refused
 * @returns {{file:string, held:boolean, copy:string}} what the refusal says the root holds now
 */
export function standingAfterRefusal(standing, reason) {
  if (reason === 'taken') return { ...standing, held: true }
  if (reason === 'nofile') return { ...standing, held: false }
  if (reason === 'nocopy') return { ...standing, copy: '' }
  return { ...standing }
}

/**
 * @param {*} failure what a file task threw
 * @param {string} file the address
 * @returns {{key:string, params:{file:string}}|null} null when the failure's own message says it
 */
export function refusalOf(failure, file) {
  const key = REFUSALS[failure && failure.reason]
  return key ? { key, params: { file } } : null
}

/**
 * @param {Array<object>} rows the rows `conflicts.scan` answered
 * @param {string} screen the settings tab open
 * @returns {Array<{kind:'stood-down', group:string, key:string}
 *                 |{kind:'file', group:string, file:string}
 *                 |{kind:'rival', group:string, writerKey:string}>}
 */
export function notesForScreen(rows, screen) {
  const groups = OUTPUT_GROUPS.filter((g) => g.tab === screen).map((g) => g.group)
  const notes = []
  for (const row of rows || []) {
    if (!groups.includes(row.group)) continue
    if (row.stoodDownBy && STOOD_DOWN[row.group]) {
      notes.push({ kind: 'stood-down', group: row.group, key: STOOD_DOWN[row.group] })
      continue
    }
    const standing = standingFromRow(row)
    if (standing) notes.push({ kind: 'file', group: row.group, file: standing.file })
    if (row.contestedBy === true && row.on === true && row.writerKey) {
      notes.push({ kind: 'rival', group: row.group, writerKey: row.writerKey })
    }
  }
  return notes
}
