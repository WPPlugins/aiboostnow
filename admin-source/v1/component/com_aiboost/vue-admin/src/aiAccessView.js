import { rowDisclosure } from './rowDisclosure.js'
import { ROBOTS_UNREAD_KEY } from './siteReach.js'

const STAT_LEVELS = ['fail', 'pass', 'info']

const STAT_CLASSES = {
  fail: 'ab-stat--danger',
  pass: 'ab-stat--success',
  info: 'ab-stat--info',
}

const STAT_LABEL_KEYS = {
  fail: 'COM_AIBOOST_AUDIT_STAT_FAIL',
  pass: 'COM_AIBOOST_AUDIT_STAT_PASS',
  info: 'COM_AIBOOST_AUDIT_STAT_INFO',
}

const ROW_TITLE_KEYS = {
  page_reachable: 'COM_AIBOOST_AUDIT_ROW_PAGE_REACHABLE',
  robots_served:  'COM_AIBOOST_AUDIT_ROW_ROBOTS_SERVED',
  search_bots:    'COM_AIBOOST_AUDIT_ROW_SEARCH_BOTS',
  browsing_bots:  'COM_AIBOOST_AUDIT_ROW_BROWSING_BOTS',
  training_bots:  'COM_AIBOOST_AUDIT_ROW_TRAINING_BOTS',
  x_robots_tag:   'COM_AIBOOST_AUDIT_ROW_X_ROBOTS_TAG',
  meta_robots:    'COM_AIBOOST_AUDIT_ROW_META_ROBOTS',
  googlebot:      'COM_AIBOOST_AUDIT_ROW_GOOGLEBOT',
  applebot:       'COM_AIBOOST_AUDIT_ROW_APPLEBOT',
}

const WATCHED_SENTENCE_KEYS = {
  googlebot: 'COM_AIBOOST_AUDIT_ROW_GOOGLEBOT_BLOCKED',
  applebot:  'COM_AIBOOST_AUDIT_ROW_APPLEBOT_BLOCKED',
}

const ROW_NOTE_KEYS = [
  'COM_AIBOOST_AUDIT_ROW_GOOGLE_EXTENDED_BLOCKED',
  'COM_AIBOOST_AUDIT_ROW_CLOUDFLARE',
  'COM_AIBOOST_AUDIT_ROW_CLOUDFLARE_PART',
  'COM_AIBOOST_AUDIT_ROW_NOSNIPPET',
  'COM_AIBOOST_AUDIT_ROW_NOARCHIVE',
]

const DIRECTIVE_SENTENCE_KEYS = [
  'COM_AIBOOST_AUDIT_ROW_NOSNIPPET',
  'COM_AIBOOST_AUDIT_ROW_NOARCHIVE',
  'COM_AIBOOST_AUDIT_ROW_BOT_DIRECTIVE',
  'COM_AIBOOST_AUDIT_ROW_BOT_HEADER_DIRECTIVE',
]

const DIRECTIVE_SOURCES = ['x_robots_tag', 'meta_robots']

function directiveSource(row) {
  const source = row.source || row.id

  return DIRECTIVE_SOURCES.includes(source) ? source : ''
}

const LEVEL_WORD_KEYS = {
  pass: 'COM_AIBOOST_AUDIT_LEVEL_PASS',
  fail: 'COM_AIBOOST_AUDIT_LEVEL_FAIL',
  warn: 'COM_AIBOOST_AUDIT_LEVEL_WARN',
  info: 'COM_AIBOOST_AUDIT_LEVEL_INFO',
}

const SOURCE_KEYS = {
  managed: 'COM_AIBOOST_AUDIT_AI_SOURCE_MANAGED',
  owner:   'COM_AIBOOST_AUDIT_AI_SOURCE_OWNER',
  ownerAllow: 'COM_AIBOOST_AUDIT_AI_SOURCE_OWNER_ALLOW',
  default: 'COM_AIBOOST_AUDIT_AI_SOURCE_DEFAULT',
}

const LEVEL_ICONS = { fail: 'err', warn: 'warn', info: 'info', pass: 'ok' }
const LEVEL_ICON_TONES = { fail: 'bad', warn: 'warn', info: 'dim', pass: 'ok' }
const LEVEL_BADGES = {
  fail: 'ab-badge--danger',
  warn: 'ab-badge--warning',
  pass: 'ab-badge--success',
  info: 'ab-badge--info',
}

/**
 * @param  {Array<{level: string}>} checks the `checks` array as the server sent it
 * @return {Array<{level: string, count: number, cls: string, labelKey: string}>}
 */
export function statCards(checks) {
  const rows = checks || []

  return STAT_LEVELS.map((level) => {
    const count = rows.filter((row) => row.level === level).length

    return {
      level,
      count,
      cls: count === 0 ? '' : STAT_CLASSES[level],
      labelKey: STAT_LABEL_KEYS[level],
    }
  })
}

/**
 * @return {string[]}
 */
export function checkEvidence(row) {
  if (!row || row.looked === false) {
    return []
  }

  if (WATCHED_SENTENCE_KEYS[row.id]) {
    return crawlerEvidence(row)
  }

  const value = String(row.value || '').trim()
  if (value === '') {
    return []
  }

  const bot = row.bot || ''
  if (directiveSource(row) === 'x_robots_tag') {
    return ['X-Robots-Tag: ' + (bot ? bot + ': ' : '') + value]
  }
  if (directiveSource(row) === 'meta_robots') {
    return ['<meta name="' + (bot || 'robots') + '" content="' + value + '">']
  }

  return []
}

