export const SETTINGS_PATH = '/settings'

export const SETTINGS_DEFAULT_TAB = 'org'

export function settingsTo(tab) {
  return { path: SETTINGS_PATH, query: tab === SETTINGS_DEFAULT_TAB ? {} : { tab } }
}
