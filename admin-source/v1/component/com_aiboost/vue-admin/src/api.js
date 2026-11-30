import { t } from './i18n.js'
import { backupAsSent } from './backupAsSent.js'
import { API_REASON_KEYS } from '#edition/apiReasonKeys.js'

const TIMEOUT_MS = 20000

function boot() {
  return (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}
}

export function endpoint(task, params) {
  const url = new URL(boot().baseUrl || '', window.location.href)
  url.searchParams.set('task', task)
  for (const [key, value] of Object.entries(params || {})) {
    url.searchParams.set(key, String(value))
  }
  return url.toString()
}

export async function request(url, init, timeoutMs) {
  const controller = new AbortController()
  const timer = setTimeout(() => controller.abort(), timeoutMs || TIMEOUT_MS)
  let response
  try {
    response = await fetch(url, {
      credentials: 'same-origin',
      signal: controller.signal,
      ...init,
      headers: { ...((init && init.headers) || {}), 'X-CSRF-Token': boot().csrf || '' },
    })
  } catch (e) {
    clearTimeout(timer)
    throw new Error(e && e.name === 'AbortError' ? t('COM_AIBOOST_API_TIMEOUT') : t('COM_AIBOOST_API_UNREACHABLE'))
  }
  clearTimeout(timer)

  const text = await response.text()
  let payload
  try {
    payload = JSON.parse(text)
  } catch {
    throw new Error(t('COM_AIBOOST_API_NOT_JSON', { status: response.status }))
  }
  if (!payload || payload.ok !== true) {
    const reason = refusalReason(payload, response.status)
    const failure = new Error(reasonText(reason, payload))
    failure.reason = reason
    if (payload && payload.job !== undefined) {
      failure.job = payload.job
    }
    throw failure
  }
  return payload
}

const SESSION_REFUSED = [401, 403]

/**
 * @param {?object} payload what came back, ours or the CMS's own envelope
 * @param {number} status the HTTP status it came with
 * @returns {string} the refusal's reason. The CMS refuses an expired session before our
 *   controller runs and answers 401 or 403 in its own envelope, carrying neither our flag nor
 *   our reason. Any other status answering in a shape we cannot read is not a session: it stays
 *   unknown rather than sending the owner to sign in over a server error.
 */
export function refusalReason(payload, status) {
  const named = payload && typeof payload.reason === 'string' ? payload.reason : ''
  if (named !== '') return named
  return SESSION_REFUSED.includes(Number(status)) ? 'token' : ''
}

/**
 * @param {*} failure what a request threw
 * @returns {boolean} the server refused it because the account is not a Super User — the
 *   resets and Debug answer this to everyone else, and the screen words it as a fact, not a fault
 */
export function isSuperUserRefusal(failure) {
  return !!failure && failure.reason === 'superuser'
}

function reasonText(reason, payload) {
  const known = {
    token: 'COM_AIBOOST_API_REASON_TOKEN',
    forbidden: 'COM_AIBOOST_API_REASON_FORBIDDEN',
    superuser: 'COM_AIBOOST_API_REASON_SUPERUSER',
    screen: 'COM_AIBOOST_API_REASON_SCREEN',
    picks: 'COM_AIBOOST_API_REASON_PICKS',
    file: 'COM_AIBOOST_API_REASON_FILE',
    large: 'COM_AIBOOST_API_REASON_LARGE',
    notjson: 'COM_AIBOOST_API_REASON_NOTJSON',
    foreign: 'COM_AIBOOST_API_REASON_FOREIGN',
    nothing: 'COM_AIBOOST_API_REASON_NOTHING',
    newer: 'COM_AIBOOST_API_REASON_NEWER',
    unreadable: 'COM_AIBOOST_API_REASON_UNREADABLE',
    write: 'COM_AIBOOST_API_REASON_WRITE',
    conflict: 'COM_AIBOOST_API_REASON_CONFLICT',
    read: 'COM_AIBOOST_API_REASON_READ',
    'forbidden-read': 'COM_AIBOOST_API_REASON_FORBIDDEN_READ',
    unanswered: 'COM_AIBOOST_API_REASON_UNANSWERED',
    'no-table': 'COM_AIBOOST_API_REASON_NO_TABLE',
    'table-foreign': 'COM_AIBOOST_API_REASON_TABLE_FOREIGN',
    'no-addresses': 'COM_AIBOOST_API_REASON_NO_ADDRESSES',
    'no-scan': 'COM_AIBOOST_API_REASON_NO_SCAN',
    'already-running': 'COM_AIBOOST_API_REASON_ALREADY_RUNNING',
    confirm: 'COM_AIBOOST_API_REASON_CONFIRM',
    ...API_REASON_KEYS,
  }
  return t(known[reason] || 'COM_AIBOOST_API_REASON_UNKNOWN', { url: (payload && payload.url) || '' })
}

