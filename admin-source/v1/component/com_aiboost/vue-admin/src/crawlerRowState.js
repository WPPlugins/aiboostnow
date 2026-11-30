export const BOT_ALLOW = 'allow'
export const BOT_BLOCK = 'block'

export const GROUP_ANSWERS = Object.freeze([
  Object.freeze({ value: BOT_ALLOW, labelKey: 'COM_AIBOOST_CRAWLERS_ALLOW_ALL' }),
  Object.freeze({ value: BOT_BLOCK, labelKey: 'COM_AIBOOST_CRAWLERS_BLOCK_ALL' }),
])

export const ROW_ANSWERS = Object.freeze([
  Object.freeze({ value: BOT_ALLOW, labelKey: 'COM_AIBOOST_ALLOW' }),
  Object.freeze({ value: BOT_BLOCK, labelKey: 'COM_AIBOOST_BLOCK' }),
])

export const FAMILY_AI = 'ai'
export const FAMILY_SCRAPER = 'scraper'

const FAMILY_FIELD = {
  [FAMILY_AI]: 'robots_bot_rules',
  [FAMILY_SCRAPER]: 'robots_scraper_rules',
}

const CORPUS_PURPOSES = ['AIBOOST_V1_ROBOTS_PURPOSE_TRAINING', 'AIBOOST_V1_ROBOTS_PURPOSE_DATASET']

const PURPOSE_SEARCH = 'AIBOOST_V1_ROBOTS_PURPOSE_SEARCH'
const PURPOSE_BROWSING = 'AIBOOST_V1_ROBOTS_PURPOSE_BROWSING'
const PURPOSE_SEO = 'AIBOOST_V1_ROBOTS_PURPOSE_SEO'
const PURPOSE_ADS = 'AIBOOST_V1_ROBOTS_PURPOSE_ADS'

export const GROUP_CORPUS = 'corpus'
export const GROUP_MIXED = 'mixed'
const GROUP_UNDECLARED = 'undeclared'

const GROUP_ORDER = [GROUP_CORPUS, PURPOSE_SEARCH, PURPOSE_BROWSING, PURPOSE_ADS, PURPOSE_SEO, GROUP_UNDECLARED]

const GROUP_STRINGS = {
  [GROUP_CORPUS]: ['COM_AIBOOST_CRAWLERS_GROUP_CORPUS', 'COM_AIBOOST_CRAWLERS_GROUP_CORPUS_HELP'],
  [PURPOSE_SEARCH]: ['COM_AIBOOST_CRAWLERS_GROUP_SEARCH', 'COM_AIBOOST_CRAWLERS_GROUP_SEARCH_HELP'],
  [PURPOSE_BROWSING]: ['COM_AIBOOST_CRAWLERS_GROUP_BROWSING', 'COM_AIBOOST_CRAWLERS_GROUP_BROWSING_HELP'],
  [PURPOSE_ADS]: ['COM_AIBOOST_CRAWLERS_GROUP_ADS', 'COM_AIBOOST_CRAWLERS_GROUP_ADS_HELP'],
  [PURPOSE_SEO]: ['COM_AIBOOST_CRAWLERS_GROUP_SEO', 'COM_AIBOOST_CRAWLERS_GROUP_SEO_HELP'],
  [GROUP_UNDECLARED]: ['COM_AIBOOST_CRAWLERS_GROUP_UNDECLARED', 'COM_AIBOOST_CRAWLERS_GROUP_UNDECLARED_HELP'],
}

function groupKeyFor(bot) {
  const purpose = String(bot?.purposeKey ?? '').trim()
  if (purpose === '') return GROUP_UNDECLARED

  return CORPUS_PURPOSES.includes(purpose) ? GROUP_CORPUS : purpose
}

function groupStrings(key) {
  return GROUP_STRINGS[key] || GROUP_STRINGS[GROUP_UNDECLARED]
}

function groupLabelKey(key) {
  return groupStrings(key)[0]
}

