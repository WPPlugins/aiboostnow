export const OUTBOUND_BASE = "https://aiboostnow.com"

export const OUTBOUND_PATHS = {
  "home": "/",
  "wordpress": "/wordpress",
  "docs": "/docs",
  "pricing": "/pricing",
  "account": "/account",
  "eula": "/eula",
  "changelog": "/changelog",
  "tools": "/tools",
  "json_ld_validator": "/tools/json-ld-validator",
  "support": "/support",
  "docs_integration_admintools": "/docs/integrations/admintools",
  "docs_conflicts": "/docs/conflicts",
  "docs_conflicts_4seo": "/docs/conflicts#4seo",
  "docs_conflicts_sh404sef": "/docs/conflicts#sh404sef",
  "docs_conflicts_admintools": "/docs/conflicts#admintools",
  "docs_conflicts_osmap": "/docs/conflicts#osmap",
  "docs_uninstall_guide": "/docs/uninstall-guide",
}

/**
 * @param {string} key
 * @param {Record<string,string>=} utm
 * @returns {string}
 */
export function abUrl(key, utm) {
  const path = OUTBOUND_PATHS[key]
  if (!path) return OUTBOUND_BASE + '/'

  const hash = path.indexOf('#')
  const fragment = hash === -1 ? '' : path.slice(hash)
  const bare = hash === -1 ? path : path.slice(0, hash)

  let query = ''
  if (utm && Object.keys(utm).length) {
    query = '?' + Object.keys(utm)
      .map((k) => encodeURIComponent(k) + '=' + encodeURIComponent(String(utm[k])))
      .join('&')
  }

  return OUTBOUND_BASE + (bare === '/' ? '/' : bare.replace(/\/+$/, '')) + query + fragment
}
