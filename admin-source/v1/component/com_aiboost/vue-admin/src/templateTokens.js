const TOKEN_RE = /\{([A-Za-z0-9_]+)\}/g

import { t } from './i18n.js'

export function tokenRegistry (win) {
  const w = win || (typeof window !== 'undefined' ? window : {})
  const reg = (w.aiBoostBootstrap && w.aiBoostBootstrap.templateTokens) || null
  if (!reg || !reg.fields || !reg.sets) return { fields: {}, sets: {} }
  return reg
}

export function supportedTokens (fieldKey, registry) {
  const reg = registry || tokenRegistry()
  const meta = reg.fields ? reg.fields[fieldKey] : null
  if (!meta) return []
  const set = reg.sets ? reg.sets[meta.set] : null
  return set ? Object.keys(set) : []
}

const OFFERED_ONLY_UNDER = { category: ['title_template_article', 'title_template_default'] }

export function tokenHelp (fieldKey, registry) {
  const reg = registry || tokenRegistry()
  const meta = reg.fields ? reg.fields[fieldKey] : null
  if (!meta) return {}
  const set = (reg.sets && reg.sets[meta.set]) || {}
  return Object.fromEntries(Object.entries(set).filter(([name]) =>
    !OFFERED_ONLY_UNDER[name] || OFFERED_ONLY_UNDER[name].includes(fieldKey)))
}

export function extractTokens (template) {
  const text = typeof template === 'string' ? template : ''
  if (!text || text.indexOf('{') === -1) return []
  const out = []
  let m
  TOKEN_RE.lastIndex = 0
  while ((m = TOKEN_RE.exec(text)) !== null) {
    const tok = '{' + m[1] + '}'
    if (out.indexOf(tok) === -1) out.push(tok)
  }
  return out
}

export function unknownTokens (template, fieldKey, registry) {
  const supported = supportedTokens(fieldKey, registry)
  if (!supported.length) return []
  return extractTokens(template).filter(t => supported.indexOf(t.slice(1, -1)) === -1)
}

/**
 * @param {string} value   current field text
 * @param {string} token   the token to insert, braces included ('{site_name}')
 * @param {number|null} start selectionStart, or null/undefined when unfocused
 * @param {number|null} end   selectionEnd, or null/undefined when unfocused
 * @returns {{ value: string, caret: number }}
 */
export function insertToken (value, token, start, end) {
  const text = typeof value === 'string' ? value : ''
  const tok = typeof token === 'string' ? token : ''
  if (!tok) return { value: text, caret: text.length }

  const hasSelection = typeof start === 'number' && start >= 0 && start <= text.length
  const from = hasSelection ? start : text.length
  const to = (typeof end === 'number' && end >= from && end <= text.length) ? end : from

  return {
    value: text.slice(0, from) + tok + text.slice(to),
    caret: from + tok.length,
  }
}

export function fieldErrorMessage (template, fieldKey, registry) {
  const bad = unknownTokens(template, fieldKey, registry)
  if (!bad.length) return ''
  const supported = supportedTokens(fieldKey, registry).map(t => '{' + t + '}')
  const lead = bad.length === 1
    ? t('COM_AIBOOST_TOKENS_UNSUPPORTED_ONE', { token: bad[0] })
    : t('COM_AIBOOST_TOKENS_UNSUPPORTED_MANY', { tokens: bad.join(' ') })
  return lead + t('COM_AIBOOST_TOKENS_SUPPORTED_HERE', { tokens: supported.join(' ') })
}
