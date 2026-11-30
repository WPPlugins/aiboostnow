const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']

export function sentAt(createdAt) {
  const at = new Date(String(createdAt || '').replace(' ', 'T') + 'Z')
  if (Number.isNaN(at.getTime())) return ''

  const hh = String(at.getHours()).padStart(2, '0')
  const mm = String(at.getMinutes()).padStart(2, '0')

  return `${at.getDate()} ${MONTHS[at.getMonth()]} ${hh}:${mm}`
}

export function lastSentLine({ loggingOn, row }) {
  if (!loggingOn) return { key: 'COM_AIBOOST_AEO_INDEXNOW_LOG_OFF', params: {} }

  const context = row && row.context
  if (!context || typeof context !== 'object') return { key: 'COM_AIBOOST_AEO_INDEXNOW_NOTHING_SENT', params: {} }

  const n = Number(context.addresses) || 0
  const status = Number(context.status) || 0
  const params = {
    when: sentAt(row.createdAt),
    addresses: { key: n === 1 ? 'COM_AIBOOST_AEO_INDEXNOW_ADDRESSES_ONE' : 'COM_AIBOOST_AEO_INDEXNOW_ADDRESSES_MANY', params: { n } },
  }

  return status > 0
    ? { key: 'COM_AIBOOST_AEO_INDEXNOW_LAST_SENT', params: { ...params, status } }
    : { key: 'COM_AIBOOST_AEO_INDEXNOW_LAST_FAILED', params: { ...params, reason: String(context.reason || '') } }
}
