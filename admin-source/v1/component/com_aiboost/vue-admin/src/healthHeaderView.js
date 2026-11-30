import { t } from './i18n.js'

/**
 * @param {{crit?:number, warn?:number}} input
 * @returns {{crit:number, warn:number}}
 */
export function problemCounts (input) {
  const src  = input || {}
  const crit = Math.max(0, Number(src.crit) || 0)
  const warn = Math.max(0, Number(src.warn) || 0)

  return { crit, warn }
}

export function fillCount (template, n) {
  return String(template).replace(/\{n\}/g, String(n))
}

/**
 * @param {{crit?:number, warn?:number}} counts
 * @param {object} labels resolved en-GB (or translated) strings
 * @returns {string}
 */
export function verdictSentence (counts, labels = {}) {
  const c = problemCounts(counts)
  const L = {
    none:         t('COM_AIBOOST_HEALTH_HEADER_NO_PROBLEMS'),
    criticalOne:  t('COM_AIBOOST_HEALTH_HEADER_COUNT_CRITICAL_ONE'),
    criticalMany: t('COM_AIBOOST_HEALTH_HEADER_COUNT_CRITICAL_MANY'),
    warningOne:   t('COM_AIBOOST_HEALTH_HEADER_COUNT_WARNING_ONE'),
    warningMany:  t('COM_AIBOOST_HEALTH_HEADER_COUNT_WARNING_MANY'),
    ...labels,
  }

  const parts = []
  if (c.crit) parts.push(fillCount(c.crit > 1 ? L.criticalMany : L.criticalOne, c.crit))
  if (c.warn) parts.push(fillCount(c.warn > 1 ? L.warningMany : L.warningOne, c.warn))
  if (!parts.length) return L.none

  return parts.join(', ') + '.'
}

export function summaryClass () {
  return 'ab-hc-summary'
}