/**
 * @param {string} screen the manifest tab id the screen draws
 * @param {Record<string,string|string[]>} values key => value, only the keys the screen owns
 * @returns {Promise<{written:string[], owned:string[], values:Record<string,string>}>}
 *          `values` is the STORED text of each written key, read back after the write
 */
export async function saveScreen(screen, values) {
  const body = new FormData()
  body.append('screen', screen)
  for (const [key, value] of Object.entries(values)) {
    if (Array.isArray(value)) {
      if (value.length === 0) body.append('ab[' + key + '][]', '')
      for (const item of value) body.append('ab[' + key + '][]', String(item))
    } else {
      body.append('ab[' + key + ']', value === null || value === undefined ? '' : String(value))
    }
  }
  const payload = await request(endpoint('settings.save'), { method: 'POST', body })
  return { written: payload.written || [], owned: payload.owned || [], values: payload.values || {} }
}

/**
 * @param {string} set `social` or `author`
 * @returns {Promise<{set:string, created:string[], skipped:string[], failed:string[],
 *                    republished:string[], states:Record<string,string>}>}
 */
export async function fieldsEnsure(set) {
  const body = new FormData()
  body.append('set', set)
  const payload = await request(endpoint('fields.ensure'), { method: 'POST', body })
  return {
    set: payload.set || set,
    created: payload.created || [],
    skipped: payload.skipped || [],
    failed: payload.failed || [],
    republished: payload.republished || [],
    states: payload.states || {},
  }
}

/**
 * @param {string} picks one of article|category|menuitem|tag
 * @param {string} term  what the owner typed; empty means "show me something"
 * @returns {Promise<Array<{id:number,title:string,meta:string}>>}
 */
export async function pickerSearch(picks, term) {
  const payload = await request(endpoint('picker.search', { picks, q: term || '' }))
  return payload.items || []
}

/**
 * @param {string} picks
 * @param {Array<number|string>} ids
 * @returns {Promise<Array<{id:number,title:string}>>}
 */
export async function pickerTitles(picks, ids) {
  if (!ids || !ids.length) return []
  const payload = await request(endpoint('picker.titles', {
    picks,
    ids: ids.join(','),
  }))
  return payload.items || []
}

/**
 * @returns {Promise<{rows:Array<object>, badge:number,
 *                    masterOff:boolean, hideComments:boolean}>}
 */
export async function healthRun() {
  const payload = await request(
    endpoint('health.run'),
    {},
    90000
  )
  return {
    rows: payload.rows || [],
    badge: payload.badge || 0,
    masterOff: !!payload.masterOff,
    hideComments: !!payload.hideComments,
  }
}

/**
 * @returns {Promise<Array<{group:string, titleKey:string, on:boolean,
 *                          keys:string[], contestedBy:boolean, writerKey:string,
 *                          file:string, copy:string, stoodDownBy:string}>>}
 *          `file` is the address a file in the site's root holds, `copy` the newest copy set
 *          aside, `writerKey` the name key of the other writer, `stoodDownBy` the name key of the
 *          plugin whose own setting stands the group down; each '' when there is none
 */
