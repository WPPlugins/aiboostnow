import { rowDisclosure } from './rowDisclosure.js'
import { t as abT } from './i18n.js'
import { readableAddress } from './readableAddress.js'

export { LOADS_CHECK } from './analyzerFold.js'

export const TONES = {
  fail: 'ab-badge--danger',
  warn: 'ab-badge--warning',
  info: 'ab-badge--info',
  pass: 'ab-badge--success',
}

export const LEVEL_WORDS = {
  fail: 'COM_AIBOOST_AUDIT_LEVEL_FAIL',
  warn: 'COM_AIBOOST_AUDIT_LEVEL_WARN',
  info: 'COM_AIBOOST_AUDIT_LEVEL_INFO',
  pass: 'COM_AIBOOST_AUDIT_LEVEL_PASS',
}

export const SETTINGS_HREF = {
  title:          '#/settings?tab=titles',
  meta_desc:      '#/settings?tab=titles',
  canonical:      '#/settings?tab=titles',
  robots_noindex: '#/settings?tab=titles&section=indexing',
  og_title:       '#/settings?tab=social',
  og_description: '#/settings?tab=social',
  og_image:       '#/settings?tab=social',
  schema_jsonld:  '#/settings',
  robots_txt:     '#/settings?tab=robots&section=file',
  sitemap_xml:    '#/settings?tab=search-engines',
}

export const tone = (level) => TONES[level] || ''
export const levelWord = (level) => abT(LEVEL_WORDS[level] || LEVEL_WORDS.info)
export const settingsHref = (check) => SETTINGS_HREF[check] || ''

const NO_SETTING_FIXES = ['noindex_header']

/**
 * @param   {{id:string, check:string, ids:?Array<string>}} row one finding, or the folded row with
 *   the id of every finding that failed on a page
 * @returns {string} where those findings are fixed in settings, '' when no setting fixes any of them
 */
export function findingHref(row) {
  const ids = row && Array.isArray(row.ids) && row.ids.length ? row.ids : [row && row.id]

  return ids.some((id) => NO_SETTING_FIXES.indexOf(id) === -1) ? settingsHref(row && row.check) : ''
}

export const checkLabel = (row) => abT(row.checkKey || '')
export const checkWhy = (row) => abT(row.whyKey || '')
export const findingSentence = (row) => abT(row.textKey || '', row.values || {})
export const findingAdvice = (row) => abT(row.adviceKey || '', row.values || {})

export const rowOpens = (row) => (row && row.level) !== 'pass'
export const discloseSay = (open) => (open
  ? 'COM_AIBOOST_ANALYZER_DETAIL_CLOSE'
  : 'COM_AIBOOST_ANALYZER_DETAIL_OPEN')
export const discloseNone = () => 'COM_AIBOOST_ANALYZER_DETAIL_NONE'

export const checkDisclosure = () => rowDisclosure((row) => row.check, rowOpens)

export function affected(row) {
  const total = Number((row && row.total) || 0)
  const count = Number((row && row.failing) || 0)

  return count
    ? { key: 'COM_AIBOOST_ANALYZER_PAGES_RATIO', params: { count, total } }
    : { key: 'COM_AIBOOST_ANALYZER_PAGES_NONE', params: { total } }
}

export const UNREADABLE_SHOWN = 10

export const PAGE_TALLIES = [
  { at: 'fail', key: 'COM_AIBOOST_ANALYZER_PAGES_FAIL', one: 'COM_AIBOOST_ANALYZER_PAGES_FAIL_ONE', tone: 'ab-badge--danger' },
  { at: 'warn', key: 'COM_AIBOOST_ANALYZER_PAGES_WARN', one: 'COM_AIBOOST_ANALYZER_PAGES_WARN_ONE', tone: 'ab-badge--warning' },
  { at: 'clean', key: 'COM_AIBOOST_ANALYZER_PAGES_CLEAN', one: 'COM_AIBOOST_ANALYZER_PAGES_CLEAN_ONE', tone: 'ab-badge--success' },
]

/**
 * @param   {{fail:number, warn:number, clean:number, total:number}} pages
 * @returns {Array<{at:string, key:string, tone:string, count:number}>} the badges to DRAW
 */
