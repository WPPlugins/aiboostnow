import { t } from './i18n.js'
import { screenDrawn } from './drawnScreens.js'
import { SETTINGS_PATH, SETTINGS_DEFAULT_TAB } from './settingsAddress.js'
import { sidebarGroupFactories } from '#edition/sidebar.js'

export { SETTINGS_PATH, SETTINGS_DEFAULT_TAB, settingsTo } from './settingsAddress.js'

/**
 * @param {string} path the address bar's path
 * @param {Record<string,*>} query the address bar's query
 * @returns {string} which settings tab is open, or '' off that screen. ⛔ The default tab
 *   is reached with NO `tab` at all, so every reader of the open tab asks this and never
 *   `query.tab` — {@see settingsTo} is what writes the empty query.
 */
export function openSettingsTab(path, query) {
  return path === SETTINGS_PATH ? String((query || {}).tab || SETTINGS_DEFAULT_TAB) : ''
}

/**
 * @param {string} tab a settings tab id
 * @param {string} [section] a sub-tab, when the control is not on the tab's own landing
 * @returns {string} the same address written out, for a caller that must compare it to
 *   where the owner is standing — {@see atRoute}, which an object cannot be given to.
 */
export function settingsRoute(tab, section) {
  const query = new URLSearchParams({ tab: String(tab ?? '') })
  if (section) query.set('section', String(section))

  return SETTINGS_PATH + '?' + query.toString()
}

/**
 * @param {string} target an address, `/path` or `/path?a=1`
 * @param {string} path the address bar's path
 * @param {Record<string,*>} query the address bar's query
 * @returns {boolean} true when the owner is already where `target` would send them. A
 *   target that names a tab is NOT reached by standing on another tab of one screen.
 */
export function atRoute(target, path, query) {
  const [wanted, search] = String(target ?? '').split('?')
  if (wanted !== path) return false
  for (const [key, value] of new URLSearchParams(search || '')) {
    const held = key === 'tab' && wanted === SETTINGS_PATH
      ? openSettingsTab(path, query)
      : String((query || {})[key] ?? '')
    if (held !== value) return false
  }

  return true
}

export const ITEM_SCREEN = {
  org:              'box1',
  titles:           'box0',
  social:           'box2',
  'search-engines': 'sitemap',
  robots:           'robots',
  aeo:              'ai',
  analytics:        'box4',
  code:             'box5',
}

const serviceItemFactories = [
  () => ({ id: 'help', to: '/help', icon: 'help', key: 'COM_AIBOOST_NAV_HELP' }),
]

export function isRendered(item) {
  return !!item.page || Object.prototype.hasOwnProperty.call(ITEM_SCREEN, item.id)
}

export function declaredGroups() {
  return sidebarGroupFactories.map((make) => make())
}

export function declaredServiceItems() {
  return serviceItemFactories.map((make) => make())
}

export function createSidebarGroups() {
  return declaredGroups()
    .map((group) => translateGroup(group))
    .map((group) => ({ ...group, items: group.items.filter(isRendered).filter(drawnHere) }))
}

export function createSidebarServiceItems() {
  return declaredServiceItems().map(translateItem).filter(isRendered)
}

export function navCounts() {
  const items = declaredGroups().flatMap((g) => g.items).concat(declaredServiceItems())
  return { declared: items.length, rendered: items.filter(isRendered).length }
}

function drawnHere(item) {
  return typeof item.to !== 'string' || screenDrawn(item.to)
}

function translateItem(item) {
  return { ...item, label: t(item.key) }
}

function translateGroup(group) {
  return {
    ...group,
    title: t(group.key),
    items: group.items.map(translateItem),
  }
}