export async function conflictsScan() {
  const payload = await request(endpoint('conflicts.scan'))
  return payload.rows || []
}

async function fileTask(task, file) {
  const body = new FormData()
  body.append('file', String(file || ''))
  const payload = await request(endpoint(task), { method: 'POST', body })
  return { file: String(payload.file || ''), copy: String(payload.copy || '') }
}

/**
 * @param {string} file `sitemap.xml` or `llms.txt`
 * @returns {Promise<{file:string, copy:string}>} the dated copy the file was renamed to; a
 *          refusal throws with `reason` off, nofile, rename, root or screen
 */
export async function filesSetAside(file) {
  return fileTask('files.setAside', file)
}

/**
 * @param {string} file `sitemap.xml` or `llms.txt`
 * @returns {Promise<{file:string, copy:string}>} the copy that went back to the address; a
 *          refusal throws with `reason` nocopy, taken, rename, root or screen
 */
export async function filesPutBack(file) {
  return fileTask('files.putBack', file)
}

/**
 * @param {string} topic a `helpTopics.js` id
 * @returns {Promise<{topic:string, state:string, title:string, html:string}>}
 *          `state` is 'ok' when the product carries text for the topic and 'unavailable' when it
 *          does not. A transport failure never reaches here; the caller words that as 'unreachable'.
 */
export async function helpPage(topic) {
  const payload = await request(endpoint('help.page', { topic: topic || '' }))
  return payload.data || null
}

/**
 * @returns {Promise<{served:boolean, body:string, bytes:number, lines:number,
 *                    managed:boolean, sitemaps:string[], agents:string[],
 *                    issues:Array<{id:string,level:string,count?:number,names?:string[]}>}>}
 */
export async function previewRobots() {
  const payload = await request(endpoint('preview.robots'))
  return {
    served: payload.served === true,
    body: payload.body || '',
    bytes: payload.bytes || 0,
    lines: payload.lines || 0,
    managed: payload.managed === true,
    sitemaps: payload.sitemaps || [],
    agents: payload.agents || [],
    issues: payload.issues || [],
  }
}

/**
 * @param {string} [part] a sitemap file the index names; none reads sitemap.xml itself
 * @returns {Promise<{url:string, http:?number, reachable:boolean, reason:string,
 *                    bytes:number, truncated:boolean, xml:string, stats:object}>}
 */
export async function previewSitemap(part) {
  const params = {}
  if (part) params.part = part
  const payload = await request(endpoint('preview.sitemap', params), {}, 45000)
  return {
    url: payload.url || '',
    http: payload.http === undefined ? null : payload.http,
    reachable: payload.reachable === true,
    reason: payload.reason || '',
    bytes: payload.bytes || 0,
    truncated: payload.truncated === true,
    xml: payload.xml || '',
    stats: payload.stats || {},
  }
}

/**
 * @param {string} url a page address on this site; empty means the home page
 * @returns {Promise<object>} the page as it is served; `editUrl` is the editor of the post it shows, '' where
 *   the server names none
 */
export async function previewPage(url) {
  const payload = await request(endpoint('preview.page'), { method: 'POST', body: form({ url: url || '' }) }, 45000)
  return {
    fetched: payload.fetched === true,
    url: payload.url || '',
    http: payload.http === undefined ? null : payload.http,
    reason: payload.reason || '',
    hasBlock: payload.hasBlock === true,
    serp: payload.serp || {},
    social: payload.social || {},
    code: payload.code || { block: '', native: [] },
    schema: payload.schema || { count: 0, malformed: 0, nodes: [] },
    editUrl: payload.editUrl || '',
  }
}

