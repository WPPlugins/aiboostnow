const ICONS = {
  pass: 'ok',
  fail: 'err',
  warn: 'warn',
}

const TONES = {
  pass: 'ok',
  fail: 'bad',
  warn: 'warn',
}

const BADGES = {
  pass: 'ab-badge--success',
  fail: 'ab-badge--danger',
  warn: 'ab-badge--warning',
  'could-not-confirm': 'ab-badge--info',
  off: '',
}

export function verdictIcon (verdict) {
  return ICONS[verdict] || 'info'
}

export function verdictTone (verdict) {
  return TONES[verdict] || 'dim'
}

/**
 * @returns {string} the badge modifier, or '' for the default grey stroke.
 */
export function verdictBadge (verdict) {
  return Object.prototype.hasOwnProperty.call(BADGES, verdict) ? BADGES[verdict] : 'ab-badge--info'
}