export function pageBadges(pages) {
  return PAGE_TALLIES
    .map((tally) => {
      const count = Number((pages && pages[tally.at]) || 0)
      return { at: tally.at, key: count === 1 ? tally.one : tally.key, tone: tally.tone, count }
    })
    .filter((one) => one.count > 0)
}

/**
 * @param   {{read:number, missed:number}} run
 * @returns {?{key:string, params:{asked:number}}} null when every address answered; `asked` is
 *   the two added together
 */
export function readingSay(run) {
  const read = Number((run && run.read) || 0)
  const missed = Number((run && run.missed) || 0)
  const asked = read + missed

  if (missed === 0) return null

  return read === 0
    ? { key: 'COM_AIBOOST_ANALYZER_READ_NONE', params: { asked } }
    : { key: 'COM_AIBOOST_ANALYZER_READ_SOME', params: { read, asked, missed } }
}

/**
 * @param   {{missed:number, shown:number}} run
 * @returns {?{key:string, params:object}} the line over the list, naming shown against missed
 */
export function unreadableSay(run) {
  const missed = Number((run && run.missed) || 0)
  const shown = Math.min(Number((run && run.shown) || 0), missed)

  if (missed === 0) return null

  return shown < missed
    ? { key: 'COM_AIBOOST_ANALYZER_UNREADABLE_SOME', params: { shown, missed } }
    : { key: 'COM_AIBOOST_ANALYZER_AFFECTED_HEAD', params: {} }
}

/**
 * @param   {string} to   an address a hop pointed at
 * @param   {string} from the address that was asked for
 * @returns {string} `to` with the part it shares with `from` cut to an ellipsis
 */
export function shortAddress(to, from) {
  let there
  let here
  try {
    there = new URL(to)
    here = new URL(from)
  } catch (e) {
    return String(to || '')
  }
  if (there.origin !== here.origin) return String(to)

  const toParts = there.pathname.split('/')
  const fromParts = here.pathname.split('/')
  let at = 0
  while (at < toParts.length - 1 && at < fromParts.length - 1 && toParts[at] === fromParts[at]) at += 1

  return '…/' + toParts.slice(at).join('/') + there.search + there.hash
}

/**
 * @param   {{url:string, http:?number, reason:string, chain:Array<{http:?number, nextUrl:string}>}} entry
 * @returns {{steps:Array<{key:string, params:object}>, stop:?{key:string, params:object}}} what each
 *   hop answered, in order, and why the request stopped when no hop's answer says it
 */
export function loadsHops(entry) {
  const chain = Array.isArray(entry && entry.chain) ? entry.chain : []
  const steps = []
  for (const hop of chain) {
    const http = hop && hop.http
    if (!http) continue
    const first = steps.length === 0
    steps.push(hop.nextUrl
      ? {
        key: first ? 'COM_AIBOOST_ANALYZER_LOADS_FIRST_REDIRECT' : 'COM_AIBOOST_ANALYZER_LOADS_NEXT_REDIRECT',
        params: { http, to: readableAddress(shortAddress(hop.nextUrl, entry.url)) },
      }
      : { key: first ? 'COM_AIBOOST_ANALYZER_LOADS_FIRST_ANSWER' : 'COM_AIBOOST_ANALYZER_LOADS_NEXT_ANSWER', params: { http } })
  }
  const last = chain[chain.length - 1]
  const ended = steps.length > 0 && !(last && last.nextUrl) && /^http-/.test(entry.reason || '')

  return { steps, stop: ended ? null : unreadableWhy(entry) }
}

/**
 * @param   {object} entry one address that was asked and not read, as {@link loadsHops} takes it
 * @returns {string} its hops as one sentence, then the stop the hops do not explain
 */
export function loadsLine(entry) {
  const hops = loadsHops(entry)
  const steps = hops.steps.map((one) => abT(one.key, one.params)).join(', ')
  const stop = hops.stop ? abT(hops.stop.key, hops.stop.params) : ''

  return [steps && steps + '.', stop].filter(Boolean).join(' ')
}

const OFFSITE_REASONS = ['blocked-url', 'redirect-refused']
const LOOP_REASONS = ['redirect-loop', 'too-many-redirects']