export async function aiAccessRun() {
  const payload = await request(endpoint('preview.aiAccess'), {}, 45000)
  return {
    url: payload.url || '',
    status: payload.status || 'attention',
    checks: payload.checks || [],
    crawlers: payload.crawlers || [],
    blockedCount: payload.blockedCount || 0,
  }
}

/**
 * @returns {Promise<{types:Array<object>, pages:Array<object>, keep:Array<object>,
 *                    keepTotal:number, absent:string[], truncated:boolean, scanned:number,
 *                    summary:{recommended:number,confirmed:number,pending:number}}>}
 */
export async function indexingScan() {
  const payload = await request(endpoint('indexing.scan'))
  return {
    types: payload.types || [],
    pages: payload.pages || [],
    keep: payload.keep || [],
    keepTotal: payload.keepTotal || 0,
    absent: payload.absent || [],
    truncated: payload.truncated === true,
    scanned: payload.scanned || 0,
    summary: payload.summary || { recommended: 0, confirmed: 0, pending: 0 },
  }
}

function multilangTask(name) {
  return ((boot().extensionEndpoints || {}).multilang || {})[name] || ''
}

/**
 * @returns {Promise<Record<string,Record<string,string>>>} field key => language => the row Multilang holds
 */
export async function multilangRows() {
  const payload = await request(endpoint(multilangTask('rows')))
  return payload.rows || {}
}

/**
 * @param {Record<string,Record<string,string>>} rows field key => language => what the owner typed; '' takes the row away
 * @returns {Promise<{written:string[], refused:string[], rows:Record<string,Record<string,string>>}>}
 *          `rows` is every row read back from the table after the write
 */
export async function multilangSave(rows) {
  const body = form({})
  for (const [field, byLanguage] of Object.entries(rows || {})) {
    for (const [language, value] of Object.entries(byLanguage || {})) {
      body.append('rows[' + field + '][' + language + ']', value === null || value === undefined ? '' : String(value))
    }
  }
  const payload = await request(endpoint(multilangTask('save')), { method: 'POST', body })
  return { written: payload.written || [], refused: payload.refused || [], rows: payload.rows || {} }
}

/**
 * @returns {Promise<{removed:number, left:number}>} sent only after the owner said yes; the server refuses without it
 */
export async function multilangRemove() {
  const payload = await request(endpoint(multilangTask('remove')), { method: 'POST', body: form({ confirm: 1 }) })
  return { removed: payload.removed || 0, left: payload.left || 0 }
}

export function form(values) {
  const body = new FormData()
  for (const [key, value] of Object.entries(values || {})) {
    body.append(key, value === null || value === undefined ? '' : String(value))
  }
  return body
}

/**
 * @returns {Promise<{file:object, filename:string}>}
 */
export async function configExport() {
  const payload = await request(endpoint('transfer.export'), { method: 'POST', body: form({}) })
  return { file: payload.file || {}, filename: payload.filename || 'aiboost-settings.json' }
}

/**
 * @param {string} text the file exactly as the owner chose it
 * @param {string} mode 'replace' or 'fill'
 */
export async function configPreview(text, mode) {
  return request(endpoint('transfer.preview'), { method: 'POST', body: form({ file: backupAsSent(text), mode }) }, 45000)
}

export async function configApply(text, mode) {
  return request(endpoint('transfer.apply'), { method: 'POST', body: form({ file: backupAsSent(text), mode }) }, 45000)
}

export async function importRecords() {
  const payload = await request(endpoint('transfer.records'), { method: 'POST', body: form({}) })
  return payload.records || []
}

export async function importRecord(id) {
  const payload = await request(endpoint('transfer.record'), { method: 'POST', body: form({ id }) })
  return { record: payload.record || {}, filename: payload.filename || 'aiboost-import.json' }
}

/**
 * @param {string} url a page address on this site; empty means the home page
 * @returns {Promise<{fetched:boolean, url:string, http:?number, reason:string,
 *                    checks:Array<{id:string,check:string,level:string,values:object}>,
 *                    counts:object, status:string, editUrl:string}>} `editUrl` is the editor of the post the
 *                    address shows, '' where the server names none
 */
