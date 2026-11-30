import { t } from './i18n.js'
import { readAtLabel } from './previewState.js'

const CLAUSES = [
  ['fail', 'COM_AIBOOST_HEALTH_HEADER_COUNT_CRITICAL_ONE', 'COM_AIBOOST_HEALTH_HEADER_COUNT_CRITICAL_MANY'],
  ['warn', 'COM_AIBOOST_HEALTH_HEADER_COUNT_WARNING_ONE', 'COM_AIBOOST_HEALTH_HEADER_COUNT_WARNING_MANY'],
  ['could-not-confirm', 'COM_AIBOOST_HEALTH_SUMMARY_BLIND_ONE', 'COM_AIBOOST_HEALTH_SUMMARY_BLIND_MANY'],
]

/**
 * @param {{state: string}} health
 * @param {{rows: Array<object>, ranAt: string}|null} lastRun
 * @returns {'running'|'error'|'none'|'run'}
 */
export function sectionView(health, lastRun) {
  if (health.state === 'running') return 'running'
  if (health.state === 'error') return 'error'
  return lastRun ? 'run' : 'none'
}

export function runButtonKey(lastRun) {
  return lastRun ? 'COM_AIBOOST_DASH_HEALTH_RERUN' : 'COM_AIBOOST_DASH_HEALTH_RUN_FIRST'
}

/**
 * @param {{rows: Array<{verdict: string}>, ranAt: string}|null} lastRun
 * @returns {string} '' before a first run
 */
export function attentionSentence(lastRun) {
  if (!lastRun) return ''
  const rows = Array.isArray(lastRun.rows) ? lastRun.rows : []
  const when = readAtLabel(lastRun.ranAt)
  const list = CLAUSES
    .map(([verdict, one, many]) => [rows.filter((row) => row.verdict === verdict).length, one, many])
    .filter(([n]) => n > 0)
    .map(([n, one, many]) => t(n === 1 ? one : many, { n }))
  return list.length
    ? t('COM_AIBOOST_DASH_HEALTH_FOUND', { list: list.join(', '), when })
    : t('COM_AIBOOST_DASH_HEALTH_ALL_FINE', { when })
}
