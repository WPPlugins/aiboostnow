import { readableAddress } from './readableAddress.js'

const ADDRESS_PLACEHOLDERS = Object.freeze(['url', 'path'])

function boot() {
  return (typeof window !== 'undefined' && window.aiBoostBootstrap) || null
}

/** @returns {Record<string,string>} the active-language map, never null. */
export function strings() {
  const b = boot()
  return (b && b.strings) || {}
}

function substitute(value, params) {
  return value.replace(/\{(\w+)\}/g, (whole, name) => {
    if (!Object.prototype.hasOwnProperty.call(params, name)) return whole
    return ADDRESS_PLACEHOLDERS.includes(name) ? readableAddress(params[name]) : String(params[name])
  })
}

/**
 * @param {string} key e.g. 'COM_AIBOOST_NAV_DASHBOARD'
 * @param {Record<string,string|number>} [params] values for `{name}` placeholders
 * @returns {string}
 */
export function t(key, params) {
  const raw = strings()[key]
  const value = (typeof raw === 'string' && raw !== '') ? raw : key
  return params ? substitute(value, params) : value
}

export default t