export async function analyzePage(url) {
  const payload = await request(endpoint('preview.analyse'), { method: 'POST', body: form({ url: url || '' }) }, 45000)
  return {
    fetched: payload.fetched === true,
    url: payload.url || '',
    http: payload.http === undefined ? null : payload.http,
    reason: payload.reason || '',
    checks: payload.checks || [],
    counts: payload.counts || {},
    status: payload.status || '',
    editUrl: payload.editUrl || '',
  }
}

/**
 * @returns {Promise<{source:string, found:number, capped:boolean, languages:number, urls:string[]}>}
 */
export async function analyzeAddresses() {
  const payload = await request(endpoint('preview.addresses'), {}, 45000)
  return {
    source: payload.source || '',
    found: payload.found || 0,
    capped: payload.capped === true,
    languages: payload.languages || 1,
    urls: payload.urls || [],
  }
}

/**
 * @param {string} url an address on this site; empty means the home page
 * @returns {Promise<object>} one verdict, shaped by `UrlVerdict::toArray()`
 */
export async function urlStatusCheck(url) {
  const payload = await request(endpoint('urlstatus.check'), { method: 'POST', body: form({ url: url || '' }) }, 45000)
  return payload.result || null
}

export async function urlStatusRead() {
  const payload = await request(endpoint('urlstatus.status'))
  return payload.job || null
}

export async function urlStatusStart() {
  const payload = await request(endpoint('urlstatus.start'), { method: 'POST', body: form({}) }, 60000)
  return payload.job || null
}

export async function urlStatusStep(id) {
  const payload = await request(endpoint('urlstatus.step'), { method: 'POST', body: form({ id: id || 0 }) }, 90000)
  return payload.job || null
}

export async function urlStatusCancel(id) {
  const payload = await request(endpoint('urlstatus.cancel'), { method: 'POST', body: form({ id: id || 0 }) })
  return payload.job || null
}

/**
 * @returns {Promise<{environment:object, plugins:Array<object>, settings:object,
 *                    summary:object, logUnusable:string, retention:object}>}
 */
export async function debugInfo() {
  const payload = await request(endpoint('debug.info'))
  return {
    environment: payload.environment || {},
    plugins: payload.plugins || [],
    settings: payload.settings || {},
    summary: payload.summary || {},
    logUnusable: payload.logUnusable || '',
    retention: payload.retention || {},
    logTable: payload.logTable || '',
  }
}

/**
 * @returns {Promise<{rows:Array<object>, total:number, sources:string[],
 *                    limit:number, offset:number, summary:object}>}
 */
export async function debugEvents(filters) {
  const f = filters || {}
  const payload = await request(endpoint('debug.events', {
    severity: (f.severity || []).join(','),
    source: f.source || '',
    q: f.q || '',
    origin: f.origin || 'all',
    limit: f.limit || 50,
    offset: f.offset || 0,
  }))
  return {
    rows: payload.rows || [],
    total: payload.total || 0,
    sources: payload.sources || [],
    limit: payload.limit || 50,
    offset: payload.offset || 0,
    summary: payload.summary || {},
  }
}

/**
 * @param {Record<string,string>} values
 * @returns {Promise<{written:string[], owned:string[], values:Record<string,string>, robots:boolean|null}>}
 *          `robots`: whether robots.txt followed the master switch; null when the save did not move it
 */
export async function debugSaveFlags(values) {
  const payload = await request(endpoint('debug.flags'), { method: 'POST', body: form(values || {}) })
  return {
    written: payload.written || [],
    owned: payload.owned || [],
    values: payload.values || {},
    robots: payload.robots === true || payload.robots === false ? payload.robots : null,
  }
}

/**
 * @returns {Promise<{silenceEmptiesIt:boolean, joomlaDefault:boolean}>}
 */
