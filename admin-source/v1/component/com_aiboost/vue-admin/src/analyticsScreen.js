import { ANALYTICS_PANE_LABEL_KEYS } from '#edition/analyticsPanes.js'

export const ANALYTICS_TABS = ['analytics', 'pixel', 'verification']

export const ANALYTICS_TAB_LABEL_KEYS = {
  ...ANALYTICS_PANE_LABEL_KEYS,
  verification: 'COM_AIBOOST_ANALYTICS_SUBTAB_VERIFICATION',
}

export const ANALYTICS_SECTION_TABS = {
  google:       'analytics',
  ga4:          'analytics',
  gtm:          'analytics',
  pixel:        'pixel',
  verification: 'verification',
}

export function analyticsTabSections(drawn) {
  const only = (keys) => keys.filter((key) => drawn && drawn[key])

  return {
    analytics:    ['measurement', ...only(['ga4', 'gtm'])],
    pixel:        only(['pixel', 'standardEvents', 'customEvents']),
    verification: ['verification'],
  }
}

export function analyticsSectionNumbers(drawn) {
  const numbers = {}
  for (const keys of Object.values(analyticsTabSections(drawn))) {
    let next = 1
    for (const key of keys) numbers[key] = next++
  }

  return numbers
}

export function tabForAnalyticsSection(section, panes = ANALYTICS_TABS) {
  const asked = String(section || '')
  if (!Object.prototype.hasOwnProperty.call(ANALYTICS_SECTION_TABS, asked)) return ''
  const tab = ANALYTICS_SECTION_TABS[asked]

  return panes.includes(tab) ? tab : ''
}
