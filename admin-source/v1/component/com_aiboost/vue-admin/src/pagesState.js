import { reactive, watch } from 'vue'
import { analyzePage, pagesInventory, pagesSetIndexing, pagesSetSitemap, previewPage } from './api.js'
import { t } from './i18n.js'
import { readableAddress } from './readableAddress.js'
import { readInto } from './previewState.js'
import { checkOneInto, makeSingleState } from './urlStatusState.js'

export const PAGE_SIZE = 50

/**
 * @type {Array<{key: string, label: string, dot: string, counts: (string|null)}>}
 */
export const SCAN_COUNTERS = [
  { key: 'all',         label: 'COM_AIBOOST_PAGES_GROUP_ALL',         dot: '',             counts: null },
  { key: 'broken',      label: 'COM_AIBOOST_PAGES_GROUP_BROKEN',      dot: 'dot--danger',  counts: 'broken' },
  { key: 'redirect',    label: 'COM_AIBOOST_PAGES_GROUP_REDIRECT',    dot: 'dot--info',    counts: 'redirect' },
  { key: 'unreachable', label: 'COM_AIBOOST_PAGES_GROUP_UNREACHABLE', dot: 'dot--hollow',  counts: 'unreachable' },
  { key: 'ok',          label: 'COM_AIBOOST_PAGES_GROUP_OK',          dot: 'dot--success', counts: 'ok' },
  { key: 'refused',     label: 'COM_AIBOOST_PAGES_GROUP_REFUSED',     dot: 'dot',          counts: 'refused' },
]

/**
 * @param  {object} table a {@link tableState}-shaped reading
 * @param  {object} chip  one {@link SCAN_COUNTERS} entry
 * @return {boolean} has anything been counted for this chip yet?
 */
export function chipMeasured(table, chip) {
  if ((chip || {}).counts === null) return true

  return Number((table || {}).everScanned || 0) > 0
}

/**
 * @param  {Record<string,number>} groups the server's own counts
 * @return {number}
 */
export function counterTotal(groups) {
  let out = 0
  for (const one of SCAN_COUNTERS) {
    if (one.counts === null) continue
    out += Number((groups || {})[one.counts] || 0)
  }

  return out
}

/**
 * @type {{loading: boolean, error: string, readAt: string, rows: Array<object>,
 *         total: number, found: number, offset: number, kinds: string[],
 *         q: string, kind: string, group: string,
 *         groups: Record<string,number>, scanned: number, everScanned: number,
 *         newestReading: string, siteDefault: string}}
 */
export const tableState = reactive({
  loading: false,
  error: '',
  readAt: '',
  rows: [],
  total: 0,
  found: 0,
  offset: 0,
  kinds: [],
  q: '',
  kind: '',
  handSet: false,
  handSetCount: 0,
  group: '',
  groups: {},
  scanned: 0,
  everScanned: 0,
  newestReading: '',
  siteDefault: 'index_follow',
  writing: '',
  writeError: '',
})

export const checkState = reactive({
  url: '',
  readUrl: '',
  asking: '',
  readAt: '',
  pane: '',
})

export const checkAnalysis = reactive({
  loading: false,
  error: '',
  readAt: '',
  fetched: false,
  url: '',
  http: null,
  reason: '',
  checks: [],
  counts: {},
  status: '',
  editUrl: '',
})

export const checkStatus = makeSingleState()

export const checkPreview = reactive({
  loading: false,
  error: '',
  readAt: '',
  fetched: false,
  url: '',
  http: null,
  reason: '',
  hasBlock: false,
  serp: {},
  social: {},
  code: { block: '', native: [] },
  schema: { count: 0, malformed: 0, nodes: [] },
  editUrl: '',
})

const ANALYSIS_FIELDS = ['fetched', 'url', 'http', 'reason', 'checks', 'counts', 'status', 'editUrl']
const PREVIEW_FIELDS = ['fetched', 'url', 'http', 'reason', 'hasBlock', 'serp', 'social', 'code', 'schema', 'editUrl']

export async function readTable() {
  tableState.loading = true
  tableState.error = ''
  tableState.writeError = ''
  try {
    const answer = await pagesInventory({
      offset: tableState.offset,
      limit: PAGE_SIZE,
      q: tableState.q,
      kind: tableState.kind,
      handSet: tableState.handSet,
      group: tableState.group,
    })
    tableState.rows = answer.rows
    tableState.total = answer.total
    tableState.found = answer.found
    tableState.offset = answer.offset
    tableState.kinds = answer.kinds
    tableState.handSetCount = answer.handSet
    tableState.groups = answer.groups
    tableState.scanned = answer.scanned
    tableState.everScanned = answer.everScanned
    tableState.newestReading = answer.newestReading
    tableState.siteDefault = answer.siteDefault || 'index_follow'
    tableState.readAt = new Date().toISOString()
  } catch (e) {
    tableState.rows = []
    tableState.total = 0
    tableState.found = 0
    tableState.groups = {}
    tableState.scanned = 0
    tableState.everScanned = 0
    tableState.newestReading = ''
    tableState.readAt = ''
    tableState.error = (e && e.message) || ''
  } finally {
    tableState.loading = false
  }
}

