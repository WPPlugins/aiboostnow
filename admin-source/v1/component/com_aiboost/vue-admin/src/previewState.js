import { reactive } from 'vue'

/**
 * @type {{loading: boolean, error: string, readAt: string, served: boolean,
 *         body: string, bytes: number, lines: number, managed: boolean,
 *         sitemaps: string[], agents: string[], issues: Array<object>}}
 */
export const robotsState = reactive({
  loading: false,
  error: '',
  readAt: '',
  served: false,
  body: '',
  bytes: 0,
  lines: 0,
  managed: false,
  sitemaps: [],
  agents: [],
  issues: [],
  reach: null,
})

/**
 * @type {{loading: boolean, error: string, readAt: string, url: string,
 *         http: ?number, reachable: boolean, reason: string, bytes: number,
 *         truncated: boolean, xml: string, stats: object}}
 */
export const sitemapState = reactive({
  loading: false,
  error: '',
  readAt: '',
  url: '',
  http: null,
  reachable: false,
  reason: '',
  bytes: 0,
  truncated: false,
  xml: '',
  stats: {},
})

export async function readInto(store, call, fields) {
  if (store.loading) return
  store.loading = true
  store.error = ''
  return land(store, call, fields, () => true)
}

async function land(store, call, fields, current) {
  try {
    const payload = await call()
    if (!current()) return
    for (const field of fields) store[field] = payload[field]
    store.readAt = new Date().toISOString()
  } catch (e) {
    if (!current()) return
    for (const field of fields) store[field] = emptyLike(store[field])
    store.readAt = ''
    store.error = (e && e.message) || ''
  } finally {
    if (current()) store.loading = false
  }
}

function emptyLike(value) {
  if (Array.isArray(value)) return []
  if (value === null) return null
  switch (typeof value) {
    case 'string': return ''
    case 'number': return 0
    case 'boolean': return false
    default: return {}
  }
}

/**
 * @type {{loading: boolean, error: string, readAt: string, fetched: boolean,
 *         url: string, http: ?number, reason: string, hasBlock: boolean,
 *         serp: object, social: object, code: object, schema: object}}
 */
export const pageState = reactive({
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
})

/**
 * @type {{loading: boolean, error: string, readAt: string, url: string,
 *         status: string, checks: Array<object>, crawlers: Array<object>,
 *         blockedCount: number}}
 */
export const aiAccessState = reactive({
  loading: false,
  error: '',
  readAt: '',
  url: '',
  status: '',
  checks: [],
  crawlers: [],
  blockedCount: 0,
})

/**
 * @type {{loading: boolean, error: string, readAt: string, types: Array<object>,
 *         pages: Array<object>, keep: Array<object>, keepTotal: number,
 *         absent: string[], truncated: boolean, scanned: number, summary: object}}
 */
export const indexingState = reactive({
  loading: false,
  error: '',
  readAt: '',
  types: [],
  pages: [],
  keep: [],
  keepTotal: 0,
  absent: [],
  truncated: false,
  scanned: 0,
  summary: { recommended: 0, confirmed: 0, pending: 0 },
})

const ROBOTS_FIELDS = ['served', 'body', 'bytes', 'lines', 'managed', 'sitemaps', 'agents', 'issues', 'reach']
const SITEMAP_FIELDS = ['url', 'http', 'reachable', 'reason', 'bytes', 'truncated', 'xml', 'stats']
const PAGE_FIELDS = ['fetched', 'url', 'http', 'reason', 'hasBlock', 'serp', 'social', 'code', 'schema']
const AI_ACCESS_FIELDS = ['url', 'status', 'checks', 'crawlers', 'blockedCount']
const INDEXING_FIELDS = ['types', 'pages', 'keep', 'keepTotal', 'absent', 'truncated', 'scanned', 'summary']

/** @param {() => Promise<object>} call normally `api.previewRobots` */
export function readRobots(call) {
  return readInto(robotsState, call, ROBOTS_FIELDS)
}

/** @param {() => Promise<object>} call normally `api.previewSitemap` */
export function readSitemap(call) {
  return readInto(sitemapState, call, SITEMAP_FIELDS)
}

export const sitemapPartState = reactive({ ...blankSitemap(), open: '' })

let partRead = 0

function blankSitemap() {
  return {
    loading: false, error: '', readAt: '', url: '', http: null, reachable: false, reason: '',
    bytes: 0, truncated: false, xml: '', stats: {},
  }
}

export function openSitemapPart(call, url) {
  const mine = ++partRead
  Object.assign(sitemapPartState, blankSitemap(), { open: url, loading: true })
  return land(sitemapPartState, () => call(url), SITEMAP_FIELDS, () => mine === partRead)
}

export function closeSitemapPart() {
  partRead++
  Object.assign(sitemapPartState, blankSitemap(), { open: '' })
}

/**
 * @param {() => Promise<object>} call normally `api.previewPage`
 */
export function readPage(call) {
  return readInto(pageState, call, PAGE_FIELDS)
}

export function readAiAccess(call) {
  return readInto(aiAccessState, call, AI_ACCESS_FIELDS)
}

/**
 * @param {() => Promise<object>} call normally `api.indexingScan`
 */
export function readIndexing(call) {
  return readInto(indexingState, call, INDEXING_FIELDS)
}

/**
 * @param {string} fileName `robots.txt`, `sitemap.xml`; `''` names the home page
 * @returns {string} that file's absolute address at the site root — one home for the robots
 *          dialog, the sitemap dialog and the screen. WordPress hands the front address as
 *          `siteRoot`, since its admin can sit on another address than the site; Joomla hands
 *          none, and the address is read off the admin's own location.
 */
export function siteRootUrl(fileName) {
  const boot = (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}
  if (boot.siteRoot) return String(boot.siteRoot).replace(/\/+$/, '') + '/' + fileName

  const origin = window.location.origin
  const path = window.location.pathname.replace(/\/administrator(\/.*)?$/, '/')

  return origin + path.replace(/\/+$/, '') + '/' + fileName
}

export function utcStamp(stored) {
  if (!stored) return ''
  const iso = String(stored)

  return /[zZ]|[+-]\d\d:?\d\d$/.test(iso) ? iso : iso.replace(' ', 'T') + 'Z'
}

export function readAtLabel(iso) {
  if (!iso) return ''
  try {
    return new Date(iso).toLocaleString('en-GB', { dateStyle: 'long', timeStyle: 'medium' })
  } catch {
    return iso
  }
}

/**
 * @param {string} text the served document, exactly as the endpoint returned it
 * @returns {string} the same text, safe for a highlighter and for `v-html`
 */
export function escapeHtml(text) {
  return String(text == null ? '' : text)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
}

