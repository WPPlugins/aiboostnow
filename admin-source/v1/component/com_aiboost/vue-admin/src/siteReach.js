export const ROBOTS_UNREAD_KEY = 'COM_AIBOOST_SITE_REACH_ROBOTS_UNREAD'
export const NO_CONTENT_KEY = 'COM_AIBOOST_SITE_REACH_SEF_OFF'

/**
 * @param {Object} [reach] a `SiteReach::toArray()` — from a preview reply, else the bootstrap's
 * @returns {{robotsUnread: boolean, listsNoContent: boolean, rootRobotsLines: string}}
 */
export function siteReach(reach) {
  const boot = (typeof window !== 'undefined' && window.aiBoostBootstrap) || {}
  const r = reach || boot.siteReach || {}

  return {
    robotsUnread: r.robotsUnread === true,
    listsNoContent: r.listsNoContent === true,
    rootRobotsLines: String(r.rootRobotsLines || ''),
  }
}

/**
 * @param {Object} reach as {@see siteReach} returned it
 * @param {boolean} robotsOn whether AI Boost writes robots.txt at all
 * @returns {?{key: string, lines: string}} the sub-folder notice, or null when none is owed
 */
export function robotsNotice(reach, robotsOn) {
  return reach.robotsUnread && robotsOn ? { key: ROBOTS_UNREAD_KEY, lines: reach.rootRobotsLines } : null
}

/**
 * @returns {?{key: string}} the SEF notice, or null when none is owed
 */
export function contentNotice(reach) {
  return reach.listsNoContent ? { key: NO_CONTENT_KEY } : null
}

/**
 * @param {Object} row a Site Health row or an AI Access check
 * @returns {string} the lines a row offers to copy; '' for every row that offers none
 */
export function linesToCopy(row) {
  if (!row) return ''
  if (row.messageKey === ROBOTS_UNREAD_KEY) return String(row.evidence || '')
  if (row.id === 'robots_served' && row.unread === true) return String(row.rootLines || '')

  return ''
}
