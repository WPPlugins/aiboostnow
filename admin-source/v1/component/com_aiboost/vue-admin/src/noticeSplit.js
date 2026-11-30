/**
 * @param {Array<{critical?: boolean}>} notices
 * @returns {{critical: Array<object>, collapsed: Array<object>}}
 */
export function splitNotices(notices) {
  const all = Array.isArray(notices) ? notices : []
  return {
    critical: all.filter((n) => n && n.critical === true),
    collapsed: all.filter((n) => !(n && n.critical === true)),
  }
}