export const LOADS_SAID = [
  { kind: 'error', key: 'COM_AIBOOST_ANALYZER_FINDING_LOADS' },
  { kind: 'silent', key: 'COM_AIBOOST_ANALYZER_FINDING_LOADS_NO_ANSWER' },
  { kind: 'offsite', key: 'COM_AIBOOST_ANALYZER_FINDING_LOADS_OFFSITE' },
]

/**
 * @param   {{http:?number, reason:string}} entry one address that was asked and not read
 * @returns {string} what happened to it: an answer with no page to read, which a redirect loop
 *   also ends on in a browser, no answer at all, or a way off the site
 */
export function loadsKind(entry) {
  const reason = (entry && entry.reason) || ''
  if (OFFSITE_REASONS.indexOf(reason) !== -1) return 'offsite'
  if ((entry && entry.http) || LOOP_REASONS.indexOf(reason) !== -1) return 'error'

  return 'silent'
}

/**
 * @param   {Array<object>} entries the unread addresses drawn, in the order the scan asked them
 * @returns {Array<{kind:string, key:string, entries:Array<object>}>} one group per thing that
 *   happened, each under its own sentence, none for a thing that did not happen
 */
export function loadsGroups(entries) {
  return LOADS_SAID
    .map((said) => ({ ...said, entries: (entries || []).filter((one) => loadsKind(one) === said.kind) }))
    .filter((group) => group.entries.length > 0)
}

/**
 * @param   {{http:?number, reason:string}} result one read that did not answer
 * @returns {?{key:string, params:object}} what the server answered, null when no answer came back
 */
export function unreadableWhy(result) {
  const reason = (result && result.reason) || ''
  const http = result && result.http
  if (OFFSITE_REASONS.indexOf(reason) !== -1) return { key: 'COM_AIBOOST_AUDIT_STOPPED_OFFSITE', params: {} }
  if (LOOP_REASONS.indexOf(reason) !== -1) return { key: 'COM_AIBOOST_AUDIT_STOPPED_LOOP', params: {} }
  if (http) return { key: 'COM_AIBOOST_AUDIT_UNREADABLE_HTTP', params: { http } }
  if (reason === '') return null

  return { key: 'COM_AIBOOST_AUDIT_UNREADABLE_BODY', params: {} }
}

/**
 * @param   {{http:?number, reason:string}} result one page read that did not answer
 * @returns {{key:string, params:object}} the answer, or the sentence for a server that could not reach itself
 */
export function unreadableSaid(result) {
  return unreadableWhy(result) || { key: 'COM_AIBOOST_AUDIT_UNREADABLE_BODY', params: {} }
}

/**
 * @param   {{truncated:boolean, cap:number, read:number}} run
 * @returns {?{key:string, params:{cap:number}}} null when the scan took every address there is,
 *   and null again when nothing answered
 */
export function cappedSay(run) {
  const cap = Number((run && run.cap) || 0)
  const read = Number((run && run.read) || 0)

  if (!(run && run.truncated === true && cap > 0 && read > 0)) return null

  return { key: 'COM_AIBOOST_PAGES_SCAN_CAPPED', params: { cap } }
}

export function chipsFor(rows) {
  const at = (level) => rows.filter((r) => r.level === level).length
  return [
    { key: 'all', label: abT('COM_AIBOOST_ANALYZER_FILTER_ALL'), tone: 'all', count: rows.length },
    { key: 'attention', label: abT('COM_AIBOOST_ANALYZER_FILTER_ATTENTION'), tone: 'actionable', count: at('fail') + at('warn') },
    { key: 'fail', label: abT('COM_AIBOOST_ANALYZER_FILTER_FAIL'), tone: 'error', count: at('fail') },
    { key: 'warn', label: abT('COM_AIBOOST_ANALYZER_FILTER_WARN'), tone: 'warning', count: at('warn') },
    { key: 'info', label: abT('COM_AIBOOST_ANALYZER_FILTER_INFO'), tone: 'info', count: at('info') },
    { key: 'pass', label: abT('COM_AIBOOST_ANALYZER_FILTER_PASS'), tone: 'pass', count: at('pass') },
  ]
}

export function visibleRows(rows, filter) {
  if (filter === 'all') return rows
  if (filter === 'attention') return rows.filter((r) => r.level === 'fail' || r.level === 'warn')
  return rows.filter((r) => r.level === filter)
}
