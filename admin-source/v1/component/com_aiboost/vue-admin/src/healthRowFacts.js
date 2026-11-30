const LANGUAGE_KEY = /^(?:COM_)?AIBOOST_[A-Z0-9_]+$/

export function isLanguageKey (value) {
  return typeof value === 'string' && LANGUAGE_KEY.test(value)
}