function groupHelpKey(key) {
  return groupStrings(key)[1] || ''
}

/**
 * @returns {Array<{key:string,labelKey:string,helpKey:string,bots:Array<Object>}>}
 */
export function crawlerGroups(bots) {
  const byKey = new Map()

  for (const bot of bots || []) {
    const key = groupKeyFor(bot)
    if (!byKey.has(key)) {
      byKey.set(key, { key, labelKey: groupLabelKey(key), helpKey: groupHelpKey(key), bots: [] })
    }
    byKey.get(key).bots.push(bot)
  }

  const rank = (key) => (GROUP_ORDER.includes(key) ? GROUP_ORDER.indexOf(key) : GROUP_ORDER.length)

  return [...byKey.values()].sort((a, b) => rank(a.key) - rank(b.key))
}

/**
 * @returns {string} 'allow' | 'block' | 'mixed' | '' when the group has no members
 */
export function groupAnswer(bots, rules) {
  let answer = ''
  for (const bot of bots || []) {
    const own = effectiveRule((rules || {})[bot.id])
    if (answer === '') answer = own
    else if (answer !== own) return GROUP_MIXED
  }

  return answer
}

/**
 * @returns {Record<string,string>} only the crawlers this answer MOVES
 */
export function groupChanges(bots, policy, rules) {
  const out = {}
  for (const bot of bots || []) {
    if (normaliseRule((rules || {})[bot.id]) !== policy) out[bot.id] = policy
  }

  return out
}

function botRuleIsBlocked(rule) {
  const value = String(rule ?? '').toLowerCase().trim()
  return value === BOT_BLOCK || value === 'disallow'
}

function normaliseRule(rule) {
  const value = String(rule ?? '').toLowerCase().trim()
  if (value === BOT_ALLOW) return BOT_ALLOW

  return botRuleIsBlocked(value) ? BOT_BLOCK : ''
}

/**
 * @returns {string} what the served file says about a row: BOT_ALLOW | BOT_BLOCK
 */
export function effectiveRule(rule) {
  return normaliseRule(rule) === BOT_BLOCK ? BOT_BLOCK : BOT_ALLOW
}

export function flippedRule(rule) {
  return effectiveRule(rule) === BOT_BLOCK ? BOT_ALLOW : BOT_BLOCK
}

/**
 * @returns {string} the organisation under a crawler's name, or '' when that would repeat it
 */
export function rowVendorLine(bot) {
  const vendor = String(bot?.vendor ?? '').trim()

  return vendor === String(bot?.ua ?? '').trim() ? '' : vendor
}

/**
 * @returns {Array<{id:string,ua:string,vendor:string,purposeKey:string,noteKey:string}>}
 */
export function crawlerFamily(family) {
  const boot = (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}
  const all = boot.crawlers || {}
  return Array.isArray(all[family]) ? all[family] : []
}

/**
 * @returns {Record<string,string>} crawler id => 'allow' | 'block'
 */
export function readFamilyRules(settings, family) {
  let parsed = {}
  try { parsed = JSON.parse(settings[FAMILY_FIELD[family]] || '{}') || {} } catch { }
  if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) parsed = {}

  const known = {}
  const out = {}
  for (const crawler of crawlerFamily(family)) {
    known[String(crawler.id ?? '').toLowerCase().trim()] = crawler.id
    out[crawler.id] = ''
  }

  for (const [key, rule] of Object.entries(parsed)) {
    const id = known[String(key).toLowerCase().trim()]
    if (id === undefined || typeof rule !== 'string') continue

    const answer = normaliseRule(rule)
    if (answer !== '') out[id] = answer
  }

  return out
}

export function writeFamilyRules(settings, family, rules) {
  const kept = {}
  for (const [id, rule] of Object.entries(rules || {})) {
    if (rule === BOT_ALLOW || rule === BOT_BLOCK) kept[id] = rule
  }
  settings[FAMILY_FIELD[family]] = JSON.stringify(kept)
}
