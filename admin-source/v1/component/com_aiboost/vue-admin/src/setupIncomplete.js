/**
 * @param {*} value
 * @returns {boolean}
 */
export function configured(value) {
  if (value === true || value === 1) return true
  const normalized = String(value ?? '').trim().toLowerCase()
  return normalized !== '' && normalized !== '0' && normalized !== 'false' && normalized !== 'none'
}

/**
 * @param {Record<string,*>} s the STORED settings, never the draft
 * @param {string} key
 * @returns {boolean} false when the owner has never saved this key at all — `storedValues()`
 *   sends only what the row holds, so an absent key is a question nobody has answered
 */
export function answered(s, key) {
  return Object.prototype.hasOwnProperty.call(s || {}, key)
}

/**
 * @param {Record<string,*>} s the STORED settings, never the draft
 * @returns {{id:string, tab:string, section:string, key:string}[]} `key` is a SETTINGS key. A
 *   group switch STORED off is NOT one of these — {@see switchedOffGroups} answers that. One the
 *   owner has never answered still is: nobody has decided it, which is what this list means.
 */
export function unsetFields(s) {
  return fieldRows(s).flatMap(
    (r) => r.missing.map((key) => ({ id: r.id, tab: r.tab, section: r.section, key })),
  )
}

/**
 * @param {Record<string,*>} s the STORED settings, never the draft
 * @returns {{ id:string, tab:string, section:string, missing:string[] }[]}
 */
function fieldRows(s) {
  s = s || {}
  return [
    row('identity', 'org', '', identityMissing(s)),
    row('schema', 'org', 'business', schemaMissing(s)),
    row('sitemap', 'search-engines', '', sitemapMissing(s)),
    row('social', 'social', '', socialMissing(s)),
  ]
}

function row(id, tab, section, missing) {
  return { id, tab, section, missing }
}

function identityMissing(s) {
  const missing = []
  if (!configured(s.org_name)) missing.push('org_name')
  if (!configured(s.org_url)) missing.push('org_url')
  return missing
}

function schemaMissing(s) {
  const missing = answered(s, 'enable_schema') ? [] : ['enable_schema']
  if (!configured(s.schema_type)) missing.push('schema_type')
  return missing
}

function sitemapMissing(s) {
  return answered(s, 'enable_sitemap') ? [] : ['enable_sitemap']
}

function socialMissing(s) {
  return answered(s, 'enable_opengraph') ? [] : ['enable_opengraph']
}
