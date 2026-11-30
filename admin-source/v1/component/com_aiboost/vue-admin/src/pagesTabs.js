export const PAGES_TABS = [
  { id: 'list',   labelKey: 'COM_AIBOOST_PAGES_TAB_LIST' },
  { id: 'run',    labelKey: 'COM_AIBOOST_PAGES_TAB_RUN' },
  { id: 'advice', labelKey: 'COM_AIBOOST_PAGES_TAB_ADVICE' },
  { id: 'check',  labelKey: 'COM_AIBOOST_PAGES_TAB_CHECK' },
]

export const PAGES_TAB_IDS = PAGES_TABS.map((one) => one.id)

export const PAGES_DEFAULT_TAB = 'list'

export const RETIRED_PAGES_TABS = {
  problems: 'advice',
  page: 'check',
}

export function isPagesTab(id) {
  return PAGES_TAB_IDS.indexOf(String(id)) !== -1
}

export function resolvePagesTab(id) {
  const asked = id === undefined || id === null ? '' : String(id)
  if (isPagesTab(asked)) return asked
  if (Object.prototype.hasOwnProperty.call(RETIRED_PAGES_TABS, asked)) return RETIRED_PAGES_TABS[asked]

  return PAGES_DEFAULT_TAB
}

/**
 * @param {string} url   the address Check addresses reads on arrival
 * @param {string} pane  the id of a pane `PagesCheckTab.vue` draws, open once the read lands
 * @returns {object} a router location that opens Check addresses on that address
 */
export function checkAddressLink(url, pane) {
  return { path: '/pages', query: { tab: 'check', url, pane } }
}

/**
 * @param {object} query  the Pages route's query
 * @returns {{url: string, pane: string}|null} the address a link handed Check addresses, with the
 *          pane it asked for, or '' when it named none; null when the link handed no address, or
 *          handed one to another tab
 */
export function checkAskedBy(query) {
  const q = query || {}
  if (resolvePagesTab(q.tab) !== 'check') return null
  const url = typeof q.url === 'string' ? q.url.trim() : ''
  if (url === '') return null
  const pane = typeof q.pane === 'string' ? q.pane : ''

  return { url, pane }
}