export async function readTableOnce() {
  if (tableState.readAt !== '' || tableState.loading) return
  await readTable()
}

/**
 * @param  {object} table a {@link tableState}-shaped reading
 * @returns {{key: string, params: (object|undefined)}} the language key and its values
 */
export function emptyKey(table) {
  const groups = table.groups || {}
  const all = Number(groups.all || 0)

  if (table.group !== '' && all > 0) {
    return table.everScanned === 0
      ? { key: 'COM_AIBOOST_PAGES_GROUP_EMPTY_NEVER', params: undefined }
      : { key: 'COM_AIBOOST_PAGES_GROUP_EMPTY', params: { scanned: table.scanned, total: all } }
  }

  if (table.handSet) {
    return table.q === '' && table.kind === ''
      ? { key: 'COM_AIBOOST_PAGES_HANDSET_EMPTY', params: undefined }
      : { key: 'COM_AIBOOST_PAGES_FILTER_EMPTY_ALSO_HANDSET', params: undefined }
  }

  return {
    key: table.q !== '' || table.kind !== ''
      ? 'COM_AIBOOST_PAGES_FILTER_EMPTY'
      : 'COM_AIBOOST_PAGES_EMPTY',
    params: undefined,
  }
}

export function rowKey(row) {
  return (row && row.kind) + '#' + (row && row.id)
}

export function writingKey(row, column) {
  return rowKey(row) + '#' + column
}

/** @type {string[]} the CMS's own five, in the CMS's own order — underscores, never hyphens */
export const INDEX_STATES = [
  'default',
  'index_follow',
  'noindex_follow',
  'index_nofollow',
  'noindex_nofollow',
]

/** @type {string[]} the two that ask for INDEXING, which a rule of ours may never grant back */
export const LOOSENING_INDEX_STATES = ['index_follow', 'index_nofollow']

/**
 * @param  {object} row one table row, as the server sent it
 * @return {string[]} the states this row may be offered, in {@link INDEX_STATES} order
 */
/**
 * ⛔ **A RULE MAY TIGHTEN A PAGE'S ANSWER AND NEVER LOOSEN IT** —
 * docs/adr/0017-a-rule-may-tighten-what-a-page-says-never-loosen-it.md. So a row a rule
 * already governs is not offered either `index` state: the emitter would overrule it.
 * ⛔ **A LOOSENING STATE ALREADY STORED ON THE ROW STAYS ON OFFER.** The control has to be
 * able to state what the store holds; dropping the selected option would leave the `<select>`
 * showing its first entry and reporting a value nobody wrote.
 * ⚠️ **`indexAuto` ABSENT MEANS OFFER EVERYTHING** — a row from a server that predates the
 * field must not silently lose two answers.
 */
export function offerableIndexStates(row) {
  const governed = (row || {}).indexAuto === false
  if (!governed) return INDEX_STATES

  const chosen = (row || {}).indexChoice || 'default'

  return INDEX_STATES.filter((one) => !LOOSENING_INDEX_STATES.includes(one) || one === chosen)
}

const SITE_WIDE_REASONS = ['sitemap-off', 'site-noindex']

export function drawsResolved(choice, granted) {
  const chosen = choice || 'default'

  return chosen === 'default' || (chosen === 'in' && !granted)
}

export function drawsReason(choice, granted, reason) {
  return drawsResolved(choice, granted) && !granted && !SITE_WIDE_REASONS.includes(reason)
}

export function notListedWarningKey(row) {
  const one = row || {}

  return one.kind === 'category' && one.sitemapChoice === 'out' ? 'COM_AIBOOST_PAGES_NOT_LISTED_TAKES_INSIDE' : ''
}

/**
 * @param  {object} row one table row, as the server sent it
 * @return {string} the language key of the sentence this row's grey controls need, or ''
 */
/**
 * ⛔ **ONE ROW OF THE FIFTY DRAWS BOTH ITS CONTROLS GREY, AND UNTIL TICKET 19 NOTHING SAID
 * WHY.** MEASURED at 1900: the home page row's two `<select>`s are disabled while all fifty
 * below them are live, so the screen reads as broken rather than as ruled. The lock itself is
 * correct and stays — the home page is `kind: 'homepage', id: 0`, and neither store will take
 * an answer for it (`JoomlaPageRobots::STORES` holds article, category, tag and menu, all
 * gated on `id > 0`; `SitemapSettings::carriesChoice()` is gated the same way).
 * ⚠️ **THE KEY IS RETURNED, NEVER THE ENGLISH** — same shape as {@link displacementNoteKey}
 * in screenManifest.js, so the sentence stays in the .ini where a translator can reach it.
 * ⛔ **BOTH FLAGS ARE READ, NOT JUST THE KIND.** The sentence explains a LOCK; the day the
 * home page gains somewhere to store an answer, a row with live controls must not keep a
 * sentence saying its answers come from elsewhere. `undefined` is the honest default here —
 * a row from a server that predates either flag is a home page that was never writable.
 * ⚠️ **A HALF-WRITABLE HOME ROW WOULD LOSE THE SENTENCE WITH ONE CONTROL STILL GREY** — the
 * ticket's own defect from the other side. It is unreachable today, not guarded against: both
 * flags are gated on `id > 0` and the home page's id is 0, so neither can turn alone. Seen and
 * left, because a second sentence for a state that cannot occur is a branch nothing can test.
 */
