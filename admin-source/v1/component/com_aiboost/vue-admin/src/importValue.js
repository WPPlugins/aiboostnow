import { t as abT } from './i18n.js'

const VALUE_CLIP = 120

/** @returns {string} a setting's value as the import screen shows it: clipped, and never blank. */
export function shortValue(value) {
  const text = value === null || value === undefined ? '' : String(value)
  if (text === '') return abT('COM_AIBOOST_IMPORT_VALUE_EMPTY')
  return text.length > VALUE_CLIP ? text.slice(0, VALUE_CLIP) + '…' : text
}
