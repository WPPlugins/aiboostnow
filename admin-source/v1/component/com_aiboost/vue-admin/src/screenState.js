import { strings } from './i18n.js'

const PLACEHOLDER_TYPES = ['text', 'textarea', 'number', 'url', 'media', 'repeat']

/**
 * @param {Array<{key:string,type:string,default:string}>} fields
 * @param {Record<string,unknown>} stored
 * @returns {Record<string,string|string[]>}
 */
export function seedValues(fields, stored) {
  const out = {}
  for (const field of fields) {
    const has = Object.prototype.hasOwnProperty.call(stored || {}, field.key)
    const raw = has ? stored[field.key] : null

    if (field.type === 'picker') {
      out[field.key] = splitIds(raw)
    } else if (has && raw !== null && raw !== undefined) {
      out[field.key] = String(raw)
    } else {
      out[field.key] = (field.type === 'toggle' || field.type === 'select') ? field.default : ''
    }
  }
  return out
}

/**
 * @param {Array<{key:string,type:string,dependsOn:?string}>} fields every field on the screen
 * @param {Record<string,unknown>} values
 * @param {{dependsOn:?string,dependsOnOr:?string}} field
 * @param {?function(string): ?{field:Object,value:unknown}} elsewhere answers for a parent this
 *        screen does not own — the SAVED value, because another screen's unsaved edits are not
 *        yet true of the site. Without it such a parent leaves the child active.
 * @returns {boolean}
 */
export function isFieldActive(fields, values, field, elsewhere = null) {
  const byKey = {}
  for (const f of fields) byKey[f.key] = f

  const seen = new Set()
  let child = field
  let parentKey = field.dependsOn

  const resolve = (key) => {
    const own = byKey[key]
    const away = own ? null : (elsewhere ? elsewhere(key) : null)
    const parent = own || (away && away.field)
    return parent ? { parent, value: own ? values[key] : away.value } : null
  }

  while (parentKey && !seen.has(parentKey)) {
    seen.add(parentKey)
    let found = resolve(parentKey)
    if (!found) return true
    if (!isSatisfied(found.parent, found.value, child.dependsOnValue)) {
      const other = child.dependsOnOr ? resolve(child.dependsOnOr) : null
      if (!other || !isSatisfied(other.parent, other.value, null)) return false
      found = other
    }
    child = found.parent
    parentKey = found.parent.dependsOn
  }
  return true
}

function isSatisfied(parent, value, expected) {
  const text = String(value === null || value === undefined ? '' : value)
  if (expected !== null && expected !== undefined) return text === expected
  if (parent.type === 'toggle') return text === '1'
  if (Array.isArray(value)) return value.length > 0
  return text.trim() !== ''
}

export const JSON_MAX_BYTES = 262144

function trimJson(text) {
  return text.replace(/^[\s\uFEFF\u00A0\0]+|[\s\uFEFF\u00A0\0]+$/g, '')
}

/**
 * @param {unknown} value
 * @returns {boolean}
 */
export function isJsonValueValid(value) {
  const text = trimJson(String(value === null || value === undefined ? '' : value))
  if (text === '') return true
  if (new TextEncoder().encode(text).length > JSON_MAX_BYTES) return false

  let parsed
  try {
    parsed = JSON.parse(text)
  } catch {
    return false
  }
  return parsed !== null && typeof parsed === 'object'
}

/**
 * @param {string|string[]|null} raw
 * @returns {string[]}
 */
export function splitIds(raw) {
  const list = Array.isArray(raw) ? raw : String(raw === null || raw === undefined ? '' : raw).split(',')
  const out = []
  for (const value of list) {
    const id = String(value).trim()
    if (id !== '' && !out.includes(id)) out.push(id)
  }
  return out
}

/**
 * @param {?{type:string,default:string,placeholderKey:string}} field
 * @returns {string}
 */
export function placeholderFor(field) {
  if (!field) return ''
  if (!PLACEHOLDER_TYPES.includes(field.type)) return ''

  const key = field.placeholderKey || ''
  const declared = key ? strings()[key] : ''

  return (typeof declared === 'string' && declared !== '') ? declared : (field.default || '')
}