export function lockNoteKey(row) {
  const one = row || {}
  if (one.kind !== 'homepage') return ''

  return one.indexWritable || one.sitemapWritable ? '' : 'COM_AIBOOST_PAGES_HOME_FIXED'
}

/**
 * @param  {object} el    the control the owner moved
 * @param  {object} row   the row it belongs to
 * @param  {string} field `indexChoice` or `sitemapChoice`
 * @return {string} the value the SERVER now holds for that row
 */
export function putChoiceBack(el, row, field) {
  const at = tableState.rows.findIndex((one) => rowKey(one) === rowKey(row))
  const now = at === -1 ? row : tableState.rows[at]
  const want = (now && now[field]) || 'default'
  if (el && el.value !== want) el.value = want

  return want
}

async function writeCell(row, column, write) {
  const key = rowKey(row)
  if (tableState.writing !== '') return false

  tableState.writing = writingKey(row, column)
  tableState.writeError = ''
  try {
    const answer = await write()
    if (!answer.row) {
      tableState.writeError = t('COM_AIBOOST_PAGES_SWITCH_FAILED')
      return false
    }

    if (tableState.handSet && !(answer.row.indexHandSet || answer.row.sitemapHandSet)) {
      await readTable()
      return true
    }

    const at = tableState.rows.findIndex((one) => rowKey(one) === key)
    if (at !== -1) tableState.rows.splice(at, 1, answer.row)

    const was = !!(row.indexHandSet || row.sitemapHandSet)
    const now = !!(answer.row.indexHandSet || answer.row.sitemapHandSet)
    if (was !== now) tableState.handSetCount = Math.max(0, tableState.handSetCount + (now ? 1 : -1))

    return true
  } catch (e) {
    tableState.writeError = (e && e.message) || t('COM_AIBOOST_PAGES_SWITCH_FAILED')
    return false
  } finally {
    tableState.writing = ''
  }
}

export async function setIndexing(row, choice) {
  return writeCell(row, 'indexing', () => pagesSetIndexing({ kind: row.kind, id: row.id, choice }))
}

export async function setSitemap(row, choice) {
  return writeCell(row, 'sitemap', () => pagesSetSitemap({ kind: row.kind, id: row.id, choice }))
}

export function goTo(offset) {
  tableState.offset = Math.max(0, offset)
  return readTable()
}

export function applyFilter({ q, kind, handSet, group }) {
  if (q !== undefined) tableState.q = q
  if (kind !== undefined) tableState.kind = kind
  if (handSet !== undefined) tableState.handSet = handSet
  if (group !== undefined) tableState.group = group
  tableState.offset = 0
  return readTable()
}

/**
 * @param {string} url what the owner typed, or the address of the Overview row they clicked
 */
export function checkAddress(url) {
  const asked = String(url || '').trim()
  if (asked === '') return Promise.resolve()
  if (checkAnalysis.loading || checkPreview.loading || checkStatus.loading) return Promise.resolve()

  checkState.url = readableAddress(asked)
  checkState.asking = asked

  return Promise.all([
    readInto(checkAnalysis, () => analyzePage(asked), ANALYSIS_FIELDS),
    readInto(checkPreview, () => previewPage(asked), PREVIEW_FIELDS),
    checkOneInto(checkStatus, asked),
  ]).then((done) => {
    checkState.readUrl = asked
    checkState.readAt = new Date().toISOString()
    checkState.asking = ''
    return done
  })
}

const checkBusy = () => checkAnalysis.loading || checkPreview.loading || checkStatus.loading

/**
 * @param {string} url  read once the check already running, if any, has landed
 */
export function checkAddressWhenFree(url) {
  if (!checkBusy()) return checkAddress(url)

  return new Promise((done) => {
    const stop = watch(checkBusy, (busy) => {
      if (busy) return
      stop()
      done(checkAddress(url))
    })
  })
}

export function typeBeside(text, type) {
  const whole = String(text || '')
  const words = String(type || '')
  if (words === '' || whole === words || !whole.endsWith(words)) return { separator: '', words: whole }
  return { separator: whole.slice(0, whole.length - words.length), words }
}