export async function debugRobots() {
  const payload = await request(endpoint('debug.robots'))
  return {
    silenceEmptiesIt: payload.silenceEmptiesIt === true,
    joomlaDefault: payload.joomlaDefault === true,
  }
}

export async function debugClearLog() {
  const payload = await request(endpoint('debug.clear'), { method: 'POST', body: form({}) })
  return payload.summary || {}
}

/**
 * @returns {Promise<{file:object, filename:string}>}
 */
export async function debugBundle() {
  const payload = await request(endpoint('debug.bundle'), { method: 'POST', body: form({}) }, 60000)
  return { file: payload.file || {}, filename: payload.filename || 'aiboost-support-bundle.json' }
}

/**
 * @param {{offset?:number, limit?:number, q?:string, kind?:string, handSet?:boolean,
 *          group?:string}} query
 * @returns {Promise<{rows:Array<object>, total:number, found:number,
 *                    offset:number, limit:number, kinds:string[], handSet:number,
 *                    groups:Record<string,number>, scanned:number, everScanned:number,
 *                    newestReading:string, siteDefault:string}>}
 */
export async function pagesInventory(query) {
  const asked = query || {}
  const payload = await request(endpoint('pages.inventory', {
    offset: asked.offset || 0,
    limit: asked.limit || 50,
    q: asked.q || '',
    kind: asked.kind || '',
    handset: asked.handSet ? 1 : 0,
    group: asked.group || '',
  }), undefined, 45000)

  return {
    rows: payload.rows || [],
    total: payload.total || 0,
    found: payload.found || 0,
    offset: payload.offset || 0,
    limit: payload.limit || 50,
    kinds: payload.kinds || [],
    handSet: payload.handSet || 0,
    groups: payload.groups || {},
    scanned: payload.scanned || 0,
    everScanned: payload.everScanned || 0,
    newestReading: payload.newestReading || '',
    siteDefault: payload.siteDefault || '',
  }
}

/**
 * @param {Record<string, unknown>} changed the rule keys being changed, with their new values
 * @returns {Promise<number>}
 */
export async function pagesHandSetReach(changed) {
  const payload = await request(endpoint('pages.reach', {
    changed: JSON.stringify(changed || {}),
  }), undefined, 45000)

  return payload.count || 0
}

/**
 * @param {Record<string, unknown>} changed the rule keys being changed, with their new values
 * @returns {Promise<number>}
 */
export async function pagesApplyRule(changed) {
  const payload = await request(endpoint('pages.applyRule'), {
    method: 'POST',
    body: form({ changed: JSON.stringify(changed || {}) }),
  }, 45000)

  return payload.count || 0
}

/**
 * @param {{kind:string, id:number, choice:string}} what
 * @returns {Promise<{row:object|null}>}
 */
export async function pagesSetIndexing(what) {
  const asked = what || {}
  const payload = await request(endpoint('pages.indexing'), {
    method: 'POST',
    body: form({ kind: asked.kind || '', id: asked.id || 0, choice: asked.choice || '' }),
  }, 45000)

  return { row: payload.row || null }
}

/**
 * @param {{kind:string, id:number, choice:string}} what choice is 'default'|'in'|'out'
 * @returns {Promise<{row:object|null}>}
 */
export async function pagesSetSitemap(what) {
  const asked = what || {}
  const payload = await request(endpoint('pages.sitemap'), {
    method: 'POST',
    body: form({ kind: asked.kind || '', id: asked.id || 0, choice: asked.choice || '' }),
  }, 45000)

  return { row: payload.row || null }
}

/**
 * @param {string} confirm exactly one of the two words in `resetSettings.js`
 * @returns {Promise<void>}
 */
export async function settingsReset(confirm) {
  await request(endpoint('reset.all'), { method: 'POST', body: form({ confirm: confirm || '' }) }, 45000)
}