function quotedAgent(row) {
  const group = row.governedBy || ''
  const name = row.userAgent || ''

  if (group !== '' && name !== '' && group.toLowerCase() === name.toLowerCase()) {
    return name
  }

  return group || name
}

/**
 * @return {string[]}
 */
export function crawlerEvidence(row) {
  if (!row) {
    return []
  }

  const agent = quotedAgent(row)
  const lines = []

  if (row.line && row.rule) {
    lines.push('User-agent: ' + agent + ' → ' + row.rule)
  }
  if (row.overriddenLine && row.overriddenRule) {
    lines.push('User-agent: ' + agent + ' → ' + row.overriddenRule)
  }

  return lines
}

/**
 * @return {{blocked: number, total: number, names: string}}
 */
export function blockedSummary(crawlers) {
  const rows = crawlers || []
  const blocked = rows.filter((row) => row.blocked)

  return {
    blocked: blocked.length,
    total: rows.length,
    names: blocked.map((row) => row.userAgent).join(', '),
  }
}

/**
 * @param  {{names: string}} summary as {@see blockedSummary} returned it
 * @return {string} '' when nothing is blocked, otherwise ' ' + the names
 */
export function namesSuffix(summary) {
  return summary.names ? ' ' + summary.names : ''
}

/**
 * @return {{key: string, params: object}}
 */
export function sentenceKey(row) {
  if (row.looked === false) {
    return { key: 'COM_AIBOOST_AUDIT_ROW_NOT_LOOKED', params: {} }
  }

  if (WATCHED_SENTENCE_KEYS[row.id]) {
    return { key: WATCHED_SENTENCE_KEYS[row.id], params: {} }
  }

  if (row.id === 'page_reachable') {
    return row.level === 'pass'
      ? { key: 'COM_AIBOOST_AUDIT_ROW_REACHABLE_OK', params: { http: row.http } }
      : { key: 'COM_AIBOOST_AUDIT_ROW_REACHABLE_NO', params: {} }
  }

  if (row.id === 'robots_served') {
    if (row.unread === true) {
      return { key: ROBOTS_UNREAD_KEY, params: {} }
    }

    return {
      key: row.level === 'pass' ? 'COM_AIBOOST_AUDIT_ROW_ROBOTS_YES' : 'COM_AIBOOST_AUDIT_ROW_ROBOTS_NO',
      params: {},
    }
  }

  if (directiveSource(row) !== '') {
    if (DIRECTIVE_SENTENCE_KEYS.includes(row.sentenceKey)) {
      return { key: row.sentenceKey, params: row.params || {} }
    }

    return row.value
      ? { key: 'COM_AIBOOST_AUDIT_ROW_DIRECTIVE', params: { value: row.value } }
      : { key: 'COM_AIBOOST_AUDIT_ROW_DIRECTIVE_NONE', params: {} }
  }

  return row.blocked === 0
    ? { key: 'COM_AIBOOST_AUDIT_ROW_GROUP_OK', params: { total: row.total } }
    : {
      key: 'COM_AIBOOST_AUDIT_ROW_GROUP_BLOCKED',
      params: { blocked: row.blocked, total: row.total, names: (row.names || []).join(', ') },
    }
}

/**
 * @return {string} the extra line a row carries, or '' when it carries none this screen knows
 */
export function rowNoteKey(row) {
  const key = String(row?.noteKey || '')

  return ROW_NOTE_KEYS.includes(key) ? key : ''
}

export function rowTitleKey(row) {
  return ROW_TITLE_KEYS[row.id] || ROW_TITLE_KEYS[directiveSource(row)] || 'COM_AIBOOST_AUDIT_ROW_UNKNOWN'
}

export function levelWordKey(level) {
  return LEVEL_WORD_KEYS[level] || LEVEL_WORD_KEYS.info
}

export function levelIcon(level) {
  return LEVEL_ICONS[level] || LEVEL_ICONS.info
}

export function levelIconTone(level) {
  return LEVEL_ICON_TONES[level] || LEVEL_ICON_TONES.info
}

export function levelBadge(level) {
  return LEVEL_BADGES[level] || LEVEL_BADGES.info
}

export function crawlerLevel(row) {
  if (!row.blocked) {
    return 'pass'
  }

  return row.ours ? 'info' : 'fail'
}

export function crawlerWordKey(row) {
  if (!row.blocked) {
    return 'COM_AIBOOST_AUDIT_AI_ALLOWED'
  }

  return row.ours ? 'COM_AIBOOST_AUDIT_AI_BLOCKED_BY_YOU' : 'COM_AIBOOST_AUDIT_AI_BLOCKED'
}

export function sourceKey(row) {
  if (row.decidedBy === 'owner' && !row.blocked) {
    return SOURCE_KEYS.ownerAllow
  }

  return SOURCE_KEYS[row.decidedBy] || SOURCE_KEYS.default
}

export function sourceSentence(row) {
  return { key: sourceKey(row), params: { agent: quotedAgent(row) } }
}

export const crawlerOpens = () => true
export const discloseSay = (open) => (open
  ? 'COM_AIBOOST_AUDIT_AI_DETAIL_CLOSE'
  : 'COM_AIBOOST_AUDIT_AI_DETAIL_OPEN')

export const crawlerDisclosure = () => rowDisclosure((row) => row.id, crawlerOpens)
