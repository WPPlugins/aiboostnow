import { reactive } from 'vue'
import { t } from './i18n.js'

/**
 * @type {{fields: Array<{key: string, label: string}>, reason: string, reveal: ?Function}}
 */
export const saveFailures = reactive({ fields: [], reason: '', reveal: null })

/**
 * @param {Array<{key: string, label: string}>} fields the settings that were not written
 * @param {string} reason why, in the owner's words; empty when the value itself was refused
 * @param {?Function} reveal brings the first of them into view, when it is on the screen in front
 */
export function reportSaveFailures(fields, reason = '', reveal = null) {
  saveFailures.fields = fields
  saveFailures.reason = fields.length === 0 ? '' : reason
  saveFailures.reveal = fields.length === 0 ? null : reveal
}

/**
 * @param {{fields: Array<{key: string, label: string}>, reason: string}} failures
 * @returns {?object} the notice for `CriticalBar`, never dismissible, or null when nothing failed
 */
export function saveFailureNotice(failures) {
  const fields = (failures && failures.fields) || []
  if (fields.length === 0) return null

  return {
    id: 'saveFailed',
    sourceKey: 'saveFailures',
    tone: 'danger',
    title: t('COM_AIBOOST_AUTOSAVE_FAILED_TITLE'),
    message: t('COM_AIBOOST_AUTOSAVE_FAILED_BODY', {
      fields: fields.map((f) => f.label).join(', '),
      reason: failures.reason || t('COM_AIBOOST_AUTOSAVE_FAILED_REFUSED'),
    }),
    reveal: failures.reveal || undefined,
    actionLabel: failures.reveal ? t('COM_AIBOOST_AUTOSAVE_FAILED_SHOW') : '',
    dismissible: false,
    critical: true,
  }
}
